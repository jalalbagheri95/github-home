<?php
declare(strict_types=1);

/** Safe, additive updater for published GitHub release assets. */
final class AppUpdater
{
    private const OWNER = 'jalalbagheri95';
    private const REPOSITORY = 'github-home';
    private const MAX_ARCHIVE_BYTES = 52428800;

    public static function latestRelease(): array
    {
        $release = GithubHttp::json('https://api.github.com/repos/' . self::OWNER . '/' . self::REPOSITORY . '/releases/latest');
        if (!empty($release['draft']) || !empty($release['prerelease'])) {
            throw new RuntimeException('The latest GitHub release is not a stable published release.');
        }
        $tag = (string)($release['tag_name'] ?? '');
        if (!preg_match('/^v?(\d+\.\d+\.\d+)$/', $tag, $match)) {
            throw new RuntimeException('The latest release has an unsupported version tag.');
        }
        $version = $match[1];
        $expectedAsset = 'github-home-' . $version . '.zip';
        $asset = null;
        foreach (($release['assets'] ?? []) as $candidate) {
            if (is_array($candidate) && ($candidate['name'] ?? '') === $expectedAsset) {
                $asset = $candidate;
                break;
            }
        }
        if (!is_array($asset)) {
            throw new RuntimeException('Release asset not found. Expected ' . $expectedAsset . '.');
        }
        $digest = (string)($asset['digest'] ?? '');
        if (!preg_match('/^sha256:([a-f0-9]{64})$/i', $digest, $digestMatch)) {
            throw new RuntimeException('The release asset has no valid SHA-256 digest. Refusing an unverifiable update.');
        }
        $downloadUrl = (string)($asset['browser_download_url'] ?? '');
        $expectedPrefix = 'https://github.com/' . self::OWNER . '/' . self::REPOSITORY . '/releases/download/';
        if (!str_starts_with($downloadUrl, $expectedPrefix)) {
            throw new RuntimeException('The release asset download URL is not trusted.');
        }
        return [
            'version' => $version,
            'tag' => $tag,
            'name' => (string)($release['name'] ?? $tag),
            'notes' => (string)($release['body'] ?? ''),
            'published_at' => (string)($release['published_at'] ?? ''),
            'html_url' => (string)($release['html_url'] ?? ''),
            'asset_name' => $expectedAsset,
            'asset_url' => $downloadUrl,
            'asset_size' => (int)($asset['size'] ?? 0),
            'sha256' => strtolower($digestMatch[1]),
            'available' => version_compare($version, APP_VERSION, '>'),
            'release_older' => version_compare($version, APP_VERSION, '<'),
        ];
    }

