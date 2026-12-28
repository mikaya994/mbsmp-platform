#requires -Version 5.1
<#
  Downloads the Android build toolchain (JDK 17, Android command-line tools,
  SDK platform + build-tools, Gradle) into a local folder outside the project.
  Idempotent: skips anything already present. Used by build-apk.ps1.
#>
param([string]$ToolsDir = "$env:LOCALAPPDATA\MBSMP-AndroidTools")

$ErrorActionPreference = 'Stop'
function Log($m) { Write-Host ("[{0}] {1}" -f (Get-Date -Format 'HH:mm:ss'), $m) }
function Fetch([string]$Url, [string]$Dest) {
    if (Test-Path $Dest) { Log "already downloaded: $(Split-Path $Dest -Leaf)"; return }
    Log "downloading $(Split-Path $Dest -Leaf) ..."
    & curl.exe -L --fail --retry 3 --silent --show-error -o $Dest $Url
    if ($LASTEXITCODE -ne 0) { throw "download failed: $Url" }
}

New-Item -ItemType Directory -Force -Path $ToolsDir | Out-Null

# 1. JDK 17 (Temurin, x64)
$jdkDir = Join-Path $ToolsDir 'jdk-17'
if (-not (Test-Path $jdkDir)) {
    $meta = Invoke-RestMethod -Uri 'https://api.adoptium.net/v3/assets/latest/17/hotspot?architecture=x64&image_type=jdk&os=windows&vendor=eclipse' -TimeoutSec 60
    $link = $meta[0].binary.package.link
    $zip = Join-Path $ToolsDir 'jdk17.zip'
    Fetch $link $zip
    $tmp = Join-Path $ToolsDir 'jdk-extract'
    if (Test-Path $tmp) { Remove-Item -Recurse -Force $tmp }
    Expand-Archive -Path $zip -DestinationPath $tmp -Force
    $inner = Get-ChildItem $tmp -Directory | Select-Object -First 1
    Move-Item $inner.FullName $jdkDir
    Remove-Item -Recurse -Force $tmp
}
$env:JAVA_HOME = $jdkDir
$env:Path = "$jdkDir\bin;$env:Path"

# 2. Android command-line tools
$sdkDir = Join-Path $ToolsDir 'sdk'
$cmdTools = Join-Path $sdkDir 'cmdline-tools\latest'
if (-not (Test-Path (Join-Path $cmdTools 'bin\sdkmanager.bat'))) {
    $zip = Join-Path $ToolsDir 'cmdline-tools.zip'
    Fetch 'https://dl.google.com/android/repository/commandlinetools-win-11076708_latest.zip' $zip
    $tmp = Join-Path $ToolsDir 'cmd-extract'
    if (Test-Path $tmp) { Remove-Item -Recurse -Force $tmp }
    Expand-Archive -Path $zip -DestinationPath $tmp -Force
    New-Item -ItemType Directory -Force -Path (Split-Path $cmdTools -Parent) | Out-Null
    Move-Item (Join-Path $tmp 'cmdline-tools') $cmdTools
    Remove-Item -Recurse -Force $tmp
}
$env:ANDROID_HOME = $sdkDir
$env:ANDROID_SDK_ROOT = $sdkDir
$sdkmanager = Join-Path $cmdTools 'bin\sdkmanager.bat'

# 3. SDK packages (accept licences non-interactively)
if (-not (Test-Path (Join-Path $sdkDir 'platforms\android-34\android.jar'))) {
    Log 'installing Android SDK packages ...'
    ('y' * 30) -split '' | Where-Object { $_ } | & $sdkmanager --sdk_root=$sdkDir --licenses | Out-Null
    & $sdkmanager --sdk_root=$sdkDir 'platform-tools' 'platforms;android-34' 'build-tools;34.0.0'
    if ($LASTEXITCODE -ne 0) { throw 'sdkmanager failed' }
}

# 4. Gradle 8.7 (used to generate the wrapper and to build)
$gradleDir = Join-Path $ToolsDir 'gradle-8.7'
if (-not (Test-Path (Join-Path $gradleDir 'bin\gradle.bat'))) {
    $zip = Join-Path $ToolsDir 'gradle-8.7-bin.zip'
    Fetch 'https://services.gradle.org/distributions/gradle-8.7-bin.zip' $zip
    $tmp = Join-Path $ToolsDir 'gradle-extract'
    if (Test-Path $tmp) { Remove-Item -Recurse -Force $tmp }
    Expand-Archive -Path $zip -DestinationPath $tmp -Force
    Move-Item (Join-Path $tmp 'gradle-8.7') $gradleDir
    Remove-Item -Recurse -Force $tmp
}

`$envLines = @(
    "`$env:JAVA_HOME = '$jdkDir'",
    "`$env:ANDROID_HOME = '$sdkDir'",
    "`$env:ANDROID_SDK_ROOT = '$sdkDir'",
    "`$env:GRADLE_HOME = '$gradleDir'",
    '`$env:Path = "`$env:JAVA_HOME\bin;`$env:ANDROID_HOME\platform-tools;`$env:GRADLE_HOME\bin;" + `$env:Path'
)
`$envLines | Set-Content -Path (Join-Path `$ToolsDir 'env.ps1') -Encoding ASCII


Log "toolchain ready in $ToolsDir"
& "$jdkDir\bin\java.exe" -version 2>&1 | ForEach-Object { Log $_ }
