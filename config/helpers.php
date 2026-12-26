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

/** Render a raster Open Graph card. PNG is used for broad crawler compatibility. */
function render_profile_social_card(array $profile): string
{
    $fallback = @file_get_contents(APP_ROOT . '/assets/images/social-card.png');
    if (!extension_loaded('gd') || !function_exists('imagettftext')) return is_string($fallback) ? $fallback : '';

    $identity = get_profile_identity();
    $login = trim((string)($profile['login'] ?? GithubService::username()));
    $name = $identity['name'] !== '' ? $identity['name'] : (trim((string)($profile['name'] ?? '')) ?: $login);
    $title = $identity['job_title'] !== '' ? $identity['job_title'] : 'Developer';
    $description = $identity['description'] !== '' ? $identity['description'] : trim((string)($profile['bio'] ?? ''));
    if ($description === '') $description = 'Building fast, accessible and reliable web experiences.';
    $website = $identity['website'] !== '' ? $identity['website'] : trim((string)($profile['blog'] ?? ''));
    $font = APP_ROOT . '/assets/fonts/OpenSans-Regular.ttf';
    $bold = APP_ROOT . '/assets/fonts/OpenSans-Bold.ttf';
    if (!is_file($font) || !is_file($bold)) return is_string($fallback) ? $fallback : '';

    $im = imagecreatetruecolor(1200, 630);
    imageantialias($im, true);
    $bg1 = [13, 17, 23]; $bg2 = [22, 27, 34];
    for ($y = 0; $y < 630; $y++) {
        $t = $y / 629;
        $color = imagecolorallocate($im, (int)($bg1[0] * (1 - $t) + $bg2[0] * $t), (int)($bg1[1] * (1 - $t) + $bg2[1] * $t), (int)($bg1[2] * (1 - $t) + $bg2[2] * $t));
        imageline($im, 0, $y, 1199, $y, $color);
    }
    $c = static fn(int $r, int $g, int $b): int => imagecolorallocate($im, $r, $g, $b);
    $white = $c(240, 246, 252); $muted = $c(201, 209, 217); $gray = $c(139, 148, 158); $green = $c(63, 185, 80); $line = $c(48, 54, 61); $panel = $c(33, 38, 45);
    imageline($im, 760, 0, 760, 630, $line);
    imageline($im, 0, 548, 1200, 548, $line);
    foreach ([245, 205, 165] as $radius) imageellipse($im, 1090, 570, $radius * 2, $radius * 2, $line);
    imagefilledrectangle($im, 74, 92, 172, 140, $green);
    imagettftext($im, 29, 0, 91, 128, $white, $bold, 'GH');

    $draw = static function (string $text, int $size, int $x, int $y, int $color, string $face = 'regular') use ($im, $font, $bold): void {
        imagettftext($im, $size, 0, $x, $y, $color, $face === 'bold' ? $bold : $font, $text);
    };
    $short = static function (string $value, int $max): string {
        return function_exists('mb_strimwidth') ? mb_strimwidth($value, 0, $max, '…', 'UTF-8') : substr($value, 0, $max);
    };
    $draw($short($name, 27), 45, 92, 218, $white, 'bold');
    $draw($short($title, 45), 25, 94, 272, $green);
    $words = preg_split('/\s+/u', trim($description), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $lines = []; $current = '';
    foreach ($words as $word) {
        $candidate = $current === '' ? $word : $current . ' ' . $word;
        if ($current !== '' && imagettfbbox(23, 0, $font, $candidate)[2] > 620) { $lines[] = $current; $current = $word; }
        else $current = $candidate;
        if (count($lines) >= 3) break;
    }
    if ($current !== '' && count($lines) < 3) $lines[] = $current;
    foreach (array_slice($lines, 0, 3) as $i => $lineText) $draw($lineText, 23, 94, 355 + ($i * 39), $muted);

    $x = 92;
    foreach (array_slice($identity['knows_about'], 0, 3) as $topic) {
        $label = $short((string)$topic, 19);
        $width = min(190, max(110, (int)(imagettfbbox(15, 0, $font, $label)[2] + 38)));
        imagefilledrectangle($im, $x, 485, $x + $width, 527, $panel);
        imagerectangle($im, $x, 485, $x + $width, 527, $line);
        $draw($label, 15, $x + 18, 512, $muted);
        $x += $width + 14;
    }
    imagefilledrectangle($im, 778, 62, 1140, 524, $c(1, 4, 9));
    imagerectangle($im, 778, 62, 1140, 524, $line);
    imagefilledrectangle($im, 786, 70, 1132, 516, $panel);

    $avatarUrl = (string)($profile['avatar_url'] ?? '');
    if (filter_var($avatarUrl, FILTER_VALIDATE_URL) && strtolower((string)parse_url($avatarUrl, PHP_URL_SCHEME)) === 'https' && strtolower((string)parse_url($avatarUrl, PHP_URL_HOST)) === 'avatars.githubusercontent.com' && function_exists('curl_init')) {
        $curl = curl_init($avatarUrl);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6, CURLOPT_MAXFILESIZE => 3 * 1024 * 1024, CURLOPT_USERAGENT => 'GitHub-Home-Social-Card/' . APP_VERSION]);
        $avatarData = curl_exec($curl); $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE); curl_close($curl);
        if (is_string($avatarData) && $status === 200 && strlen($avatarData) <= 3 * 1024 * 1024) {
            $avatar = @imagecreatefromstring($avatarData);
            if ($avatar !== false) {
                $aw = imagesx($avatar); $ah = imagesy($avatar); $scale = max(346 / $aw, 446 / $ah);
                $nw = (int)ceil($aw * $scale); $nh = (int)ceil($ah * $scale);
                $resized = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($resized, $avatar, 0, 0, 0, 0, $nw, $nh, $aw, $ah);
                imagecopy($im, $resized, 786, 70, max(0, (int)(($nw - 346) / 2)), max(0, (int)(($nh - 446) / 2)), 346, 446);
                imagedestroy($resized); imagedestroy($avatar);
            }
        }
    }
    $footer = $website !== '' ? $short(preg_replace('#^https?://#', '', $website), 48) : 'github.com/' . $login;
    imagefilledrectangle($im, 92, 602, 126, 606, $green);
    $draw($footer, 15, 145, 612, $gray);
    ob_start(); imagepng($im, null, 7); $png = (string)ob_get_clean(); imagedestroy($im);
    return $png !== '' ? $png : (is_string($fallback) ? $fallback : '');
}
