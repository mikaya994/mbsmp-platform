$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8010'
function Get-Status($method, $url, $session, $body) {
  try {
    if ($body) { $r = Invoke-WebRequest -Uri $url -Method $method -WebSession $session -Body $body -UseBasicParsing -MaximumRedirection 5 -TimeoutSec 60 }
    else { $r = Invoke-WebRequest -Uri $url -Method $method -WebSession $session -UseBasicParsing -MaximumRedirection 5 -TimeoutSec 60 }
    return @{ code = [int]$r.StatusCode; content = $r.Content; url = $r.BaseResponse.ResponseUri.AbsoluteUri }
  } catch {
    $code = 0
    if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode }
    $content = ''
    try { $sr = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream()); $content = $sr.ReadToEnd() } catch {}
    return @{ code = $code; content = $content; url = '' }
  }
}
function Get-Token($content) {
  if ($content -match 'name="_token"\s+value="([^"]+)"') { return $Matches[1] }
  return ''
}
function Login($email, $password) {
  $s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
  $login = Get-Status 'GET' "$base/login" $s
  $token = Get-Token $login.content
  $body = @{ _token = $token; login = $email; password = $password }
  $res = Get-Status 'POST' "$base/login" $s $body
  return @{ session = $s; code = $res.code; url = $res.url; content = $res.content }
}
function Check($label, $res, $expect) {
  $ok = if ($res.code -eq $expect) { 'OK  ' } else { 'FAIL' }
  Write-Output "$ok [$($res.code)] $label"
}

$s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$r = Get-Status 'GET' "$base/" $s; Check 'landing' $r 200
$r = Get-Status 'GET' "$base/applicationconnect-center" $s; Check 'site home' $r 200
$r = Get-Status 'GET' "$base/applicationconnect-center/services" $s; Check 'site services' $r 200
$r = Get-Status 'GET' "$base/applicationconnect-center/categories" $s; Check 'site categories' $r 200
$r = Get-Status 'GET' "$base/applicationconnect-center/contact" $s; Check 'site contact' $r 200
$r = Get-Status 'GET' "$base/applicationconnect-center/track" $s; Check 'site track form' $r 200
$r = Get-Status 'GET' "$base/lakeside-events-catering" $s
Write-Output "INFO expired business home => $($r.code) unavailable-banner: $($r.content -match 'temporarily')"
$r = Get-Status 'GET' "$base/autocare-garage-car-hire" $s; Check 'site B home' $r 200

$homeRes = Get-Status 'GET' "$base/applicationconnect-center" $s
if ($homeRes.content -match '/request/([a-zA-Z0-9-]+)') { $formSlug = $Matches[1]; Write-Output "INFO form slug: $formSlug" } else { $formSlug = $null }
if ($homeRes.content -match '/category/([a-zA-Z0-9-]+)') { $catSlug = $Matches[1]; Write-Output "INFO cat slug: $catSlug" } else { $catSlug = $null }
if ($catSlug) { $r = Get-Status 'GET' "$base/applicationconnect-center/category/$catSlug" $s; Check 'site category page' $r 200 }
if ($homeRes.content -match '/service/([a-zA-Z0-9-]+)') { $svcSlug = $Matches[1]; $r = Get-Status 'GET' "$base/applicationconnect-center/service/$svcSlug" $s; Check 'site service page' $r 200 }

$refRow = & 'C:\xampp\mysql\bin\mysql.exe' -u root mbsmp -N -e "SELECT reference_no, customer_phone FROM form_submissions WHERE business_id=1 ORDER BY id LIMIT 1;" 2>$null
$parts = ($refRow -split "`t")
$ref = $parts[0]; $phone = $parts[1]
Write-Output "INFO seeded ref: $ref / $phone"
$trackPage = Get-Status 'GET' "$base/applicationconnect-center/track" $s
$token = Get-Token $trackPage.content
$r = Get-Status 'POST' "$base/applicationconnect-center/track" $s @{ _token = $token; reference = $ref; phone = $phone }
Check 'track submit to result' $r 200
Write-Output "INFO track result url: $($r.url) has-download: $($r.content -match 'Download')"

$sa = Login 'superadmin@mbsmp.test' 'SuperAdmin@123'
Write-Output "INFO superadmin login => code=$($sa.code) url=$($sa.url)"
foreach ($p in '/super-admin','/super-admin/businesses','/super-admin/businesses/create','/super-admin/businesses/1','/super-admin/businesses/1/edit','/super-admin/subscriptions','/super-admin/reports','/super-admin/settings','/super-admin/tickets','/super-admin/logs','/super-admin/account','/super-admin/notifications') {
  $r = Get-Status 'GET' "$base$p" $sa.session; Check "SA $p" $r 200
}

$ba = Login 'admin@applicationconnect.test' 'Admin@12345'
Write-Output "INFO admin login => code=$($ba.code) url=$($ba.url)"
foreach ($p in '/admin','/admin/submissions','/admin/submissions/1','/admin/jobs','/admin/jobs/1','/admin/categories','/admin/services','/admin/services/create','/admin/forms','/admin/forms/create','/admin/forms/1/builder','/admin/forms/1/preview','/admin/forms/templates','/admin/staff','/admin/staff/create','/admin/roles','/admin/roles/create','/admin/customers','/admin/customers/1','/admin/payments','/admin/payments/create','/admin/payments/1/edit','/admin/expenses','/admin/expenses/create','/admin/finance','/admin/reports','/admin/settings','/admin/branding','/admin/branding/preview','/admin/tickets','/admin/logs','/admin/notifications','/admin/account','/admin/password/change') {
  $r = Get-Status 'GET' "$base$p" $ba.session; Check "BA $p" $r 200
}
foreach ($fmt in 'csv','xlsx','pdf') {
  $r = Get-Status 'GET' "$base/admin/reports/export?format=$fmt" $ba.session
  Write-Output "INFO report export $fmt => code $($r.code) bytes $($r.content.Length)"
}

$st = Login 'staff@applicationconnect.test' 'Staff@12345'
$r = Get-Status 'GET' "$base/admin" $st.session; Check 'Staff dashboard' $r 200
$r = Get-Status 'GET' "$base/admin/jobs" $st.session; Check 'Staff jobs' $r 200
$r = Get-Status 'GET' "$base/admin/settings" $st.session; Check 'Staff blocked settings (expect 403)' $r 403
$r = Get-Status 'GET' "$base/admin/forms" $st.session; Check 'Staff blocked forms (expect 403)' $r 403
$r = Get-Status 'GET' "$base/super-admin" $st.session; Check 'Staff blocked super-admin (expect 403)' $r 403

$bb = Login 'admin@autocare.test' 'Admin@12345'
$r = Get-Status 'GET' "$base/admin/submissions/1" $bb.session; Check 'Tenant B reading A submission (expect 404)' $r 404
$r = Get-Status 'GET' "$base/admin/forms/1/builder" $bb.session; Check 'Tenant B reading A form (expect 404)' $r 404
$r = Get-Status 'GET' "$base/admin/categories" $bb.session
Write-Output "INFO tenant B categories page code=$($r.code) has-CarWash=$($r.content -match 'Car Wash') has-Stationery=$($r.content -match 'Stationery')"

$lc = Login 'admin@lakeside.test' 'Admin@12345'
$r = Get-Status 'GET' "$base/admin" $lc.session
Write-Output "INFO expired business dashboard => code $($r.code) blocked=$($r.content -match 'subscription expired')"

