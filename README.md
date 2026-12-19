# Minimal GitHub Profile

A small self-hosted PHP application that renders a GitHub-style developer profile using GitHub's official APIs. It is designed for cPanel shared hosting and does not require a PHP framework or Composer dependencies.

## Requirements

- PHP 8.3 or newer
- MySQL 5.7+ or MariaDB 10.4+
- PHP extensions: `pdo_mysql`, `curl` (recommended), `dom`, `libxml`, `json`, `openssl`
- `allow_url_fopen` is only needed as a fallback when cURL is unavailable
- Apache with `mod_rewrite` and `AllowOverride All`
- Write permission for `config/`, `cache/` and `storage/` during runtime (the installer writes the private database config)

## Install on cPanel

1. Create a MySQL database and a database user in cPanel. Assign the user **all privileges** on that database. cPanel commonly prefixes both names, so enter the complete prefixed values in the installer.
2. Upload the contents of this folder directly into `public_html`.
3. Set the PHP version to 8.3 or newer in MultiPHP Manager. Confirm `pdo_mysql`, `curl`, `dom` and `libxml` are enabled.
4. Make sure `config/`, `cache/` and `storage/` are writable by the PHP account during installation. Start with directory mode `755`; the installer creates `config/database.local.php` with mode `600`.
5. Open `/panel`. Enter the database connection details and create the first administrator account.
6. Sign in and open **GitHub** settings. The default account is `jalalbagheri95`; change it if needed.
7. Optionally add a GitHub Personal Access Token to enable pinned repositories and the contribution calendar through GraphQL. The token remains server-side. For a classic token, use the minimum scopes described below.
8. Add or edit social links under **Settings**.

> The installer does not create the database or database user in cPanel. That must be done first from the hosting control panel.

## GitHub data and cache policy

- REST API: profile, public repositories, organizations and profile README.
- GraphQL API: pinned repositories and contribution calendar. GitHub GraphQL requires authentication, so configure a token for these sections.
- For a **classic personal access token**, select `public_repo` to load pinned repository details. Add `read:user` if you want private and internal repository contributions included in the contribution calendar. This application only reads data, but GitHub's `public_repo` scope also grants write access to public repositories; do not grant the broader `repo` or `user` scopes.
- The REST requests for public profile, repositories, organizations and README data work without a token. The token is used for GraphQL features and stays on the server.
- Data and complete public-page HTML are cached for **12 hours** by default.
- When data expires, the next public request attempts a refresh. If GitHub is unavailable, the last valid data is used where available. If page rendering fails, the previous HTML page is served as stale-if-error when possible.
- Admin **Fetch latest GitHub data now** performs a full refresh. The HTML page cache is cleared only after all enabled data sources have refreshed successfully.
- A failed refresh does not intentionally delete previously valid cache data.

## Routes

- `/` — Overview
- `/repositories` — Public repositories
- `/panel` — Admin login / dashboard
- `/panel/github` — GitHub account, token and manual refresh
- `/panel/settings` — Social links and debug mode
- `/panel/security` — Change admin password
- `/panel/logs` — Read, download and clear application logs

Unknown public routes return the dedicated 404 page. Admin routes always go through `panel.php`, and protected pages require a valid server-side session.

## Security notes

- Database credentials are stored in `config/database.local.php`, not in MySQL. The file is blocked from direct HTTP access and is created with restrictive permissions.
- Passwords use `password_hash()` / `password_verify()`.
- All admin POST actions use CSRF tokens.
- PDO uses prepared statements and native prepares.
- Session cookies use `HttpOnly`, `SameSite=Lax`, and `Secure` when HTTPS is detected.
- GitHub tokens are stored server-side and are never output to the HTML.
- `config/`, `views/`, `cache/` and `storage/` are blocked by `.htaccess`.
- Public README HTML is sanitized before it is included in the page.
- Logs are read-only in the panel; they can be viewed, downloaded or cleared, but not edited.

## Debugging

Enable **Settings → Debug mode** to record additional PHP diagnostics. Public error output remains disabled. Important errors are logged even when detailed debug mode is off. Logs are stored in `storage/logs/`.

If Apache does not honor `.htaccess`, ask the host to enable `mod_rewrite` and `AllowOverride All`. Do not leave `config/`, `cache/` or `storage/` publicly accessible.

## Development notes

- No Composer packages or frontend build step are required.
- `config/database.php` is the central PDO gateway. Application SQL uses `Database::pdo()` or the helper methods in that class.
- `Cache::DEFAULT_TTL` is 43,200 seconds (12 hours). The TTL can also be read from the settings table.
- HTML cache files are stored at `cache/pages/overview.html` and `cache/pages/repositories.html`.
- Structured GitHub data is stored as JSON files in `cache/data/`.
