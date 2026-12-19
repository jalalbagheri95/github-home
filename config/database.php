<?php
declare(strict_types=1);

/**
 * Central PDO access for the application.
 * Database credentials are written to database.local.php by the installer.
 */
final class Database
{
    private static ?PDO $connection = null;
    private const PREFIX = 'gpa_';

    public static function configured(): bool
    {
        return is_file(__DIR__ . '/database.local.php');
    }

    public static function config(): array
    {
        $file = __DIR__ . '/database.local.php';
        if (!is_file($file)) {
            throw new RuntimeException('Database is not configured.');
        }
        $config = require $file;
        if (!is_array($config)) {
            throw new RuntimeException('Database configuration is invalid.');
        }
        return $config;
    }

    public static function connectWith(array $config): PDO
    {
        $host = (string)($config['host'] ?? 'localhost');
        $port = (int)($config['port'] ?? 3306);
        $name = (string)($config['name'] ?? '');
        $user = (string)($config['user'] ?? '');
        $password = (string)($config['password'] ?? '');
        $charset = (string)($config['charset'] ?? 'utf8mb4');

        if ($name === '' || $user === '') {
            throw new RuntimeException('Database name and username are required.');
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];
        if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $options[constant('PDO::MYSQL_ATTR_INIT_COMMAND')] = "SET NAMES {$charset} COLLATE utf8mb4_unicode_ci";
        }
        return new PDO($dsn, $user, $password, $options);
    }

    public static function pdo(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }
        self::$connection = self::connectWith(self::config());
        return self::$connection;
    }

    public static function table(string $name): string
    {
        $allowed = ['admins', 'settings', 'login_attempts'];
        if (!in_array($name, $allowed, true)) {
            throw new InvalidArgumentException('Unknown database table.');
        }
        return self::PREFIX . $name;
    }

    public static function initializeSchema(PDO $pdo): void
    {
        $admins = self::PREFIX . 'admins';
        $settings = self::PREFIX . 'settings';
        $attempts = self::PREFIX . 'login_attempts';

        $pdo->exec("CREATE TABLE IF NOT EXISTS `{$admins}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `username` VARCHAR(80) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `password_hash` VARCHAR(255) NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_username` (`username`),
            UNIQUE KEY `uq_email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `{$settings}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `setting_key` VARCHAR(100) NOT NULL,
            `setting_value` LONGTEXT NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_setting_key` (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `{$attempts}` (
            `attempt_key` CHAR(64) NOT NULL,
            `attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `locked_until` DATETIME NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`attempt_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /**
     * Returns true when installed, false when setup is incomplete, and null when
     * the configured database cannot currently be reached.
     */
    public static function installationStatus(): ?bool
    {
        if (!self::configured()) {
            return false;
        }
        try {
            return self::getSetting('setup_completed') === '1';
        } catch (PDOException $exception) {
            // A reachable database with no settings table is an incomplete install,
            // not an outage. Let the installer resume and create the schema.
            $sqlState = (string)$exception->getCode();
            $driverState = (string)($exception->errorInfo[0] ?? '');
            if ($sqlState === '42S02' || $driverState === '42S02') {
                return false;
            }
            Logger::warning('Could not determine database installation status.', ['error' => $exception->getMessage()]);
            return null;
        } catch (Throwable $exception) {
            Logger::warning('Could not determine database installation status.', ['error' => $exception->getMessage()]);
            return null;
        }
    }

    public static function isInstalled(): bool
    {
        return self::installationStatus() === true;
    }

    public static function getSetting(string $key, ?string $default = null): ?string
    {
        $stmt = self::pdo()->prepare('SELECT setting_value FROM ' . self::table('settings') . ' WHERE setting_key = :key LIMIT 1');
        $stmt->execute(['key' => $key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : (string)$value;
    }

    public static function setSetting(string $key, ?string $value): void
    {
        $sql = 'INSERT INTO ' . self::table('settings') . ' (setting_key, setting_value) VALUES (:key, :value) '
            . 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)';
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(['key' => $key, 'value' => $value]);
    }

    public static function getAdminByUsername(string $username): ?array
    {
        $stmt = self::pdo()->prepare('SELECT * FROM ' . self::table('admins') . ' WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getAdminById(int $id): ?array
    {
        $stmt = self::pdo()->prepare('SELECT id, username, email, created_at FROM ' . self::table('admins') . ' WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
