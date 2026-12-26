<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/config/installer.php';

function panel_render(string $view, array $data = []): void
{
    $flashMessage = pull_flash();
    $data['flashMessage'] = $flashMessage;
    $content = render_view($view, $data);
    echo render_view('layouts/admin', [
        'content' => $content,
        'title' => $data['title'] ?? 'Admin panel',
        'admin' => $data['admin'] ?? null,
        'activePage' => $data['activePage'] ?? '',
        'flashMessage' => $flashMessage,
    ]);
}

function panel_login_attempt(string $username, string $password): bool
{
    $key = Security::clientKey();
    $stmt = Database::pdo()->prepare('SELECT attempts, locked_until FROM ' . Database::table('login_attempts') . ' WHERE attempt_key = :key LIMIT 1');
    $stmt->execute(['key' => $key]);
    $attempt = $stmt->fetch();
    if ($attempt && !empty($attempt['locked_until']) && strtotime((string)$attempt['locked_until']) > time()) {
        throw new RuntimeException('تلاش‌های ورود بیش از حد بوده است. ۱۵ دقیقه بعد دوباره امتحان کنید.');
    }

    $admin = Database::getAdminByUsername($username);
    $hash = null;
    if ($admin) {
        $hashStmt = Database::pdo()->prepare('SELECT password_hash FROM ' . Database::table('admins') . ' WHERE id = :id LIMIT 1');
        $hashStmt->execute(['id' => $admin['id']]);
        $hash = $hashStmt->fetchColumn();
    }
    $valid = is_string($hash) && password_verify($password, $hash);

    if (!$valid) {
        $attempts = (int)($attempt['attempts'] ?? 0) + 1;
        $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
        $upsert = Database::pdo()->prepare('INSERT INTO ' . Database::table('login_attempts') . ' (attempt_key, attempts, locked_until) VALUES (:key, :attempts, :locked) ON DUPLICATE KEY UPDATE attempts = VALUES(attempts), locked_until = VALUES(locked_until)');
        $upsert->execute(['key' => $key, 'attempts' => $attempts, 'locked' => $lockedUntil]);
        return false;
    }

    $delete = Database::pdo()->prepare('DELETE FROM ' . Database::table('login_attempts') . ' WHERE attempt_key = :key');
    $delete->execute(['key' => $key]);
    $_SESSION['admin_id'] = (int)$admin['id'];
    session_regenerate_id(true);
    Logger::info('Admin login successful.', ['admin_id' => (int)$admin['id']]);
    return true;
}

