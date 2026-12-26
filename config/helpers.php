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

/** Build a branded, data-driven Open Graph card. SVG keeps generation dependency-free on shared hosting. */
function render_profile_social_card(array $profile): string
{
    $identity = get_profile_identity();
    $login = trim((string)($profile['login'] ?? GithubService::username()));
    $name = $identity['name'] !== '' ? $identity['name'] : (trim((string)($profile['name'] ?? '')) ?: $login);
    $title = $identity['job_title'] !== '' ? $identity['job_title'] : 'Developer';
    $description = $identity['description'] !== '' ? $identity['description'] : trim((string)($profile['bio'] ?? ''));
    if ($description === '') $description = 'Building fast, accessible and reliable web experiences.';
    $avatar = (string)($profile['avatar_url'] ?? '');
    if (!filter_var($avatar, FILTER_VALIDATE_URL) || strtolower((string)parse_url($avatar, PHP_URL_SCHEME)) !== 'https') $avatar = '';
    $topics = array_slice($identity['knows_about'], 0, 4);
    $website = $identity['website'] !== '' ? $identity['website'] : trim((string)($profile['blog'] ?? ''));
    $esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    $wrap = static function (string $value, int $limit, int $maxLines): array {
        $words = preg_split('/\s+/u', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = []; $line = '';
        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            if (mb_strlen($candidate) > $limit && $line !== '') { $lines[] = $line; $line = $word; }
            else $line = $candidate;
            if (count($lines) >= $maxLines) break;
        }
        if ($line !== '' && count($lines) < $maxLines) $lines[] = $line;
        if (count($lines) === $maxLines && count($words) > 0) {
            $joined = implode(' ', $lines);
            if (mb_strlen($joined) < mb_strlen(trim($value))) $lines[$maxLines - 1] = rtrim(mb_substr($lines[$maxLines - 1], 0, max(1, $limit - 1))) . '…';
        }
        return $lines;
    };
    $descriptionLines = $wrap($description, 47, 3);
    $descriptionSvg = '';
    foreach ($descriptionLines as $i => $line) $descriptionSvg .= '<text x="92" y="356" dy="' . ($i * 39) . '" class="bio">' . $esc($line) . '</text>';
    $topicSvg = '';
    foreach ($topics as $i => $topic) {
        $x = 92 + ($i * 205);
        $topicSvg .= '<rect x="' . $x . '" y="493" width="188" height="42" rx="21" fill="#212a35" stroke="#394553"/><text x="' . ($x + 94) . '" y="520" text-anchor="middle" class="topic">' . $esc(mb_strimwidth($topic, 0, 22, '…')) . '</text>';
    }
    $avatarSvg = $avatar !== '' ? '<image href="' . $esc($avatar) . '" x="794" y="78" width="330" height="430" preserveAspectRatio="xMidYMid slice" clip-path="url(#avatarClip)"/>' : '<circle cx="959" cy="292" r="118" fill="#303b49"/><text x="959" y="316" text-anchor="middle" font-size="88" fill="#e6edf3">' . $esc(mb_strtoupper(mb_substr($name, 0, 1))) . '</text>';
    $websiteSvg = $website !== '' ? '<text x="92" y="579" class="small">' . $esc(mb_strimwidth(preg_replace('#^https?://#', '', $website), 0, 48, '…')) . '</text>' : '<text x="92" y="579" class="small">github.com/' . $esc($login) . '</text>';
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="1200" height="630" viewBox="0 0 1200 630"><defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#0d1117"/><stop offset="1" stop-color="#161b22"/></linearGradient><linearGradient id="accent" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#2ea043"/><stop offset="1" stop-color="#3fb950"/></linearGradient><clipPath id="avatarClip"><rect x="794" y="78" width="330" height="430" rx="24"/></clipPath></defs><rect width="1200" height="630" fill="url(#bg)"/><g fill="none" stroke="#30363d" stroke-width="1"><path d="M760 0V630M0 548H1200"/><circle cx="1090" cy="570" r="245"/><circle cx="1090" cy="570" r="205"/><circle cx="1090" cy="570" r="165"/></g><path d="M92 92h48v48h-18v-30h-30v30H74V92z" fill="url(#accent)"/><path d="M154 92h18v48h-18z" fill="#e6edf3"/><text x="92" y="218" class="name">' . $esc(mb_strimwidth($name, 0, 28, '…')) . '</text><text x="94" y="272" class="title">' . $esc(mb_strimwidth($title, 0, 48, '…')) . '</text>' . $descriptionSvg . $topicSvg . $websiteSvg . '<rect x="778" y="62" width="362" height="462" rx="30" fill="#010409" stroke="#30363d" stroke-width="2"/><rect x="786" y="70" width="346" height="446" rx="26" fill="#21262d"/>' . $avatarSvg . '<rect x="92" y="602" width="34" height="4" rx="2" fill="#3fb950"/><text x="145" y="610" class="handle">@' . $esc($login) . '</text><g fill="#8b949e"><circle cx="1090" cy="574" r="5"/><circle cx="1112" cy="574" r="5"/><circle cx="1134" cy="574" r="5"/></g><style>.name{font:600 54px -apple-system,BlinkMacSystemFont,Segoe UI,Arial,sans-serif;fill:#f0f6fc;letter-spacing:-1.5px}.title{font:500 27px -apple-system,BlinkMacSystemFont,Segoe UI,Arial,sans-serif;fill:#3fb950}.bio{font:400 25px -apple-system,BlinkMacSystemFont,Segoe UI,Arial,sans-serif;fill:#c9d1d9}.topic{font:500 17px -apple-system,BlinkMacSystemFont,Segoe UI,Arial,sans-serif;fill:#c9d1d9}.small{font:400 18px -apple-system,BlinkMacSystemFont,Segoe UI,Arial,sans-serif;fill:#8b949e}.handle{font:500 16px -apple-system,BlinkMacSystemFont,Segoe UI,Arial,sans-serif;fill:#8b949e}</style></svg>';
}
