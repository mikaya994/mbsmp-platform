# Live verification of the public HTTPS demo deployment (Render + Docker + SQLite).
param([string]$Base = 'https://mbsmp-demo.onrender.com')
$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$script:pass = 0; $script:fail = 0

function Check($name, $cond, $extra = '') {
    if ($cond) { $script:pass++; Write-Host "  PASS  $name $extra" -ForegroundColor Green }
    else { $script:fail++; Write-Host "  FAIL  $name $extra" -ForegroundColor Red }
}
function Csrf($html) {
    $m = [regex]::Match($html, 'name="_token"\s+value="([^"]+)"')
    if (-not $m.Success) { $m = [regex]::Match($html, 'name="csrf-token"\s+content="([^"]+)"') }
    return $m.Groups[1].Value
}
function Get-Page($url, $session) {
    return Invoke-WebRequest -Uri $url -WebSession $session -UseBasicParsing -TimeoutSec 90
}
function Post-Page($url, $body, $session, [switch]$NoRedirect) {
    $args = @{ Uri = $url; Method = 'Post'; Body = $body; WebSession = $session; UseBasicParsing = $true; TimeoutSec = 90 }
    if ($NoRedirect) { $args.MaximumRedirection = 0 }
    return Invoke-WebRequest @args
}
function Post-Manual($url, $body, $session) {
    $pairs = @()
    foreach ($k in $body.Keys) { $pairs += ([uri]::EscapeDataString($k) + '=' + [uri]::EscapeDataString([string]$body[$k])) }
    $data = [Text.Encoding]::UTF8.GetBytes(($pairs -join '&'))
    $req = [Net.HttpWebRequest]::Create($url)
    $req.Method = 'POST'; $req.AllowAutoRedirect = $false; $req.CookieContainer = $session.Cookies
    $req.ContentType = 'application/x-www-form-urlencoded'; $req.UserAgent = 'Mozilla/5.0'; $req.Timeout = 180000; $req.ContentLength = $data.Length
    $st = $req.GetRequestStream(); $st.Write($data, 0, $data.Length); $st.Close()
    try { $resp = $req.GetResponse() } catch [Net.WebException] { $resp = $_.Exception.Response }
    $status = [int]$resp.StatusCode
    $loc = [string]$resp.Headers['Location']
    $sr = New-Object IO.StreamReader($resp.GetResponseStream()); $content = $sr.ReadToEnd(); $sr.Close(); $resp.Close()
    return @{ Status = $status; Location = $loc; Content = $content }
}
function Try-Post($url, $body, $session) { return Post-Manual $url $body $session }

Write-Host "== Public demo: $Base" 
$r = Invoke-WebRequest -Uri "$Base/demo" -UseBasicParsing -TimeoutSec 90
Check 'GET /demo returns 200' ($r.StatusCode -eq 200)
Check 'Demo landing shows DEMO MODE banner' ($r.Content -match 'DEMO MODE')
Check 'Demo landing lists all three roles' (($r.Content -match 'demosuper') -and ($r.Content -match 'accadmin') -and ($r.Content -match 'accstaff'))
Check 'Demo landing lists two different businesses' (($r.Content -match 'ApplicationConnect Center') -and ($r.Content -match 'AutoCare'))
Check 'HTTPS certificate valid (via fetch)' ($Base.StartsWith('https://'))

$r = Invoke-WebRequest -Uri "$Base/applicationconnect-center" -UseBasicParsing -TimeoutSec 90
Check 'Public business site A reachable' ($r.StatusCode -eq 200 -and $r.Content -match 'ApplicationConnect')
$r = Invoke-WebRequest -Uri "$Base/autocare-garage-car-hire" -UseBasicParsing -TimeoutSec 90
Check 'Public business site B reachable' ($r.StatusCode -eq 200 -and $r.Content -match 'AutoCare')
Check 'Public layout shows DEMO MODE banner' ($r.Content -match 'DEMO MODE')

# ---------- Business Admin quick login ----------
$s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$login = Get-Page "$Base/login" $s
$token = Csrf $login.Content
$admin = Post-Page "$Base/demo/login/business-admin" @{ _token = $token } $s
Check 'Business admin quick login lands on dashboard' ($admin.Content -match 'ApplicationConnect Center' -and $admin.Content -match 'DEMO MODE')

