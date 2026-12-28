<#
.SYNOPSIS
  Builds a production deploy package for shared hosting (InfinityFree, cPanel, etc.).

.DESCRIPTION
  Creates dist/mbsmp-deploy-<timestamp>.zip containing:
    - the Laravel app (app, bootstrap, config, database, lang, public, resources, routes, vendor)
    - vendor/ installed with --no-dev (PHPUnit and other dev packages removed)
    - a root .htaccess that rewrites every request into public/ (InfinityFree-safe)
    - .env.production.example
    - database/mbsmp-install.sql  (schema + demo data, import through phpMyAdmin)
    - DEPLOY-README.txt with the exact upload steps

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File scripts\package-deploy.ps1
  powershell -ExecutionPolicy Bypass -File scripts\package-deploy.ps1 -IncludeStorage
#>
param(
    [switch]$IncludeStorage,
    [string]$OutDir = '',
    [string]$Php = 'C:\xampp\php\php.exe',
    [string]$MysqlDump = 'C:\xampp\mysql\bin\mysqldump.exe'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
if (-not $OutDir) { $OutDir = Join-Path $root 'dist' }
$stamp = Get-Date -Format 'yyyyMMdd-HHmm'
$build = Join-Path $root ('storage\deploy-build-' + $stamp)

Write-Host "Building deploy package in $build ..."
New-Item -ItemType Directory -Force -Path $build | Out-Null

# 1. Application folders (no tests, no docs sources, no node_modules, no .env)
foreach ($dir in @('app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes')) {
    Copy-Item -Recurse (Join-Path $root $dir) (Join-Path $build $dir)
}
Copy-Item (Join-Path $root 'artisan') (Join-Path $build 'artisan')
Copy-Item (Join-Path $root 'composer.json') (Join-Path $build 'composer.json')
Copy-Item (Join-Path $root 'composer.lock') (Join-Path $build 'composer.lock')
Copy-Item (Join-Path $root '.env.production.example') (Join-Path $build '.env.production.example')
Copy-Item (Join-Path $root 'deploy\htdocs.htaccess') (Join-Path $build '.htaccess')

# 2. Clean cache folders (stale dev caches break production boot)
foreach ($cacheDir in @('bootstrap\cache', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs')) {
    $target = Join-Path $build $cacheDir
    if (Test-Path $target) {
        Get-ChildItem $target -File -Exclude '.gitignore' -ErrorAction SilentlyContinue | Remove-Item -Force -ErrorAction SilentlyContinue
    }
}
foreach ($keep in @('storage\app\private', 'storage\app\public', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'bootstrap\cache')) {
    New-Item -ItemType Directory -Force -Path (Join-Path $build $keep) | Out-Null
}
if (-not $IncludeStorage) {
    # empty customer uploads for a fresh production install
    foreach ($drop in @('storage\app\private', 'storage\app\public')) {
        $d = Join-Path $build $drop
        if (Test-Path $d) { Get-ChildItem $d -Force | Remove-Item -Recurse -Force }
    }
}

# 3. Production vendor (prune dev packages in the build copy; the local vendor is untouched)
Write-Host 'Installing production dependencies (--no-dev) in the build folder ...'
& $Php (Join-Path $root 'composer.phar') install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --working-dir=$build
if ($LASTEXITCODE -ne 0) { throw 'composer install --no-dev failed' }
# Keep the generated classmap under InfinityFree's 1 MB PHP file limit.
& $Php (Join-Path $root 'composer.phar') config optimize-autoloader false --working-dir=$build | Out-Null
& $Php (Join-Path $root 'composer.phar') dump-autoload --no-dev --no-scripts --working-dir=$build
if ($LASTEXITCODE -ne 0) { throw 'composer dump-autoload failed' }
$classmap = Join-Path $build 'vendor\composer\autoload_classmap.php'
if (Test-Path $classmap) {
    $kb = [Math]::Round((Get-Item $classmap).Length / 1KB, 1)
    Write-Host "autoload_classmap.php: $kb KB (InfinityFree rejects PHP files over 1 MB)"
}

# 4. Database dump (schema + seeded demo data) for phpMyAdmin import
if (Test-Path $MysqlDump) {
    $sql = Join-Path $build 'database\mbsmp-install.sql'
    Write-Host 'Dumping database ...'
    & $MysqlDump -u root --no-tablespaces --default-character-set=utf8mb4 --add-drop-table --skip-comments mbsmp 2>$null | Set-Content -Path $sql -Encoding UTF8
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path $sql) -or (Get-Item $sql).Length -lt 1000) {
        Write-Warning 'mysqldump failed - import the schema with: php artisan schema:dump; or export from phpMyAdmin.'
    } else {
        Write-Host ("SQL dump: {0} KB" -f [Math]::Round((Get-Item $sql).Length / 1KB, 1))
    }
} else {
    Write-Warning "mysqldump not found at $MysqlDump - export the database from phpMyAdmin instead."
}

