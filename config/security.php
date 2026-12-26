<?php
declare(strict_types=1);

final class Security
{
    private const SECRET_PREFIX = 'enc:v1:';

    private static function secretKey(): string
    {
        $config = Database::config();
        $appKey = (string)($config['app_key'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/i', $appKey)) {
            throw new RuntimeException('Application encryption key is missing or invalid.');
        }
        return hash('sha256', "github-home:secret:v1\0" . hex2bin($appKey), true);
    }

    public static function encryptSecret(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }
        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', self::secretKey(), OPENSSL_RAW_DATA, $nonce, $tag, 'github-home:v1', 16);
        if (!is_string($ciphertext) || strlen($tag) !== 16) {
            throw new RuntimeException('Could not encrypt the GitHub token.');
        }
        return self::SECRET_PREFIX . rtrim(strtr(base64_encode($nonce . $tag . $ciphertext), '+/', '-_'), '=');
    }

    public static function decryptSecret(string $stored): string
    {
        if ($stored === '' || !str_starts_with($stored, self::SECRET_PREFIX)) {
            return $stored; // Backward compatibility for tokens saved by older releases.
        }
        $encoded = substr($stored, strlen(self::SECRET_PREFIX));
        $raw = base64_decode(strtr($encoded, '-_', '+/'), true);
        if (!is_string($raw) || strlen($raw) < 29) {
            throw new RuntimeException('The stored GitHub token is corrupted.');
        }
        $nonce = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', self::secretKey(), OPENSSL_RAW_DATA, $nonce, $tag, 'github-home:v1');
        if (!is_string($plaintext)) {
            throw new RuntimeException('Could not decrypt the stored GitHub token. Check the application key.');
        }
        return $plaintext;
    }

    public static function isEncryptedSecret(string $value): bool
    {
        return str_starts_with($value, self::SECRET_PREFIX);
    }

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