foreach ($path in @('/admin','/admin/submissions','/admin/jobs','/admin/customers','/admin/payments','/admin/finance/income','/admin/finance/cashbook','/admin/finance/reports','/admin/categories','/admin/services','/admin/forms','/admin/staff','/admin/roles','/admin/account','/admin/notifications','/admin/settings')) {
    try {
        $p = Get-Page "$Base$path" $s
        Check "Business admin page $path" ($p.StatusCode -eq 200)
        if ($path -eq '/admin/submissions') {
            Check 'Tenant isolation: business A does not see business B requests (Salma Ally)' ($p.Content -notmatch 'Salma Ally')
            Check 'Tenant isolation: business A sees its own sample requests' ($p.Content -match 'ACC-')
        }
    } catch { Check "Business admin page $path" $false $_.Exception.Message }
}

# Demo guard: deletes and critical settings are blocked
$cats = Get-Page "$Base/admin/categories" $s
$catId = [regex]::Match($cats.Content, '/admin/categories/(\d+)').Groups[1].Value
$token = Csrf $cats.Content
$del = Try-Post "$Base/admin/categories/$catId" @{ _token = $token; _method = 'DELETE' } $s
Check 'Demo guard blocks category DELETE (403)' ($del.Status -eq 403) "status=$($del.Status)"
$settingsPage = Get-Page "$Base/admin/settings" $s
$token = Csrf $settingsPage.Content
$put = Try-Post "$Base/admin/settings" @{ _token = $token; _method = 'PUT'; currency = 'USD' } $s
Check 'Demo guard blocks business settings change (403)' ($put.Status -eq 403) "status=$($put.Status)"

# ---------- OTP recovery via public demo inbox ----------
$g = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$fp = Get-Page "$Base/forgot-password" $g
$token = Csrf $fp.Content
$otpEmail = 'senior@applicationconnect.test'
$sent = Post-Page "$Base/forgot-password" @{ _token = $token; email = $otpEmail } $g
Check 'Forgot password shows OTP verify step' ($sent.Content -match 'Enter verification code')
$inbox = Get-Page "$Base/demo/inbox" $g
$m = [regex]::Match($inbox.Content, 'verification code is:\s*(\d{6})')
Check 'OTP email visible in Demo Inbox' ($m.Success)
$otp = $m.Groups[1].Value
$verifyPage = Get-Page "$Base/forgot-password/verify?email=$([uri]::EscapeDataString($otpEmail))" $g
$token = Csrf $verifyPage.Content
$vr = Post-Manual "$Base/forgot-password/verify" @{ _token = $token; email = $otpEmail; otp = $otp } $g
Check 'Correct OTP redirects to reset password form' ($vr.Status -in 301,302 -and $vr.Location -match '/reset-password/') "status=$($vr.Status)"
$resetUrl = $vr.Location; if ($resetUrl -notmatch '^http') { $resetUrl = $Base + $resetUrl }
$resetPage = Get-Page $resetUrl $g
$resetToken = [regex]::Match($resetPage.Content, 'name="token"\s+value="([^"]+)"').Groups[1].Value
Check 'Reset form carries a one-time token' ([bool]$resetToken)
$token = Csrf $resetPage.Content
$done = Post-Page "$Base/reset-password" @{ _token = $token; token = $resetToken; email = $otpEmail; password = 'SeniorNew@2026'; password_confirmation = 'SeniorNew@2026' } $g
Check 'Password reset completes and sends user to login' ($done.Content -match 'You can now sign in with your new password')
$s2 = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$lp = Get-Page "$Base/login" $s2
$token = Csrf $lp.Content
$staffLogin = Post-Page "$Base/login" @{ _token = $token; login = 'accsenior'; password = 'SeniorNew@2026' } $s2
Check 'Demo user can sign in with the newly reset password' ($staffLogin.Content -match 'DEMO MODE' -and $staffLogin.Content -match 'ApplicationConnect Center')

