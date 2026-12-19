<?php
declare(strict_types=1);

final class Security
{
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['_csrf'];
    }

    public static function verifyCsrf(): void
    {
        $submitted = (string)($_POST['_csrf'] ?? '');
        $known = (string)($_SESSION['_csrf'] ?? '');
        if ($submitted === '' || $known === '' || !hash_equals($known, $submitted)) {
            http_response_code(419);
            throw new RuntimeException('درخواست منقضی یا نامعتبر است. صفحه را دوباره بارگذاری کنید.');
        }
    }

    public static function clientKey(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $appKey = 'github-profile-app';
        if (Database::configured()) {
            try {
                $config = Database::config();
                $appKey = (string)($config['app_key'] ?? $appKey);
            } catch (Throwable) {
                // Keep a non-sensitive fallback for the first installation phase.
            }
        }
        return hash_hmac('sha256', $ip, $appKey);
    }

    public static function normalizeGithubUsername(string $input): string
    {
        $input = trim($input);
        if (filter_var($input, FILTER_VALIDATE_URL)) {
            $parts = parse_url($input);
            if (strtolower((string)($parts['host'] ?? '')) !== 'github.com') {
                throw new InvalidArgumentException('آدرس باید متعلق به github.com باشد.');
            }
            $segments = array_values(array_filter(explode('/', trim((string)($parts['path'] ?? ''), '/'))));
            $input = (string)($segments[0] ?? '');
        }
        $input = ltrim($input, '@');
        if (!preg_match('/^(?!-)[A-Za-z0-9-]{1,39}(?<!-)$/', $input)) {
            throw new InvalidArgumentException('نام کاربری گیت‌هاب معتبر نیست.');
        }
        return $input;
    }
}
