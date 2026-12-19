<?php
declare(strict_types=1);

final class Installer
{
    public static function existingDatabaseConfig(): array
    {
        if (!Database::configured()) {
            return ['host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'password' => '', 'charset' => 'utf8mb4'];
        }
        try {
            $config = Database::config();
            return [
                'host' => (string)($config['host'] ?? 'localhost'),
                'port' => (int)($config['port'] ?? 3306),
                'name' => (string)($config['name'] ?? ''),
                'user' => (string)($config['user'] ?? ''),
                'password' => (string)($config['password'] ?? ''),
                'charset' => 'utf8mb4',
            ];
        } catch (Throwable) {
            return ['host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'password' => '', 'charset' => 'utf8mb4'];
        }
    }

    public static function install(array $input): void
    {
        if (Database::isInstalled()) {
            throw new RuntimeException('برنامه قبلاً راه‌اندازی شده است.');
        }

        $host = trim((string)($input['db_host'] ?? 'localhost'));
        $port = (int)($input['db_port'] ?? 3306);
        $name = trim((string)($input['db_name'] ?? ''));
        $user = trim((string)($input['db_user'] ?? ''));
        $password = (string)($input['db_password'] ?? '');

        if (!preg_match('/^[A-Za-z0-9._:-]{1,190}$/', $host)) {
            throw new InvalidArgumentException('مقدار میزبان دیتابیس معتبر نیست.');
        }
        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('پورت دیتابیس معتبر نیست.');
        }
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $name) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $user)) {
            throw new InvalidArgumentException('نام دیتابیس و کاربر باید فقط شامل حروف انگلیسی، عدد و زیرخط باشند.');
        }

        $existing = self::existingDatabaseConfig();
        if ($password === '' && Database::configured()) {
            $password = (string)$existing['password'];
        }

        $adminUsername = trim((string)($input['admin_username'] ?? ''));
        $adminEmail = trim((string)($input['admin_email'] ?? ''));
        $adminPassword = (string)($input['admin_password'] ?? '');
        $adminPasswordConfirm = (string)($input['admin_password_confirm'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_.-]{3,80}$/', $adminUsername)) {
            throw new InvalidArgumentException('نام کاربری ادمین باید بین ۳ تا ۸۰ کاراکتر و شامل حروف انگلیسی، عدد، نقطه، خط تیره یا زیرخط باشد.');
        }
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminEmail) > 190) {
            throw new InvalidArgumentException('آدرس ایمیل ادمین معتبر نیست.');
        }
        if (strlen($adminPassword) < 12) {
            throw new InvalidArgumentException('رمز عبور ادمین باید حداقل ۱۲ کاراکتر باشد.');
        }
        if (!hash_equals($adminPassword, $adminPasswordConfirm)) {
            throw new InvalidArgumentException('تکرار رمز عبور با رمز اصلی یکسان نیست.');
        }

        $config = [
            'host' => $host,
            'port' => $port,
            'name' => $name,
            'user' => $user,
            'password' => $password,
            'charset' => 'utf8mb4',
            'app_key' => bin2hex(random_bytes(32)),
        ];

        // Verify credentials before writing secrets to disk.
        $pdo = Database::connectWith($config);
        $directory = APP_ROOT . '/config';
        if (!is_writable($directory)) {
            throw new RuntimeException('پوشه config برای PHP قابل نوشتن نیست. دسترسی آن را بررسی کنید.');
        }

        $file = $directory . '/database.local.php';
        $temporary = $file . '.tmp.' . bin2hex(random_bytes(4));
        $contents = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";
        if (@file_put_contents($temporary, $contents, LOCK_EX) === false) {
            throw new RuntimeException('امکان ذخیره تنظیمات دیتابیس وجود ندارد.');
        }
        @chmod($temporary, 0600);
        if (!@rename($temporary, $file)) {
            @unlink($temporary);
            throw new RuntimeException('امکان ثبت فایل تنظیمات دیتابیس وجود ندارد.');
        }
        @chmod($file, 0600);

        Database::initializeSchema($pdo);
        $pdo->beginTransaction();
        try {
            $count = (int)$pdo->query('SELECT COUNT(*) FROM ' . Database::table('admins'))->fetchColumn();
            if ($count === 0) {
                $stmt = $pdo->prepare('INSERT INTO ' . Database::table('admins') . ' (username, email, password_hash) VALUES (:username, :email, :password_hash)');
                $stmt->execute([
                    'username' => $adminUsername,
                    'email' => $adminEmail,
                    'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
                ]);
            } else {
                throw new RuntimeException('یک حساب ادمین از قبل وجود دارد. برای ادامه نصب، دیتابیس خالی یا نصب قبلی را بررسی کنید.');
            }

            $defaults = [
                'github_username' => 'jalalbagheri95',
                'github_token' => '',
                'debug_mode' => '0',
                'cache_ttl' => (string)Cache::DEFAULT_TTL,
                'social_links' => json_encode([
                    ['label' => 'Telegram', 'url' => 'https://t.me/jalalbagheri95'],
                    ['label' => 'WordPress', 'url' => 'https://profiles.wordpress.org/jalalbagheri95/'],
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'setup_completed' => '1',
                'app_version' => APP_VERSION,
            ];
            $setting = $pdo->prepare('INSERT INTO ' . Database::table('settings') . ' (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            foreach ($defaults as $key => $value) {
                $setting->execute(['key' => $key, 'value' => $value]);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        Logger::info('Initial setup completed.', ['admin' => $adminUsername]);
    }
}