# ---------- Demo Super Admin, user management, demo reset ----------
$sa = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$lp = Get-Page "$Base/login" $sa
$token = Csrf $lp.Content
$saHome = Post-Page "$Base/demo/login/super-admin" @{ _token = $token } $sa
Check 'Super Admin quick login works' ($saHome.Content -match 'Super Admin Console' -and $saHome.Content -match 'DEMO MODE')
foreach ($path in @('/super-admin','/super-admin/businesses','/super-admin/users','/super-admin/demo','/super-admin/reports','/super-admin/subscriptions','/super-admin/settings')) {
    try { $p = Get-Page "$Base$path" $sa; Check "Super admin page $path" ($p.StatusCode -eq 200) } catch { Check "Super admin page $path" $false $_.Exception.Message }
}
$users = Get-Page "$Base/super-admin/users" $sa
Check 'Users & Accounts lists usernames and roles' (($users.Content -match 'accadmin') -and ($users.Content -match 'Hashed'))
Check 'Plaintext passwords never rendered' (-not ($users.Content -match 'Admin@12345') -and -not ($users.Content -match 'StaffNew@2026'))
$settings = Get-Page "$Base/super-admin/settings" $sa
$token = Csrf $settings.Content
$sp = Try-Post "$Base/super-admin/settings" @{ _token = $token; _method = 'PUT'; platform_name = 'HACKED'; default_currency = 'USD' } $sa
Check 'Demo super admin cannot change platform settings (403)' ($sp.Status -eq 403) "status=$($sp.Status)"

$demoPage = Get-Page "$Base/super-admin/demo" $sa
$token = Csrf $demoPage.Content
$rr = Post-Manual "$Base/super-admin/demo/reset" @{ _token = $token; confirm = 'RESET' } $sa
Check 'Reset Demo Data POST redirects back to Demo Environment' ($rr.Status -in 301,302 -and $rr.Location -match '/super-admin/demo') "status=$($rr.Status)"
$resetUrl = $rr.Location; if ($resetUrl -notmatch '^http') { $resetUrl = $Base + $resetUrl }
$reset = Get-Page $resetUrl $sa
Check 'Reset Demo Data succeeds' ($reset.Content -match 'Demo data restored')
Check 'Demo page lists sample businesses after reset' (($reset.Content -match 'ApplicationConnect Center') -and ($reset.Content -match 'AutoCare'))

# default credentials restored after reset
$s3 = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$lp = Get-Page "$Base/login" $s3
$token = Csrf $lp.Content
$staffAgain = Post-Page "$Base/login" @{ _token = $token; login = 'accstaff'; password = 'Staff@12345' } $s3
Check 'Reset Demo Data restored the default demo credentials' ($staffAgain.Content -match 'ApplicationConnect Center' -and $staffAgain.Content -match 'DEMO MODE')

# ---------- Mobile API ----------
$meta = Invoke-RestMethod -Uri "$Base/api/v1/meta" -TimeoutSec 90
Check 'API meta reports demo_mode = true' ($meta.data.demo_mode -eq $true)
$apiLogin = Invoke-RestMethod -Uri "$Base/api/v1/auth/login" -Method Post -ContentType 'application/json' -Body (@{ login = 'accadmin'; password = 'Admin@12345'; device_name = 'smoke-test' } | ConvertTo-Json) -TimeoutSec 90
Check 'API login returns token for demo business admin' ([bool]$apiLogin.token)
$headers = @{ Authorization = "Bearer $($apiLogin.token)" }
$apiDash = Invoke-RestMethod -Uri "$Base/api/v1/dashboard" -Headers $headers -TimeoutSec 90
Check 'API dashboard reachable with demo data' ($null -ne $apiDash.data)
$forgotApi = Invoke-RestMethod -Uri "$Base/api/v1/auth/forgot-password" -Method Post -ContentType 'application/json' -Body (@{ email = 'staff@autocare.test' } | ConvertTo-Json) -TimeoutSec 90
Check 'API forgot-password responds generically' ($forgotApi.message -match 'If an account exists')
Invoke-RestMethod -Uri "$Base/api/v1/auth/logout" -Method Post -Headers $headers -ContentType 'application/json' -Body '{}' -TimeoutSec 90 | Out-Null

Write-Host ""
Write-Host "RESULT: $($script:pass) passed, $($script:fail) failed" -ForegroundColor $(if ($script:fail -eq 0) { 'Green' } else { 'Red' })
if ($script:fail -gt 0) { exit 1 }
