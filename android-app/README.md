# MBSMP Mobile (Android)

Installable Android app for the MBSMP platform. It is a thin, offline-capable
WebView shell around a bundled vanilla-JS SPA that talks only to the Laravel
API (`/api/v1`, Sanctum bearer tokens). There is no second database and no
business logic on the phone — every permission, tenant boundary and total is
enforced by the Laravel backend.

| | |
|---|---|
| Package | `com.mbsmp.mobile` |
| Min Android | 7.0 (API 24) · target API 34 |
| Version | 1.0.0 |
| Debug APK | `android-app/dist/mbsmp-mobile-debug.apk` (~0.6 MB) |
| Stack | Java 17 Activity + WebView + JS bridge, Gradle 8.7 + AGP 8.5.2, no third-party runtime dependencies |

## What the app does

- **Login** (email or username + password) for Super Admin, Business Admin and Staff. Token stored on the device; sign out revokes it server-side.
- **Role-based home**: cash position + finance tiles + request counters for business users; assigned-job counters for staff; platform totals for Super Admin.
- **Requests**: search, status filter chips, load more, detail view with customer info, submitted answers, attached files, job details, payment status, history timeline and internal notes.
- **Actions** (permission-gated): change status, assign/reassign staff, add internal note, upload completed files (system file picker), download attachments (authenticated `DownloadManager` download).
- **Finance** (permission-gated): today/week/month summary, daily cashbook (opening → closing), outstanding, income & expense ledgers, bottom-sheet forms to record income or expense (dynamic services/categories of the business).
- **Customers** (permission-gated): search and view a customer's requests.
- **Notifications**: inbox, mark read / mark all read, unread badge. While the app is open it polls `/notifications/unread` every 45 s and posts an Android status-bar notification for new alerts.
- **Super Admin**: platform dashboard, business list/search/filter, business detail with quick Activate / Suspend / Extend +30 / +90 days.
- **English / Kiswahili**: full in-app dictionary; switch in More → Language (saved on the user and applied to API validation messages via `X-Locale`).
- **API base URL**: editable on the login screen (Server settings) and in More → Server, persisted locally.

## Project layout

```
android-app/
  www/                       the bundled SPA (copied into the APK assets by the build script)
    index.html, css/app.css
    js/config.js             build-time API base URL + poll interval
    js/i18n.js               EN/SW dictionary
    js/api.js                fetch wrapper (token, X-Locale, JSON errors)
    js/app.js                views, sheets, polling, Android back-button hook
  android/                   Gradle project (Android Studio: open this folder)
    app/src/main/AndroidManifest.xml
    app/src/main/java/com/mbsmp/mobile/MainActivity.java   WebView + native bridge
    app/src/main/res/        icons (adaptive + legacy), splash, theme, notification icon
    gradlew / gradlew.bat    Gradle wrapper (8.7)
  assets-src/icon-1024.jpg   source artwork for the generated icon set
  dist/                      built APKs
```

## Build

Prerequisites are downloaded automatically into `%LOCALAPPDATA%\MBSMP-AndroidTools`
by `scripts/android/setup-toolchain.ps1` (Temurin JDK 17, Android command-line
tools, platform-tools, `platforms;android-34`, `build-tools;34.0.0`, Gradle 8.7).

```powershell
cd "F:\stationary system"
powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1
# → android-app/dist/mbsmp-mobile-debug.apk  (debug-signed, installable on any phone)

# point the app at another API at build time (e.g. production HTTPS):
powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1 -ApiBase "https://your-domain.example/api/v1"
```

The script syncs `android-app/www` into `android/app/src/main/assets/www`, runs
`gradlew assembleDebug`, copies the APK to `android-app/dist` and prints its SHA-256.
The same project opens in Android Studio (`android-app/android`).

### Signed release APK

1. Create a keystore once (keep the file and passwords safe):
   ```powershell
   & "$env:LOCALAPPDATA\MBSMP-AndroidTools\jdk-17\bin\keytool.exe" -genkeypair -v -keystore mbsmp-release.jks -keyalg RSA -keysize 2048 -validity 10000 -alias mbsmp
   ```