    public static function applyLatest(): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required to install updates.');
        }
        $release = self::latestRelease();
        if (!$release['available']) {
            throw new RuntimeException('No newer stable release is available.');
        }
        if ($release['asset_size'] < 1 || $release['asset_size'] > self::MAX_ARCHIVE_BYTES) {
            throw new RuntimeException('The release archive size is invalid or exceeds the 50 MB safety limit.');
        }

        $root = APP_ROOT;
        $updateRoot = $root . '/storage/updates';
        $backupDir = $updateRoot . '/backups/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
        $stageDir = $updateRoot . '/stage-' . bin2hex(random_bytes(5));
        if (!is_dir($updateRoot) && !@mkdir($updateRoot, 0750, true) && !is_dir($updateRoot)) {
            throw new RuntimeException('The private update directory cannot be created.');
        }
        $lockHandle = @fopen($updateRoot . '/update.lock', 'c');
        if ($lockHandle === false || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
            if (is_resource($lockHandle)) fclose($lockHandle);
            throw new RuntimeException('Another update is already running.');
        }
        if (!@mkdir($stageDir, 0750, true)) {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
            throw new RuntimeException('Could not create the update staging directory.');
        }

        $archivePath = $stageDir . '/release.zip';
        try {
            if (function_exists('set_time_limit')) @set_time_limit(180);
            self::download($release['asset_url'], $archivePath, $release['asset_size']);
            $actualDigest = hash_file('sha256', $archivePath);
            if (!is_string($actualDigest) || !hash_equals($release['sha256'], strtolower($actualDigest))) {
                throw new RuntimeException('The downloaded release failed SHA-256 verification.');
            }

            $zip = new ZipArchive();
            if ($zip->open($archivePath) !== true) {
                throw new RuntimeException('The release archive is not a valid ZIP file.');
            }
            $files = [];
            $totalUncompressed = 0;
            if ($zip->numFiles > 500) {
                $zip->close();
                throw new RuntimeException('The release archive contains too many entries.');
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (!is_string($name) || $name === '' || str_contains($name, "\0") || str_contains($name, '\\') || str_starts_with($name, '/')) {
                    throw new RuntimeException('The release archive contains an unsafe path.');
                }
                $parts = explode('/', trim($name, '/'));
                if (in_array('..', $parts, true) || in_array('.', $parts, true)) {
                    throw new RuntimeException('The release archive contains a path traversal entry.');
                }
                $stat = $zip->statIndex($i);
                if (!is_array($stat)) {
                    throw new RuntimeException('Could not inspect a release archive entry.');
                }
                $totalUncompressed += (int)($stat['size'] ?? 0);
                if ($totalUncompressed > 104857600) {
                    throw new RuntimeException('The expanded release archive exceeds the 100 MB safety limit.');
                }
                if (str_ends_with($name, '/')) {
                    continue;
                }
                // These directories contain installation-specific data and must never
                // be replaced by a release package, even if present in the ZIP.
                if (str_starts_with($name, 'storage/') || str_starts_with($name, 'cache/')) {
                    continue;
                }
                $opsys = 0;
                $attributes = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === ZipArchive::OPSYS_UNIX) {
                    $fileType = ($attributes >> 16) & 0170000;
                    if ($fileType === 0120000) {
                        throw new RuntimeException('Symbolic links are not allowed in update archives.');
                    }
                }
                if (!self::isAllowedPath($name)) {
                    throw new RuntimeException('The release archive contains a file outside the update allowlist: ' . $name);
                }
                if (isset($files[$name])) {
                    throw new RuntimeException('The release archive contains a duplicate file path: ' . $name);
                }
                $contents = $zip->getFromIndex($i);
                if (!is_string($contents)) {
                    throw new RuntimeException('Could not read release file: ' . $name);
                }
                $staged = $stageDir . '/files/' . $name;
                $directory = dirname($staged);
                if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
                    throw new RuntimeException('Could not prepare staged update files.');
                }
                if (file_put_contents($staged, $contents, LOCK_EX) === false) {
                    throw new RuntimeException('Could not write staged update file: ' . $name);
                }
                $files[$name] = $staged;
            }
            $zip->close();
            if (!isset($files['index.php'], $files['panel.php'], $files['config/bootstrap.php'], $files['assets/css/main.css'])) {
                throw new RuntimeException('The release archive is incomplete.');
            }
            if (!@mkdir($backupDir, 0750, true)) {
                throw new RuntimeException('Could not create the pre-update backup.');
            }

            $changed = [];
            try {
                foreach ($files as $relative => $staged) {
                    $destination = $root . '/' . $relative;
                    $directory = dirname($destination);
                    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
                        throw new RuntimeException('Could not create destination directory for ' . $relative);
                    }
                    $hadOriginal = is_file($destination);
                    $backup = $backupDir . '/' . $relative;
                    if ($hadOriginal) {
                        $backupParent = dirname($backup);
                        if (!is_dir($backupParent) && !@mkdir($backupParent, 0750, true) && !is_dir($backupParent)) {
                            throw new RuntimeException('Could not prepare backup for ' . $relative);
                        }
                        if (!@copy($destination, $backup)) {
                            throw new RuntimeException('Could not back up ' . $relative);
                        }
                    }
                    $temporary = $destination . '.update-' . bin2hex(random_bytes(4));
                    if (!@copy($staged, $temporary)) {
                        throw new RuntimeException('Could not prepare replacement for ' . $relative);
                    }
                    @chmod($temporary, $hadOriginal ? (fileperms($destination) & 0777) : 0644);
                    if (!@rename($temporary, $destination)) {
                        @unlink($temporary);
                        throw new RuntimeException('Could not install ' . $relative);
                    }
                    $changed[] = ['path' => $destination, 'backup' => $backup, 'had_original' => $hadOriginal];
                }
            } catch (Throwable $exception) {
                foreach (array_reverse($changed) as $entry) {
                    if ($entry['had_original'] && is_file($entry['backup'])) {
                        @copy($entry['backup'], $entry['path']);
                    } elseif (!$entry['had_original']) {
                        @unlink($entry['path']);
                    }
                }
                throw new RuntimeException('Update failed and changed files were rolled back: ' . $exception->getMessage(), 0, $exception);
            }

            Cache::clearDataFiles();
            PageCache::clearAll();
            Logger::info('Application updated successfully.', ['from' => APP_VERSION, 'to' => $release['version'], 'backup' => basename($backupDir)]);
            return ['version' => $release['version'], 'backup' => $backupDir, 'files' => count($files)];
        } finally {
            self::removeDirectory($stageDir);
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /** Return true only for application files that are safe to replace from a release. */
    public static function isAllowedPath(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\') || str_starts_with($path, '/') || str_ends_with($path, '/')) {
            return false;
        }
        if (in_array($path, ['.htaccess', 'config/.htaccess', 'views/.htaccess'], true)) {
            return true;
        }
        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_starts_with($segment, '.')) {
                return false;
            }
        }

        // Installation-specific state and credentials are never update targets.
        if ($segments[0] === 'storage' || $segments[0] === 'cache' || $path === 'config/database.local.php' || $path === '.env') {
            return false;
        }

        // Explicit root-level application entry points and documentation.
        if (in_array($path, ['README.md', 'index.php', 'panel.php', 'llms.txt', 'robots.txt'], true)) {
            return true;
        }

        // Only known application configuration files may be replaced.
        if (count($segments) === 2 && $segments[0] === 'config') {
            return in_array($segments[1], [
                'bootstrap.php', 'cache.php', 'database.php', 'github.php',
                'helpers.php', 'installer.php', 'logger.php', 'security.php', 'updater.php',
            ], true);
        }

        // PHP templates are executable application code; arbitrary files are not.
        if (count($segments) >= 2 && $segments[0] === 'views') {
            return in_array($segments[1], ['admin', 'errors', 'layouts', 'public'], true)
                && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'php';
        }

        // All static asset subdirectories are supported, but executable files are not.
        if (count($segments) >= 2 && $segments[0] === 'assets') {
            return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), [
                'avif', 'css', 'eot', 'gif', 'ico', 'jpeg', 'jpg', 'js', 'json', 'map',
                'mjs', 'otf', 'png', 'svg', 'txt', 'ttf', 'webp', 'woff', 'woff2',
            ], true);
        }

        return false;
    }

    private static function download(string $url, string $destination, int $expectedSize): void
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL extension is required to download updates.');
        }
        $file = fopen($destination, 'wb');
        if ($file === false) {
            throw new RuntimeException('Could not create the update download file.');
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_FILE => $file,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_PROTOCOLS_STR => 'https',
            CURLOPT_REDIR_PROTOCOLS_STR => 'https',
            CURLOPT_USERAGENT => 'GitHub-Home-Updater/' . APP_VERSION,
            CURLOPT_HTTPHEADER => ['Accept: application/octet-stream'],
        ]);
        $success = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        fclose($file);
        $actualSize = is_file($destination) ? (int)filesize($destination) : 0;
        if ($success !== true || $status !== 200 || $actualSize !== $expectedSize || $actualSize > self::MAX_ARCHIVE_BYTES) {
            @unlink($destination);
            throw new RuntimeException('Update download failed or returned an unexpected size. ' . ($error !== '' ? $error : 'HTTP ' . $status));
        }
    }

    private static function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $items = scandir($directory);
        if (!is_array($items)) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $directory . '/' . $item;
            if (is_dir($path) && !is_link($path)) self::removeDirectory($path);
            else @unlink($path);
        }
        @rmdir($directory);
    }
}
