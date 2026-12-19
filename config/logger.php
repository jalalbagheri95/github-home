<?php
declare(strict_types=1);

final class Logger
{
    private static function file(): string
    {
        return APP_ROOT . '/storage/logs/app.log';
    }

    public static function rotateIfNeeded(): void
    {
        foreach (['app.log', 'php-error.log'] as $name) {
            $path = APP_ROOT . '/storage/logs/' . $name;
            if (is_file($path) && (int)@filesize($path) > 5 * 1024 * 1024) {
                $backup = $path . '.1';
                @unlink($backup);
                if (@rename($path, $backup)) {
                    @touch($path);
                    @chmod($path, 0640);
                }
            }
        }
    }

    public static function write(string $level, string $message, array $context = []): void
    {
        $directory = dirname(self::file());
        if (!is_dir($directory)) {
            @mkdir($directory, 0750, true);
        }
        $path = self::file();
        if (is_file($path) && (int)@filesize($path) > 5 * 1024 * 1024) {
            self::rotateIfNeeded();
        }

        $safeContext = $context;
        foreach (['password', 'token', 'authorization', 'secret', 'database_password'] as $sensitive) {
            if (array_key_exists($sensitive, $safeContext)) {
                $safeContext[$sensitive] = '[redacted]';
            }
        }

        $line = sprintf(
            "[%s] %s: %s%s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $safeContext !== [] ? ' | ' . json_encode($safeContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''
        );
        @file_put_contents(self::file(), $line, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function tail(string $fileName, int $lines = 250): string
    {
        $allowed = ['app.log', 'php-error.log'];
        if (!in_array($fileName, $allowed, true)) {
            throw new InvalidArgumentException('Invalid log file.');
        }
        $path = APP_ROOT . '/storage/logs/' . $fileName;
        if (!is_file($path) || !is_readable($path)) {
            return '';
        }
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }
        $buffer = '';
        $position = 0;
        $lineCount = 0;
        fseek($handle, 0, SEEK_END);
        $position = ftell($handle);
        $chunkSize = 4096;
        $limit = max(1, min($lines, 500));
        while ($position > 0 && $lineCount <= $limit) {
            $readSize = min($chunkSize, $position);
            $position -= $readSize;
            fseek($handle, $position);
            $chunk = fread($handle, $readSize);
            if (!is_string($chunk)) {
                break;
            }
            $buffer = $chunk . $buffer;
            $lineCount = substr_count($buffer, "\n");
        }
        fclose($handle);
        $entries = preg_split('/\r?\n/', trim($buffer)) ?: [];
        return implode("\n", array_slice($entries, -$limit));
    }

    public static function clear(string $fileName): void
    {
        $allowed = ['app.log', 'php-error.log'];
        if (!in_array($fileName, $allowed, true)) {
            throw new InvalidArgumentException('Invalid log file.');
        }
        $path = APP_ROOT . '/storage/logs/' . $fileName;
        if (is_file($path)) {
            file_put_contents($path, '', LOCK_EX);
        }
    }
}