2. Add signing to `android/app/build.gradle` (or pass on the command line):
   ```gradle
   android {
       signingConfigs {
           release {
               storeFile file(System.getenv("MBSMP_KEYSTORE") ?: "mbsmp-release.jks")
               storePassword System.getenv("MBSMP_STORE_PASSWORD")
               keyAlias System.getenv("MBSMP_KEY_ALIAS") ?: "mbsmp"
               keyPassword System.getenv("MBSMP_KEY_PASSWORD")
           }
       }
       buildTypes { release { signingConfig signingConfigs.release; minifyEnabled false } }
   }
   ```
3. Build and sign:
   ```powershell
   $env:MBSMP_KEYSTORE = "C:\keys\mbsmp-release.jks"; $env:MBSMP_STORE_PASSWORD = "…"; $env:MBSMP_KEY_ALIAS = "mbsmp"; $env:MBSMP_KEY_PASSWORD = "…"
   powershell -ExecutionPolicy Bypass -File scripts\android\build-apk.ps1 -Release -ApiBase "https://your-domain.example/api/v1"
   # unsigned output: android/app/build/outputs/apk/release/app-release-unsigned.apk
   $bt = "$env:LOCALAPPDATA\MBSMP-AndroidTools\sdk\build-tools\34.0.0"
   & "$env:LOCALAPPDATA\MBSMP-AndroidTools\jdk-17\bin\java.exe" -jar "$bt\lib\apksigner.jar" sign --ks $env:MBSMP_KEYSTORE --ks-key-alias mbsmp --out android-app/dist/mbsmp-mobile-release.apk android/app/build/outputs/apk/release/app-release-unsigned.apk
   & "$env:LOCALAPPDATA\MBSMP-AndroidTools\jdk-17\bin\java.exe" -jar "$bt\lib\apksigner.jar" verify --print-certs android-app/dist/mbsmp-mobile-release.apk
   ```
   (With the `signingConfigs.release` block in place, `assembleRelease` already emits a signed `app-release.apk`.)

### Install on a phone

1. Enable **Install unknown apps** for the browser/file manager (Settings → Apps → Special access).
2. Copy `mbsmp-mobile-debug.apk` to the phone (USB, Bluetooth, or serve it from the PC: `http://<PC-IP>:8010/android-app/dist/...`).
3. Tap the APK → Install → Open.
4. The PC must be reachable on the same Wi-Fi for local testing. The default API base is
   `http://192.168.1.123:8010/api/v1` — if your PC's LAN IP differs, either change it in-app
   (login screen → Server settings) or rebuild with
   `-ApiBase "http://<PC-IP>:8010/api/v1"`.
5. Windows Firewall may need to allow inbound port 8010 for PHP on private networks
   (allow it once when prompted, or `New-NetFirewallRule -DisplayName "MBSMP dev server" -Direction Inbound -LocalPort 8010 -Protocol TCP -Action Allow -Profile Private`).

For production, rebuild with the hosted HTTPS API URL (`-ApiBase "https://your-domain/api/v1"`);
`usesCleartextTraffic` is enabled only so local LAN testing over HTTP works.

## API used by the app

See `docs/API.md` in the project root. Tokens are Laravel Sanctum personal access tokens
(`Authorization: Bearer <token>`); the client never sends a `business_id` — the server derives
the tenant from the token's user.

## Verification done in this environment

- `gradlew assembleDebug` builds `android-app/dist/mbsmp-mobile-debug.apk`;
  `aapt2 dump badging` confirms package `com.mbsmp.mobile`, launchable `MainActivity`, the
  bundled `assets/www/*` files, icons and splash; `apksigner verify` confirms a valid v2 signature.
- The exact bundled web UI (`android-app/www`) was driven end-to-end in headless Chromium
  against the live API: business-admin login → home → requests → detail → status change →
  internal note → finance summary → record income → notifications → language switch (SW) →
  logout, plus staff (limited tabs) and super-admin (business list/detail) sessions — 0 JS errors.
- Not done here: installing on a physical phone or an Android emulator (none is attached to this
  machine). The APK is debug-signed, zipaligned by Gradle and ready to install.
