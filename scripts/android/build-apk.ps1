<#
.SYNOPSIS
  Syncs the web UI into the Android project and builds the MBSMP APK.

.DESCRIPTION
  1. Ensures the build toolchain is present (runs setup-toolchain.ps1 if not).
  2. Copies android-app/www into android-app/android/app/src/main/assets/www.
  3. Runs Gradle (wrapper) assembleDebug (default) or assembleRelease (-Release).
  4. Copies the APK to android-app/dist and prints its SHA-256.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1
  powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1 -Release
#>
param(
    [switch]$Release,
    [string]$ToolsDir = "$env:LOCALAPPDATA\MBSMP-AndroidTools",
    [string]$ApiBase = ''
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$appDir = Join-Path $root 'android-app'
$androidDir = Join-Path $appDir 'android'
$envFile = Join-Path $ToolsDir 'env.ps1'

if (-not (Test-Path $envFile)) {
    Write-Host 'Toolchain not found, setting it up (JDK 17 + Android SDK + Gradle)…'
    & (Join-Path $PSScriptRoot 'setup-toolchain.ps1') -ToolsDir $ToolsDir
}
. $envFile

# Optional: point the bundled web UI at a different API base URL (rebuild-time config).
if ($ApiBase) {
    $cfg = Join-Path $appDir 'www\js\config.js'
    $text = Get-Content -Raw $cfg
    $text = [regex]::Replace($text, "apiBase:\s*'[^']*'", "apiBase: '$ApiBase'")
    Set-Content -Path $cfg -Value $text -NoNewline -Encoding UTF8
    Write-Host "API base set to $ApiBase"
}

# Sync web assets into the APK.
$assets = Join-Path $androidDir 'app\src\main\assets\www'
if (Test-Path $assets) { Remove-Item -Recurse -Force $assets }
New-Item -ItemType Directory -Force -Path (Split-Path $assets -Parent) | Out-Null
Copy-Item -Recurse $appDir\www $assets
Write-Host 'Web assets synced to android/app/src/main/assets/www'

Push-Location $androidDir
try {
    $gradlew = Join-Path $androidDir 'gradlew.bat'
    if (Test-Path $gradlew) { $gradleCmd = $gradlew } else { $gradleCmd = Join-Path $env:GRADLE_HOME 'bin\gradle.bat' }

    if ($Release) {
        & $gradleCmd --no-daemon assembleRelease
        if ($LASTEXITCODE -ne 0) { throw 'Gradle assembleRelease failed' }
        $apk = Join-Path $androidDir 'app\build\outputs\apk\release\app-release-unsigned.apk'
        $outName = 'mbsmp-mobile-release-unsigned.apk'
    } else {
        & $gradleCmd --no-daemon assembleDebug
        if ($LASTEXITCODE -ne 0) { throw 'Gradle assembleDebug failed' }
        $apk = Join-Path $androidDir 'app\build\outputs\apk\debug\app-debug.apk'
        $outName = 'mbsmp-mobile-debug.apk'
    }
} finally {
    Pop-Location
}

$dist = Join-Path $appDir 'dist'
New-Item -ItemType Directory -Force -Path $dist | Out-Null
$target = Join-Path $dist $outName
Copy-Item -Force $apk $target
$hash = (Get-FileHash -Algorithm SHA256 $target).Hash
$size = [Math]::Round((Get-Item $target).Length / 1MB, 2)
Write-Host ''
Write-Host "APK:    $target"
Write-Host "Size:   $size MB"
Write-Host "SHA256: $hash"
