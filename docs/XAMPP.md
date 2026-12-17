# Portfolio Builder for Windows (XAMPP edition)

This edition requires XAMPP with PHP 8.3, 8.4, or 8.5 (supported by the current lockfile). It contains the application and Composer dependencies, so there is no need to install Composer, Git, Node.js or a separate PHP installation on the target computer.

The supplied installer uses XAMPP's PHP executable, initializes a new SQLite database and asks you to create your first administrator account. Apache is configured separately to expose only the public directory. This guide is for local testing, not internet hosting.

## Install

1. Install XAMPP from https://www.apachefriends.org/download.html. Select a version with PHP 8.3, 8.4, or 8.5. Apache and PHP are required; MariaDB is not needed for this SQLite installation.
2. Extract the complete ready-to-run XAMPP archive to a fresh directory, for example `C:\PortfolioBuilder`. **Do not extract it into XAMPP's htdocs or any other web document root.**
3. Double-click `install-xampp.bat`. If XAMPP is installed in a custom location, enter that directory without quotation marks.
4. If PHP reports missing extensions, edit the PHP configuration named in the error (normally `C:\xampp\php\php.ini`). Enable the missing extensions, especially `pdo_sqlite`, and restart Apache if it was running.
5. Choose a lowercase portfolio slug, confirm setup, and enter your name, login email and password when prompted.

The installer does not overwrite an existing installation. If setup stops partway through, preserve the generated files. Review the error and use the existing application's documented manual CLI steps with XAMPP's PHP executable, or extract a new empty copy for testing. Never delete a database with content you want to keep.

## Configure Apache

The installer creates `xampp-portfolio.conf` in your application directory. It defines a local-only Apache virtual host on port 8080 and points its document root to the application's `public` directory.

1. In XAMPP Control Panel, stop Apache if it is running.
2. Open Apache's `httpd.conf` using the Control Panel's Config menu. Back up that file before editing.
3. At the end, add the following line, using the actual path to the generated file:

   ```apache
   Include "C:/PortfolioBuilder/xampp-portfolio.conf"
   ```

   Use forward slashes in Apache paths. Do not add the same Include twice.
4. Make sure Apache's rewrite module is enabled (the `LoadModule rewrite_module` directive should not be commented out). Save the config.
5. Check the Apache configuration syntax from Command Prompt (adjust the XAMPP directory if necessary):

   ```cmd
   "C:\xampp\apache\bin\httpd.exe" -t
   ```

6. If the syntax check succeeds, start Apache in the Control Panel. If port 8080 is already in use, select another unused local port in both the virtual host configuration and `.env`'s APP_URL before starting Apache.

Open http://127.0.0.1:8080/admin/login and sign in. Your portfolio starts as a private draft. Add content and publish from your dashboard. The published portfolio is at http://127.0.0.1:8080/.

## Safety and troubleshooting

- You do not need to start MariaDB for this SQLite edition.
- Only local connections are allowed by the generated virtual host. This is not a production server configuration.
- Never put the application root or private files in a publicly served directory. Do not use the default htdocs folder.
- Do not copy someone else's .env, SQLite database, or uploaded resume files into your installation.
- If the installer reports missing dependencies, you have the source-only archive rather than the prebuilt XAMPP edition.
- If Apache returns 404 after publishing, verify the configured document root and rewrite module and check Apache's error log.
- See the main README for content management, backups, and privacy guidance.