# 5. Deploy readme
$readme = @'
MBSMP - shared hosting deploy package
=====================================

1. Create the hosting account and a MySQL database (note host, DB name, user, password).
2. Upload EVERYTHING in this zip into the web root (htdocs/ on InfinityFree) - keep the
   .htaccess file in the root. The root .htaccess rewrites all requests into public/.
3. Copy .env.production.example to .env and fill in:
     APP_KEY=base64:<run  php artisan key:generate --show  locally and paste the value>
     APP_URL=https://your-domain
     DB_HOST / DB_DATABASE / DB_USERNAME / DB_PASSWORD  (from the hosting panel)
     MAIL_* (SMTP account) and CRON_TOKEN (long random string)
4. Import database/mbsmp-install.sql through phpMyAdmin (Import tab).
5. Enable Free SSL on the domain (InfinityFree -> SSL Certificates -> Cloudflare/Let's Encrypt),
   then set SESSION_SECURE_COOKIE=true and APP_URL to https://...
6. Web cron (no CLI cron on free hosting): create a free job at https://cron-job.org that calls
     https://your-domain/cron/run?token=<CRON_TOKEN>
   every 15 minutes.
7. Visit https://your-domain and sign in. Change the seeded demo passwords immediately
   (Super Admin: superadmin@mbsmp.test / SuperAdmin@123).
8. Android: rebuild the APK pointing at https://your-domain/api/v1:
     powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1 -ApiBase "https://your-domain/api/v1"

Troubleshooting:
 - 500 after upload: delete the contents of bootstrap/cache (keep the folder) and retry.
 - "Class not found" for a vendor class: a file over 1 MB was rejected by the host; check
   vendor/composer/autoload_classmap.php size and re-run the package script.
 - Session/CSRF errors: storage/ must be writable (755/775 on cPanel).
'@
Set-Content -Path (Join-Path $build 'DEPLOY-README.txt') -Value $readme -Encoding UTF8

# 6. Zip
New-Item -ItemType Directory -Force -Path $OutDir | Out-Null
$zip = Join-Path $OutDir ("mbsmp-deploy-$stamp.zip")
if (Test-Path $zip) { Remove-Item -Force $zip }
# Portable zip with forward-slash paths (Linux hosts + InfinityFree file manager).
& $Php (Join-Path $PSScriptRoot 'zip-folder.php') $build $zip
if ($LASTEXITCODE -ne 0) {
    Write-Warning 'PHP zip failed; falling back to Compress-Archive (entry names use backslashes on Windows).'
    Compress-Archive -Path (Join-Path $build '*') -DestinationPath $zip -CompressionLevel Optimal
}

$size = [Math]::Round((Get-Item $zip).Length / 1MB, 1)
$count = (Get-ChildItem $build -Recurse -File).Count
Write-Host ''
Write-Host "Package: $zip"
Write-Host "Size:    $size MB ($count files)"
Write-Host "SHA256:  $((Get-FileHash -Algorithm SHA256 $zip).Hash)"
Write-Host "Build folder kept at $build (safe to delete)."

exit 0
