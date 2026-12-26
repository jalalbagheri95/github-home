<?php
declare(strict_types=1);

final class Cache
{
    public const DEFAULT_TTL = 43200; // 12 hours, as agreed.

    public static function ttl(): int
    {
        if (Database::configured() && Database::isInstalled()) {
            try {
                $value = (int)(Database::getSetting('cache_ttl', (string)self::DEFAULT_TTL) ?? self::DEFAULT_TTL);
                return max(300, min($value, 604800));
            } catch (Throwable) {
                return self::DEFAULT_TTL;
            }
        }
        return self::DEFAULT_TTL;
    }

    public static function boot(): void
    {
        foreach ([APP_ROOT . '/cache/pages', APP_ROOT . '/cache/data', APP_ROOT . '/storage/logs'] as $directory) {
            if (!is_dir($directory)) {
                @mkdir($directory, 0750, true);
            }
        }
        foreach ([APP_ROOT . '/storage/logs/app.log', APP_ROOT . '/storage/logs/php-error.log'] as $file) {
            if (!is_file($file)) {
                @touch($file);
                @chmod($file, 0640);
            }
        }
        Logger::rotateIfNeeded();
    }

    private static function dataPath(string $key): string
    {
        if (!preg_match('/^[a-z0-9_-]{1,80}$/i', $key)) {
            throw new InvalidArgumentException('Invalid cache key.');
        }
        return APP_ROOT . '/cache/data/' . $key . '.json';
    }

    public static function rememberJson(string $key, int $ttl, callable $fetch): mixed
    {
        $path = self::dataPath($key);
        $cached = null;
        if (is_file($path)) {
            $decoded = json_decode((string)@file_get_contents($path), true);
            if (is_array($decoded) && array_key_exists('data', $decoded)) {
                $cached = $decoded['data'];
                if ((int)($decoded['fetched_at'] ?? 0) + $ttl > time()) {
                    return $cached;
                }
            }
        }

        try {
            $data = $fetch();
            self::writeJson($key, $data);
            return $data;
        } catch (Throwable $exception) {
            Logger::warning('GitHub data refresh failed; stale cache will be used when available.', [
                'cache_key' => $key,
                'error' => $exception->getMessage(),
            ]);
            if ($cached !== null) {
                return $cached;
            }
            throw $exception;
        }
    }

    public static function writeJson(string $key, mixed $data): void
    {
        $path = self::dataPath($key);
        $payload = json_encode([
            'fetched_at' => time(),
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($payload === false) {
            throw new RuntimeException('Could not encode cached data.');
        }
        self::atomicWrite($path, $payload);
    }

    /** Write multiple cache records and restore prior versions if a disk write fails. */
    public static function writeJsonBatch(array $items): void
    {
        $prepared = [];
        foreach ($items as $key => $data) {
            $path = self::dataPath((string)$key);
            $payload = json_encode([
                'fetched_at' => time(),
                'data' => $data,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($payload === false) {
                throw new RuntimeException('Could not encode cached data.');
            }
            $temporary = $path . '.tmp.' . bin2hex(random_bytes(5));
            if (@file_put_contents($temporary, $payload, LOCK_EX) === false) {
                @unlink($temporary);
                foreach ($prepared as $entry) { @unlink($entry['temporary']); }
                throw new RuntimeException('Could not prepare cache update.');
            }
            @chmod($temporary, 0640);
            $prepared[] = ['path' => $path, 'temporary' => $temporary, 'backup' => $path . '.bak.' . bin2hex(random_bytes(5))];
        }

        $committed = [];
        try {
            foreach ($prepared as $entry) {
                $hadOriginal = is_file($entry['path']);
                if ($hadOriginal && !@copy($entry['path'], $entry['backup'])) {
                    throw new RuntimeException('Could not back up previous cache data.');
                }
                if (!@rename($entry['temporary'], $entry['path'])) {
                    throw new RuntimeException('Could not commit cache update.');
                }
                $committed[] = $entry + ['had_original' => $hadOriginal];
            }
        } catch (Throwable $exception) {
            foreach (array_reverse($committed) as $entry) {
                if (!empty($entry['had_original']) && is_file($entry['backup'])) {
                    @rename($entry['backup'], $entry['path']);
                } else {
                    @unlink($entry['path']);
                }
            }
            foreach ($prepared as $entry) {
                @unlink($entry['temporary']);
                @unlink($entry['backup']);
            }
            throw $exception;
        }

        foreach ($prepared as $entry) {
            @unlink($entry['backup']);
            @unlink($entry['temporary']);
        }
    }

    public static function readJson(string $key): mixed
    {
        $path = self::dataPath($key);
        if (!is_file($path)) {
            return null;
        }
        $decoded = json_decode((string)@file_get_contents($path), true);
        return is_array($decoded) && array_key_exists('data', $decoded) ? $decoded['data'] : null;
    }

    public static function deleteData(string $key): void
    {
        $path = self::dataPath($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function clearDataFiles(): void
    {
        foreach (['profile', 'repositories', 'organizations', 'readme'] as $key) {
            self::deleteData($key);
        }
        $currentYear = (int)date('Y');
        for ($year = $currentYear; $year >= $currentYear - 4; $year--) {
            self::deleteData('graphql_' . $year);
        }
    }

    public static function atomicWrite(string $path, string $contents): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Cache directory is not writable.');
        }
        $temporary = $path . '.tmp.' . bin2hex(random_bytes(5));
        if (@file_put_contents($temporary, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Could not write temporary cache file.');
        }
        @chmod($temporary, 0640);
        if (!@rename($temporary, $path)) {
            @unlink($temporary);
            throw new RuntimeException('Could not atomically replace cache file.');
        }
    }
}

final class PageCache
{
    private static function path(string $route): string
    {
        $name = $route === 'repositories' ? 'repositories' : 'overview';
        return APP_ROOT . '/cache/pages/' . $name . '.html';
    }

    public static function get(string $route, int $ttl): ?string
    {
        $path = self::path($route);
        if (!is_file($path) || (filemtime($path) ?: 0) + $ttl <= time()) {
            return null;
        }
        $contents = @file_get_contents($path);
        return is_string($contents) ? $contents : null;
    }

    public static function getStale(string $route): ?string
    {
        $path = self::path($route);
        if (!is_file($path)) {
            return null;
        }
        $contents = @file_get_contents($path);
        return is_string($contents) ? $contents : null;
    }

    public static function put(string $route, string $html): void
    {
        Cache::atomicWrite(self::path($route), $html);
    }

    public static function clearAll(): void
    {
        foreach (['overview', 'repositories'] as $route) {
            $path = self::path($route);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
