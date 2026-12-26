<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';

// Public delivery for the locally managed social-card image; the file itself stays under protected storage/.
$requestedPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
if (rtrim($requestedPath, '/') === '/media/share-card') {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }
    $filename = get_profile_share_image();
    if ($filename === '') {
        http_response_code(404);
        exit;
    }
    $mediaPath = APP_ROOT . '/storage/media/' . $filename;
    if (!is_file($mediaPath)) {
        http_response_code(404);
        exit;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($mediaPath);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($mediaPath));
    header('Cache-Control: public, max-age=86400, stale-while-revalidate=604800');
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') readfile($mediaPath);
    exit;
}

// Dynamic raster Open Graph image, populated from the live profile and local identity settings.
if (rtrim($requestedPath, '/') === '/media/social-card.png') {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }
    try {
        $profile = (new GithubService())->profile();
        $png = render_profile_social_card($profile);
        if ($png === '') throw new RuntimeException('Social card could not be generated.');
        header('Content-Type: image/png');
        header('Content-Length: ' . strlen($png));
        header('Cache-Control: public, max-age=3600, stale-while-revalidate=86400');
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo $png;
    } catch (Throwable $exception) {
        Logger::warning('Could not render dynamic social card.', ['error' => $exception->getMessage()]);
        http_response_code(503);
    }
    exit;
}

$installationStatus = Database::installationStatus();
if ($installationStatus === false) {
    http_response_code(503);
    echo render_public_layout('errors/503', [
        'title' => 'Setup required',
        'activeTab' => '',
        'profile' => null,
        'organizations' => [],
        'socialLinks' => [],
    ]);
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    echo render_public_layout('errors/405', [
        'title' => 'Method not allowed',
        'activeTab' => '',
        'profile' => null,
        'organizations' => [],
        'socialLinks' => [],
    ]);
    exit;
}

$path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$path = '/' . trim($path, '/');
if ($path === '/') {
    $route = 'overview';
} elseif ($path === '/repositories') {
    $route = 'repositories';
} else {
    render_error_page(404);
    exit;
}

if ($installationStatus === null) {
    $fallbackHtml = PageCache::get($route, Cache::DEFAULT_TTL) ?? PageCache::getStale($route);
    if ($fallbackHtml !== null) {
        header('X-Profile-Cache: stale-if-database-unavailable');
        header('Content-Type: text/html; charset=UTF-8');
        echo $fallbackHtml;
        exit;
    }
    http_response_code(503);
    echo render_public_layout('errors/503', [
        'title' => 'Database unavailable',
        'activeTab' => '',
        'profile' => null,
        'organizations' => [],
        'socialLinks' => [],
    ]);
    exit;
}

$ttl = Cache::ttl();
$currentYear = (int)date('Y');
$requestedYear = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
$selectedYear = is_int($requestedYear) && $requestedYear >= $currentYear - 4 && $requestedYear <= $currentYear
    ? $requestedYear
    : $currentYear;
$usePageCache = $route !== 'overview';
$cachedHtml = $usePageCache ? PageCache::get($route, $ttl) : null;
if ($cachedHtml !== null) {
    header('Content-Type: text/html; charset=UTF-8');
    echo $cachedHtml;
    exit;
}

try {
    $github = new GithubService();
    $profile = $github->profile();
    $organizations = $github->organizations();
    $socialLinks = get_social_links();

    $data = [
        'title' => $route === 'repositories' ? 'Repositories' : 'Overview',
        'activeTab' => $route,
        'profile' => $profile,
        'organizations' => $organizations,
        'socialLinks' => $socialLinks,
    ];

    if ($route === 'overview') {
        $data['readmeHtml'] = $github->readmeHtml();
        $data['pinnedRepositories'] = $github->pinnedRepositories();
        $data['contributions'] = $github->contributions($selectedYear);
        $data['selectedContributionYear'] = $selectedYear;
        $view = 'public/overview';
    } else {
        $data['repositories'] = $github->repositories();
        $view = 'public/repositories';
    }

    $html = render_public_layout($view, $data);
    try {
        if ($usePageCache) PageCache::put($route, $html);
    } catch (Throwable $cacheException) {
        Logger::warning('Could not write public HTML cache.', ['route' => $route, 'error' => $cacheException->getMessage()]);
    }

    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
} catch (Throwable $exception) {
    Logger::error('Public page rendering failed.', [
        'route' => $route,
        'error' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
    ]);
    $staleHtml = PageCache::getStale($route);
    if ($staleHtml !== null) {
        header('X-Profile-Cache: stale-if-error');
        header('Content-Type: text/html; charset=UTF-8');
        echo $staleHtml;
        exit;
    }
    render_error_page(500);
}
