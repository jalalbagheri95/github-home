<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $base = strtolower(rtrim((string)($_SERVER['HTTP_HOST'] ?? ''), '/'));
    if ($base !== '' && !preg_match('/\A[a-z0-9.-]+(?::[0-9]{1,5})?\z/i', $base)) $base = '';
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https') ? 'https' : 'http';
    if ($base === '') {
        return '/' . ltrim($path, '/');
    }
    return $scheme . '://' . $base . '/' . ltrim($path, '/');
}

function redirect_to(string $path): never
{
    header('Location: /' . ltrim($path, '/'), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    $message = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return is_array($message) ? $message : null;
}

function render_view(string $view, array $data = []): string
{
    $file = APP_ROOT . '/views/' . ltrim($view, '/') . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('View not found: ' . $view);
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    return (string)ob_get_clean();
}

function render_public_layout(string $view, array $data = []): string
{
    $content = render_view($view, $data);
    $data['content'] = $content;
    return render_view('layouts/main', $data);
}

function render_error_page(int $status, string $message = ''): void
{
    http_response_code($status);
    $view = match ($status) { 404 => 'errors/404', 405 => 'errors/405', 503 => 'errors/503', default => 'errors/500' };
    $html = render_public_layout($view, [
        'title' => $status . ' · ' . ($status === 404 ? 'Page not found' : 'Server error'),
        'activeTab' => '',
        'profile' => null,
        'organizations' => [],
        'socialLinks' => [],
        'message' => $message,
    ]);
    echo $html;
}

function get_social_links(): array
{
    $raw = Database::getSetting('social_links', '[]') ?? '[]';
    $links = json_decode($raw, true);
    if (!is_array($links)) {
        return [];
    }
    return array_values(array_filter($links, static function ($item): bool {
        if (!is_array($item) || empty($item['label']) || empty($item['url'])) {
            return false;
        }
        return filter_var($item['url'], FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string)parse_url($item['url'], PHP_URL_SCHEME)), ['http', 'https'], true);
    }));
}

function app_title(): string
{
    return 'Jim · Developer profile';
}


/** Locally managed professional identity, deliberately independent from GitHub profile data. */
function get_profile_identity(): array
{
    try {
        if (!Database::configured() || !Database::isInstalled()) return ['name' => '', 'job_title' => '', 'description' => '', 'website' => '', 'knows_about' => []];
        $topics = json_decode((string)(Database::getSetting('identity_knows_about', '[]') ?? '[]'), true);
        return [
            'name' => trim((string)(Database::getSetting('identity_name', '') ?? '')),
            'job_title' => trim((string)(Database::getSetting('identity_job_title', '') ?? '')),
            'description' => trim((string)(Database::getSetting('identity_description', '') ?? '')),
            'website' => trim((string)(Database::getSetting('identity_website', '') ?? '')),
            'knows_about' => is_array($topics) ? array_values(array_filter($topics, 'is_string')) : [],
        ];
    } catch (Throwable $exception) {
        Logger::warning('Could not load professional identity settings.', ['error' => $exception->getMessage()]);
        return ['name' => '', 'job_title' => '', 'description' => '', 'website' => '', 'knows_about' => []];
    }
}

function get_profile_share_image(): string
{
    try {
        if (!Database::configured() || !Database::isInstalled()) return '';
        $filename = (string)(Database::getSetting('identity_share_image', '') ?? '');
        return in_array($filename, ['share-card.jpg', 'share-card.png', 'share-card.webp'], true)
            && is_file(APP_ROOT . '/storage/media/' . $filename) ? $filename : '';
    } catch (Throwable) {
        return '';
    }
}
