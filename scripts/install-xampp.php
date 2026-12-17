<?php

// Run only from a local terminal. Never expose this installer as a web route.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$root = dirname(__DIR__);
chdir($root);

function fail(string $message): never
{
    fwrite(STDERR, "ERROR: {$message}\n");
    exit(1);
}

if (PHP_VERSION_ID < 80300 || PHP_VERSION_ID >= 80600) {
    fail('Use XAMPP with PHP 8.3, 8.4, or 8.5. The current dependency lockfile does not support PHP 8.6 or later.');
}

$extensions = [
    'ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'iconv',
    'json', 'libxml', 'mbstring', 'openssl', 'pcre', 'PDO',
    'pdo_sqlite', 'session', 'tokenizer', 'xml',
];

$missing = array_values(array_filter(
    $extensions,
    fn (string $extension) => ! extension_loaded($extension)
));

if ($missing) {
    fail('Missing PHP extensions: '.implode(', ', $missing).
        '. Check '.(php_ini_loaded_file() ?: 'your php.ini').'.');
}

if (! is_file($root.'/vendor/autoload.php')) {
    fail('Dependencies are missing. Extract the ready-to-run XAMPP edition, not the source-only archive.');
}

echo 'PHP '.PHP_VERSION." and required extensions are available.\n";

if (($argv[1] ?? null) === '--check') {
    exit(0);
}

if (count($argv) !== 1) {
    fail('Unknown installer argument.');
}

// Do not allow inherited process configuration to redirect setup to another database.
foreach (array_keys(getenv()) as $key) {
    $key = strtoupper($key);
    if (str_starts_with($key, 'DB_') ||
        str_starts_with($key, 'APP_') ||
        str_starts_with($key, 'PORTFOLIO_')) {
        fail('An external application/database environment variable is set: '.$key.
            '. Use a clean terminal.');
    }
}

if (! is_file($root.'/.env.example') || ! is_file($root.'/artisan')) {
    fail('Extract the entire Portfolio Builder archive first.');
}

foreach (['.env', 'database/database.sqlite', 'bootstrap/cache/config.php', 'xampp-portfolio.conf'] as $path) {
    if (file_exists($root.'/'.$path) || is_link($root.'/'.$path)) {
        fail("Existing installation file found: {$path}. Nothing was changed. Use a fresh directory.");
    }
}

$apachePath = str_replace('\\', '/', $root);
// A default XAMPP htdocs installation could expose private application files.
if (preg_match('~(?:^|/)htdocs(?:/|$)~i', $apachePath)) {
    fail('Extract the application outside htdocs, for example C:\\PortfolioBuilder.');
}

if (str_contains($apachePath, '"') || str_contains($apachePath, '$')) {
    fail('Choose an installation directory without quote or dollar characters.');
}

echo "Choose your portfolio slug (lowercase letters, numbers, and hyphens).\n";
echo 'Slug: ';
$input = fgets(STDIN);
$slug = $input === false ? '' : trim($input);

if (strlen($slug) > 160 || ! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)) {
    fail('Invalid portfolio slug. No files were created.');
}

echo "This creates a new private installation at {$root}.\n";
echo "Type YES to continue: ";
$input = fgets(STDIN);
if ($input === false || trim($input) !== 'YES') {
    echo "Cancelled. No files were created.\n";
    exit(0);
}

// Create files exclusively, so an existing configuration is never overwritten.
function createNewFile(string $path, string $contents): void
{
    $handle = @fopen($path, 'xb');

    if ($handle === false) {
        fail('Could not create '.$path.' (it may already exist).');
    }

    $written = fwrite($handle, $contents);
    fclose($handle);

    if ($written !== strlen($contents)) {
        fail('Could not fully write '.$path.'. Use a fresh directory or repair the partial installation manually.');
    }
}

function artisan(string ...$arguments): void
{
    $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg('artisan');
    foreach ($arguments as $argument) {
        $command .= ' '.escapeshellarg($argument);
    }

    passthru($command, $exitCode);
    if ($exitCode !== 0) {
        fail('Setup stopped. The partial installation has been retained; do not rerun over existing files. See docs/XAMPP.md.');
    }
}

$env = <<<ENV
APP_NAME="Portfolio Builder"
APP_ENV=local
APP_KEY=
APP_DEBUG=false
APP_URL=http://127.0.0.1:8080

DB_CONNECTION=sqlite

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log

PORTFOLIO_MODE=standalone
PORTFOLIO_STANDALONE_SLUG={$slug}

ENV;

createNewFile($root.'/.env', $env);
createNewFile($root.'/database/database.sqlite', '');

artisan('key:generate');
artisan('migrate');
artisan('portfolio:setup');

// Keep the application outside htdocs. Only its public directory is served.
$apache = <<<CONF
# Local-only Portfolio Builder virtual host.
Listen 127.0.0.1:8080
<VirtualHost 127.0.0.1:8080>
    ServerName 127.0.0.1
    DocumentRoot "{$apachePath}/public"
    <Directory "{$apachePath}/public">
        DirectoryIndex index.php
        AllowOverride All
        Require local
        Options -Indexes
    </Directory>
</VirtualHost>

CONF;

createNewFile($root.'/xampp-portfolio.conf', $apache);

echo "\nSetup complete. Your portfolio is a private draft.\n";
echo "Follow docs/XAMPP.md to include the Apache configuration, then visit:\n";
echo "http://127.0.0.1:8080/admin/login\n";