function panel_handle_post(?array $admin): void
{
    Security::verifyCsrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'install') {
        Installer::install($_POST);
        flash('success', 'راه‌اندازی اولیه با موفقیت انجام شد. اکنون وارد پنل شوید.');
        redirect_to('panel');
    }

    if ($action === 'login') {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if (panel_login_attempt($username, $password)) {
            flash('success', 'با موفقیت وارد شدید.');
            redirect_to('panel');
        }
        flash('error', 'نام کاربری یا رمز عبور صحیح نیست.');
        redirect_to('panel');
    }

    if (!$admin) {
        flash('error', 'برای انجام این عملیات ابتدا وارد شوید.');
        redirect_to('panel');
    }

    switch ($action) {
        case 'logout':
            Logger::info('Admin logged out.', ['admin_id' => $admin['id']]);
            $_SESSION = [];
            session_regenerate_id(true);
            flash('success', 'از حساب مدیریت خارج شدید.');
            redirect_to('panel');

        case 'save_github':
            $oldUsername = Database::getSetting('github_username', 'jalalbagheri95') ?: 'jalalbagheri95';
            $oldTokenStored = (string)(Database::getSetting('github_token', '') ?? '');
            $oldToken = Security::decryptSecret($oldTokenStored);
            $username = Security::normalizeGithubUsername((string)($_POST['github_username'] ?? ''));
            $token = trim((string)($_POST['github_token'] ?? ''));
            if (!empty($_POST['clear_github_token'])) {
                $token = '';
            } elseif ($token === '') {
                $token = $oldToken;
            }
            if ($token !== '' && (strlen($token) < 20 || strlen($token) > 255 || !preg_match('/^[A-Za-z0-9_]+$/', $token))) {
                throw new InvalidArgumentException('توکن گیت‌هاب معتبر به نظر نمی‌رسد.');
            }
            if ($token !== '' && !hash_equals($oldToken, $token)) {
                GithubService::validateToken($token);
            }
            Database::setSetting('github_username', $username);
            Database::setSetting('github_token', $token !== '' ? Security::encryptSecret($token) : '');
            if ($username !== $oldUsername) {
                foreach (['profile', 'repositories', 'organizations', 'readme', 'graphql'] as $key) {
                    Cache::deleteData($key);
                }
            } elseif (!hash_equals($token, $oldToken)) {
                Cache::deleteData('graphql');
            }
            PageCache::clearAll();
            flash('success', 'تنظیمات گیت‌هاب ذخیره شد.');
            redirect_to('panel/github');

        case 'refresh_github':
            $result = (new GithubService())->refreshAll();
            if (!empty($result['graphql_error'])) {
                flash('error', 'اطلاعات اصلی دریافت شد، اما داده‌های GraphQL کامل نشد: ' . $result['graphql_error'] . ' جزئیات بیشتر در گزارش‌ها ثبت شده است.');
            } else {
                flash('success', 'اطلاعات گیت‌هاب با موفقیت دریافت و کش صفحات پاک‌سازی شد.');
            }
            redirect_to('panel/github');

        case 'check_update':
            $release = AppUpdater::latestRelease();
            flash('success', $release['available'] ? 'نسخه ' . $release['version'] . ' برای نصب آماده است.' : 'برنامه از آخرین نسخه پایدار منتشرشده استفاده می‌کند.');
            redirect_to('panel/update');

        case 'apply_update':
            $result = AppUpdater::applyLatest();
            flash('success', 'به‌روزرسانی به نسخه ' . $result['version'] . ' انجام شد. نسخه پشتیبان در storage/updates/backups نگهداری شده است.');
            redirect_to('panel/update');

        case 'save_social':
            $fields = [
                'Website' => 'social_website',
                'Telegram' => 'social_telegram',
                'LinkedIn' => 'social_linkedin',
                'Instagram' => 'social_instagram',
                'X' => 'social_x',
                'WordPress' => 'social_wordpress',
            ];
            $links = [];
            foreach ($fields as $label => $field) {
                $url = trim((string)($_POST[$field] ?? ''));
                if ($url === '') {
                    continue;
                }
                if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                    throw new InvalidArgumentException('آدرس ' . $label . ' معتبر نیست.');
                }
                $links[] = ['label' => $label, 'url' => $url];
            }
            Database::setSetting('social_links', json_encode($links, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            PageCache::clearAll();
            flash('success', 'لینک‌های اجتماعی ذخیره شدند.');
            redirect_to('panel/settings');

        case 'save_debug':
            Database::setSetting('debug_mode', !empty($_POST['debug_mode']) ? '1' : '0');
            flash('success', 'وضعیت Debug ذخیره شد. از درخواست بعدی اعمال می‌شود.');
            redirect_to('panel/settings');

        case 'change_password':
            $oldPassword = (string)($_POST['old_password'] ?? '');
            $newPassword = (string)($_POST['new_password'] ?? '');
            $confirmPassword = (string)($_POST['new_password_confirm'] ?? '');
            $stmt = Database::pdo()->prepare('SELECT password_hash FROM ' . Database::table('admins') . ' WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $admin['id']]);
            $oldHash = $stmt->fetchColumn();
            if (!is_string($oldHash) || !password_verify($oldPassword, $oldHash)) {
                throw new RuntimeException('رمز عبور فعلی صحیح نیست.');
            }
            if (strlen($newPassword) < 12) {
                throw new InvalidArgumentException('رمز جدید باید حداقل ۱۲ کاراکتر باشد.');
            }
            if (!hash_equals($newPassword, $confirmPassword)) {
                throw new InvalidArgumentException('تکرار رمز جدید صحیح نیست.');
            }
            $update = Database::pdo()->prepare('UPDATE ' . Database::table('admins') . ' SET password_hash = :hash WHERE id = :id');
            $update->execute(['hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $admin['id']]);
            session_regenerate_id(true);
            Logger::info('Admin password changed.', ['admin_id' => $admin['id']]);
            flash('success', 'رمز عبور با موفقیت تغییر کرد.');
            redirect_to('panel/security');

        case 'clear_log':
            $file = (string)($_POST['log_file'] ?? 'app.log');
            Logger::clear($file);
            flash('success', 'فایل لاگ پاک شد.');
            redirect_to('panel/logs');

        default:
            throw new InvalidArgumentException('عملیات درخواستی شناخته‌شده نیست.');
    }
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        render_error_page(405);
        exit;
    }

    $route = trim((string)($_GET['route'] ?? ''), '/');
    $installationStatus = Database::installationStatus();
    if ($installationStatus === null) {
        http_response_code(503);
        panel_render('admin/failure', [
            'title' => 'Database unavailable',
            'activePage' => '',
            'admin' => null,
        ]);
        exit;
    }
    if ($installationStatus === false) {
        $error = null;
        if ($method === 'POST') {
            try {
                panel_handle_post(null);
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
                Logger::error('Installer submission failed.', ['error' => $error]);
            }
        }
        $existing = Installer::existingDatabaseConfig();
        panel_render('admin/install', [
            'title' => 'Initial setup',
            'activePage' => '',
            'existing' => $existing,
            'error' => $error,
            'csrf' => Security::csrfToken(),
        ]);
        exit;
    }

    $admin = null;
    if (!empty($_SESSION['admin_id'])) {
        $admin = Database::getAdminById((int)$_SESSION['admin_id']);
        if (!$admin) {
            unset($_SESSION['admin_id']);
            session_regenerate_id(true);
        }
    }

    if ($method === 'POST') {
        try {
            panel_handle_post($admin);
        } catch (Throwable $exception) {
            Logger::error('Admin action failed.', [
                'action' => (string)($_POST['action'] ?? ''),
                'error' => $exception->getMessage(),
            ]);
            flash('error', $exception->getMessage());
            redirect_to($route !== '' ? 'panel/' . $route : 'panel');
        }
    }

    if (!$admin) {
        panel_render('admin/login', [
            'title' => 'Sign in',
            'activePage' => '',
            'csrf' => Security::csrfToken(),
        ]);
        exit;
    }

    if ($route === '' || $route === 'dashboard') {
        $lastRefresh = null;
        foreach (['profile', 'repositories', 'readme'] as $file) {
            $path = APP_ROOT . '/cache/data/' . $file . '.json';
            if (is_file($path)) {
                $lastRefresh = max((int)$lastRefresh, (int)filemtime($path));
            }
        }
        panel_render('admin/dashboard', [
            'title' => 'Dashboard',
            'activePage' => 'dashboard',
            'admin' => $admin,
            'lastRefresh' => $lastRefresh,
            'githubUsername' => Database::getSetting('github_username', 'jalalbagheri95'),
            'debugMode' => Database::getSetting('debug_mode', '0') === '1',
            'cacheTtl' => (int)(Database::getSetting('cache_ttl', (string)Cache::DEFAULT_TTL) ?? Cache::DEFAULT_TTL),
        ]);
        exit;
    }

    if ($route === 'settings') {
        $links = get_social_links();
        $social = [];
        foreach ($links as $link) {
            $social[(string)$link['label']] = (string)$link['url'];
        }
        panel_render('admin/settings', [
            'title' => 'Settings',
            'activePage' => 'settings',
            'admin' => $admin,
            'social' => $social,
            'debugMode' => Database::getSetting('debug_mode', '0') === '1',
        ]);
        exit;
    }

    if ($route === 'security') {
        panel_render('admin/security', [
            'title' => 'Security',
            'activePage' => 'security',
            'admin' => $admin,
        ]);
        exit;
    }

    if ($route === 'github') {
        $storedToken = (string)(Database::getSetting('github_token', '') ?? '');
        if ($storedToken !== '' && !Security::isEncryptedSecret($storedToken)) {
            Database::setSetting('github_token', Security::encryptSecret($storedToken));
            Logger::info('Legacy GitHub token encrypted during admin migration.');
        }
        panel_render('admin/github', [
            'title' => 'GitHub settings',
            'activePage' => 'github',
            'admin' => $admin,
            'githubUsername' => Database::getSetting('github_username', 'jalalbagheri95'),
            'hasToken' => (Database::getSetting('github_token', '') ?? '') !== '',
            'graphqlCacheAt' => is_file(APP_ROOT . '/cache/data/graphql.json') ? filemtime(APP_ROOT . '/cache/data/graphql.json') : null,
        ]);
        exit;
    }

    if ($route === 'update') {
        $release = null;
        $updateError = null;
        try {
            $release = AppUpdater::latestRelease();
        } catch (Throwable $exception) {
            $updateError = $exception->getMessage();
            Logger::warning('Could not check for application updates.', ['error' => $updateError]);
        }
        panel_render('admin/update', [
            'title' => 'Application updates',
            'activePage' => 'update',
            'admin' => $admin,
            'currentVersion' => APP_VERSION,
            'release' => $release,
            'updateError' => $updateError,
        ]);
        exit;
    }

    if ($route === 'logs') {
        $selected = (string)($_GET['file'] ?? 'app.log');
        if (!in_array($selected, ['app.log', 'php-error.log'], true)) {
            $selected = 'app.log';
        }
        if (isset($_GET['download'])) {
            $download = (string)$_GET['download'];
            if (!in_array($download, ['app.log', 'php-error.log'], true)) {
                http_response_code(400);
                exit('Invalid log file.');
            }
            $path = APP_ROOT . '/storage/logs/' . $download;
            header('Content-Type: text/plain; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $download . '"');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
            exit;
        }
        $path = APP_ROOT . '/storage/logs/' . $selected;
        panel_render('admin/logs', [
            'title' => 'Logs',
            'activePage' => 'logs',
            'admin' => $admin,
            'selectedLog' => $selected,
            'logContent' => Logger::tail($selected, 300),
            'logSize' => is_file($path) ? filesize($path) : 0,
            'logModified' => is_file($path) ? filemtime($path) : null,
        ]);
        exit;
    }

    render_error_page(404);
} catch (Throwable $exception) {
    Logger::error('Admin panel failed.', [
        'route' => (string)($_GET['route'] ?? ''),
        'error' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
    ]);
    http_response_code(500);
    panel_render('admin/failure', [
        'title' => 'Panel error',
        'activePage' => '',
        'admin' => $admin ?? null,
    ]);
}
