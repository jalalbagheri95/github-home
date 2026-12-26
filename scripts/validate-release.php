<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/updater.php';

$archivePath = $argv[1] ?? '';
if ($archivePath === '' || !is_file($archivePath) || !class_exists(ZipArchive::class)) {
    fwrite(STDERR, "Usage: php scripts/validate-release.php path/to/release.zip (PHP ZipArchive required)\n");
    exit(2);
}

$zip = new ZipArchive();
if ($zip->open($archivePath) !== true) {
    fwrite(STDERR, "Release archive is not a valid ZIP file.\n");
    exit(1);
}
$required = ['index.php', 'panel.php', 'config/bootstrap.php', 'assets/css/main.css'];
$seen = [];
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    if (!is_string($name) || $name === '' || str_ends_with($name, '/')) continue;
    if (!AppUpdater::isAllowedPath($name)) {
        $zip->close();
        fwrite(STDERR, "Release contains a file outside the update allowlist: {$name}\n");
        exit(1);
    }
    if (isset($seen[$name])) {
        $zip->close();
        fwrite(STDERR, "Release contains a duplicate path: {$name}\n");
        exit(1);
    }
    $seen[$name] = true;
}
$zip->close();
foreach ($required as $path) {
    if (!isset($seen[$path])) {
        fwrite(STDERR, "Release is missing required application file: {$path}\n");
        exit(1);
    }
}
foreach (['config/database.local.php', '.env'] as $protected) {
    if (isset($seen[$protected])) {
        fwrite(STDERR, "Release must never contain installation secret: {$protected}\n");
        exit(1);
    }
}
printf("Release archive validation passed (%d files).\n", count($seen));
