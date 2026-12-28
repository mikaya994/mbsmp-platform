<?php
/**
 * Creates a portable zip (forward-slash entry names, hidden files included)
 * from a folder. Used by scripts/package-deploy.ps1 so the archive extracts
 * correctly on Linux shared hosting (InfinityFree's file manager / unzip).
 *
 * Usage: php zip-folder.php <source-dir> <output.zip>
 */
if ($argc < 3) {
    fwrite(STDERR, "Usage: php zip-folder.php <source-dir> <output.zip>\n");
    exit(2);
}
$source = rtrim(str_replace('\\', '/', $argv[1]), '/');
$target = $argv[2];
if (! is_dir($source)) {
    fwrite(STDERR, "Source folder not found: $source\n");
    exit(1);
}
if (! class_exists('ZipArchive')) {
    fwrite(STDERR, "PHP zip extension is not enabled\n");
    exit(1);
}
@unlink($target);
$zip = new ZipArchive();
if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Cannot create $target\n");
    exit(1);
}
$count = 0;
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
);
foreach ($iterator as $file) {
    if (! $file->isFile()) {
        continue;
    }
    $path = str_replace('\\', '/', $file->getPathname());
    $relative = ltrim(substr($path, strlen($source)), '/');
    $zip->addFile($file->getPathname(), $relative);
    $zip->setCompressionName($relative, ZipArchive::CM_DEFLATE, 6);
    $count++;
}
// Keep empty-but-required folders present.
foreach (['storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $dir) {
    $zip->addEmptyDir($dir);
}
$zip->close();
printf("Packed %d files into %s (%d KB)\n", $count, $target, (int) round(filesize($target) / 1024));
