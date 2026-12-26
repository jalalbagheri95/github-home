# Minimal GitHub Profile

A small self-hosted PHP application that renders a GitHub-style developer profile using GitHub's official APIs. It is designed for cPanel shared hosting and does not require a PHP framework or Composer dependencies.

## Requirements

- PHP 8.3 or newer
- MySQL 5.7+ or MariaDB 10.4+
- PHP extensions: `pdo_mysql`, `curl` (recommended), `dom`, `libxml`, `json`, `openssl`; `gd` with FreeType enables dynamic social-card generation (a bundled PNG is used if GD is unavailable)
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
7. Configure the GitHub account and, optionally, a Personal Access Token for pinned repositories and the contribution calendar.
8. Set the public identity, social links and other options in **Settings**.

> The installer does not create the database or database user in cPanel. That must be done first from the hosting control panel.

## GitHub data and cache policy

- REST API: profile, public repositories, organizations and profile README.
- GraphQL API: pinned repositories and contribution calendar. GitHub GraphQL requires authentication, so configure a token for these sections.
- For a **classic personal access token**, select `public_repo` to load pinned repository details. Add `read:user` if you want private and internal repository contributions included in the contribution calendar. This application only reads data, but GitHub's `public_repo` scope also grants write access to public repositories; do not grant the broader `repo` or `user` scopes.
- The REST requests for public profile, repositories, organizations and README data work without a token. The token is used for GraphQL features and stays on the server.
- Tokens submitted in **Admin → GitHub** are validated against GitHub's authenticated-user endpoint and encrypted with AES-256-GCM using the per-installation `app_key` stored in `config/database.local.php`. Existing plaintext tokens are encrypted automatically on first use of the GitHub service or GitHub settings page.
- A token configured only as `GH_ACCESS_TOKEN` in a `.env` file is not read by this application. Configure it through **Admin → GitHub**; `.env` is excluded from deployment packages.
- Data and complete public-page HTML are cached for **12 hours** by default.
- When data expires, the next public request attempts a refresh. If GitHub is unavailable, the last valid data is used where available. If page rendering fails, the previous HTML page is served as stale-if-error when possible.
- Admin **Fetch latest GitHub data now** performs a full refresh. The HTML page cache is cleared only after all enabled data sources have refreshed successfully.
- A failed refresh does not intentionally delete previously valid cache data.

## SEO and social sharing

- Public pages include canonical URLs, page descriptions, Open Graph metadata and Twitter large-image card metadata.
- Admin can upload a PNG/JPG/WebP social preview image (recommended 1200×630). When no custom image is set, a GitHub-themed 1200×630 PNG social card is generated from the profile avatar and locally managed professional identity (with GitHub values as fallbacks). The generated PNG uses PHP GD with FreeType; if GD is unavailable, the bundled static PNG is served instead.
- JSON-LD uses locally managed professional identity fields (name, job title, description, website and expertise), with GitHub profile values as fallbacks. The `Person` entity includes configured social profiles in `sameAs`; the repositories page is marked as a `CollectionPage`.
- The GitHub-mark favicon is available as SVG and PNG, with an Apple touch icon for mobile bookmarks.
- Admin pages remain `noindex,nofollow` and do not emit public profile structured data.

## Admin panel controls

- **Professional identity:** Set the display name, professional title, bio/SEO description, website and areas of expertise independently of the GitHub account. Empty fields fall back to GitHub profile data.
- **Social preview:** Upload a custom PNG/JPG/WebP image or use the automatically generated GitHub-themed 1200×630 card with the profile avatar and identity details.
- **Social links:** Manage the external profile links shown on the public profile and included in structured data.
- **GitHub integration:** Change the source username, securely save or remove the encrypted access token, and manually refresh GitHub data.
- **Maintenance:** Toggle detailed debug logging, change the administrator password, inspect/download/clear logs, and install verified stable releases from GitHub.

## Routes

- `/` — Overview
- `/repositories` — Public repositories
- `/panel` — Admin login / dashboard
- `/panel/github` — GitHub account, token and manual refresh
- `/panel/settings` — Professional identity, social preview image, social links and debug mode
- `/panel/security` — Change admin password
- `/panel/logs` — Read, download and clear application logs
- `/panel/update` — Check and install stable GitHub releases

Unknown public routes return the dedicated 404 page. Admin routes always go through `panel.php`, and protected pages require a valid server-side session.

## Security notes

- Database credentials are stored in `config/database.local.php`, not in MySQL. The file is blocked from direct HTTP access and is created with restrictive permissions.
- Passwords use `password_hash()` / `password_verify()`.
- All admin POST actions use CSRF tokens.
- PDO uses prepared statements and native prepares.
- Session cookies use `HttpOnly`, `SameSite=Lax`, and `Secure` when HTTPS is detected.
- GitHub tokens are stored server-side and are never output to the HTML.
- GitHub tokens are encrypted at rest with AES-256-GCM. The encryption key is derived from the installation-specific application key; keep `config/database.local.php` private and backed up.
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

## Application updates

- The admin panel checks the latest stable release from `jalalbagheri95/github-home`.
- Publish a GitHub Release with a semantic version tag such as `v1.0.2` and upload a ZIP asset named `github-home-1.0.2.zip`.
- Build the ZIP from the release tag with `sh scripts/build-release.sh X.Y.Z`. The archive contains application files at its root, not inside a wrapper directory, and the script verifies the ZIP and prints its SHA-256 checksum. Upload the resulting `release/github-home-X.Y.Z.zip` to the matching GitHub Release. GitHub's release asset API must report a SHA-256 digest; the updater refuses assets without one.
- The updater verifies the asset digest, rejects unsafe paths, symbolic links and duplicate entries, stages files, and backs up every replaced file under `storage/updates/backups/` before installation. It supports static files throughout `assets/`, PHP templates under the application view directories, the known application configuration files, and explicit root entry points. It never overwrites `config/database.local.php`, `.env`, `cache/` or `storage/`, and does not delete files. The release build runs the same path allowlist validator before an archive can be published.
- Releases that require database schema changes must include a separately reviewed migration process. The updater intentionally does not execute SQL migrations automatically.
- Keep an independent hosting backup before installing major updates.
