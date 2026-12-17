# Portfolio Builder

Portfolio Builder is a Laravel application for creating and managing a professional portfolio. It includes a public portfolio, a blog, an administrator dashboard, resume PDF uploads, work experience, projects, skills, and certifications and education.

The standalone beta is intended for one portfolio owner running their own independent installation. All content and credentials belong to that installation. Hosted mode is a separate feature under development; this guide covers standalone installation only.

## Requirements

- PHP 8.3, 8.4, or 8.5 (supported by the current lockfile), with the extensions required by Composer and Laravel. Enable PDO SQLite (`pdo_sqlite`) for the default database.
- Composer 2.
- Git if cloning the source repository; an extracted release archive also works.
- A web browser and a terminal (Git Bash, PowerShell, or a Linux/macOS shell).
- Internet access to obtain Composer dependencies. The public theme also attempts to load Google Fonts and has fallback fonts.

Run `php -v`, `php -m`, and `composer --version` to confirm your CLI environment. The Composer lockfile determines the exact dependency requirements. Composer will report missing extensions; do not bypass its platform checks. Node.js, npm and a Vite build are not needed for the included portfolio and admin designs.

## Install on a local computer

These instructions are for a **new installation only**. Do not copy an existing installation's database, application key, .env file, or resume into a fresh installation.

### 1. Obtain the source

Download and extract the standalone release, or, if you have access to the repository, clone it:

```bash
git clone https://github.com/steverino/portfolio-builder.git
cd portfolio-builder
```

For a release archive, open a terminal in the extracted directory that contains `artisan` and `composer.json`.

### 2. Install PHP dependencies

```bash
composer install
composer check-platform-reqs
```

Use `composer install`, not `composer update`, so that the versions in the lockfile are used.

### 3. Create your local configuration and database file

The following PHP commands work in Git Bash, PowerShell, and typical Linux/macOS shells. They create the files only if they do not already exist.

```bash
php -r "if (!file_exists('.env')) { copy('.env.example', '.env'); }"
php -r "if (!file_exists('database/database.sqlite')) { touch('database/database.sqlite'); }"
```

Open the newly created `.env` file in a text editor. Set these values, replacing `your-name` with your own lowercase slug (letters, numbers, and hyphens):

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
PORTFOLIO_MODE=standalone
PORTFOLIO_STANDALONE_SLUG=your-name
```

Keep the other existing entries. Do not add duplicate keys. A slug is an identifier, not a password. Choose it before creating your account; changing it later requires coordinating the configuration and stored portfolio slug. Leave `DB_DATABASE` unset for the default `database/database.sqlite`.

Generate a unique application key for the new installation and create its database tables:

```bash
php artisan key:generate
php artisan optimize:clear
php artisan migrate
```

Never regenerate the application key on an existing installation, and never use `migrate:fresh` on a database containing information you want to keep.

### 4. Create your administrator account

```bash
php artisan portfolio:setup
```

Follow the prompts for your name, login email, password, and password confirmation. Choose a unique password of at least 12 characters and no more than 72 bytes. Password input is hidden; characters may not appear while typing.

The installer creates your administrator account and a draft portfolio. It refuses to overwrite existing accounts, portfolios, or legacy content. If it refuses, confirm you are using the intended fresh database rather than deleting or resetting an existing one.

### 5. Start the local website

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Keep this terminal running. Open:

- Administration: http://127.0.0.1:8000/admin/login
- Public portfolio: http://127.0.0.1:8000/

Sign in with the email and password chosen during setup. Your public portfolio initially returns a 404 because it is still a private draft. This is expected. To stop the local web server, press Ctrl+C in its terminal.

## Build your portfolio

1. Open **Site info** to enter your name, headline, about text, contact information and optional resume PDF.
2. Add entries under **Experience**, **Projects**, **Skills**, and **Certifications & education**.
3. Add optional **Blog posts**. Only published, non-future-dated articles appear publicly.
4. Review your content, contact information, and uploaded resume.
5. From the dashboard, choose **Publish portfolio** when ready. Use **View public portfolio** to inspect the result.
6. Choose **Unpublish portfolio** to hide your public pages and resume download without deleting your entries.

The login email is not automatically used as the public contact email. Only include public contact details that you intend to share. Unpublishing cannot revoke files or content already copied by visitors.

## Check the installation

With development dependencies installed, run:

```bash
php artisan test
```

The test configuration uses an in-memory SQLite database. Do not override that configuration to point automated tests at a real portfolio database.

Manual smoke test:

- Verify you can log in and open the dashboard.
- Add a sample project.
- Publish the portfolio and confirm the project appears at the root URL.
- Upload a test PDF and confirm the published resume downloads.
- Unpublish the portfolio and verify the root URL and `/resume` return 404.
- Confirm the project and resume are still available in the admin dashboard.

## Preserve your data

The following files and directories are local to your installation:

| Location | Purpose |
| --- | --- |
| `.env` | Application key and environment configuration |
| `database/database.sqlite` | Accounts and portfolio data |
| `storage/app/private/portfolio-resumes/` | Uploaded resume PDFs |

Stop the local development server before making an offline backup. Save the database, .env configuration, and resume directory together in a secure location. Do not commit them to Git, put them in a public web directory, or distribute them to other users. The resume directory may not exist until you upload your first PDF.

Use the same principle when migrating to a server: keep the database and private files backed up and separate from distributable source code.

## Troubleshooting

- **PHP or Composer is not recognized:** install the tools and ensure the correct PHP and Composer executables are on your PATH.
- **Composer reports missing extensions:** enable the named PHP extensions in the configuration used by the CLI (`php --ini`), then retry.
- **Could not find driver:** enable `pdo_sqlite` for your PHP installation.
- **No application encryption key:** verify that `.env` exists and that you generated the application key during fresh setup.
- **Setup requires standalone mode or a valid slug:** check the two `PORTFOLIO_...` entries in .env and run `php artisan optimize:clear`.
- **Public page is 404:** verify the portfolio has been published and the configured standalone slug matches its stored slug.
- **Port 8000 is already in use:** choose an unused port, e.g. 8001, in the serve command, update APP_URL in .env and clear configuration caches.
- **Password entry cannot be hidden:** retry in an interactive terminal that supports hidden input. Do not place your password on a command line.
- **Cannot write database, sessions or uploads:** confirm the application can write its database directory, `storage/`, and `bootstrap/cache/`.

## About public hosting

The local development server is for personal testing only; it does not make your site available on the public internet. To share a live portfolio, deploy to a PHP-capable host separately. A public deployment needs a server document root pointing to this application's `public/` directory, HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, the correct public `APP_URL`, and writable private storage. Never expose the application root, .env, SQLite database, or private resume directory.

Do not use the local development server or copy a local debug configuration into a public deployment. Production hosting and multi-user hosted onboarding are outside the standalone beta installation guide.

## Beta feedback

Report issues with the steps to reproduce, operating system, PHP version, and relevant error messages. Remove passwords, app keys, email addresses, resume files, and other private information from reports.
