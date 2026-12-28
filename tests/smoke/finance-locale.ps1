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
  $res = Get-Status 'POST' "$base/login" $s @{ _token = $token; login = $email; password = $password }
  return @{ session = $s; code = $res.code; url = $res.url; content = $res.content }
}
function Check($label, $res, $expect) {
  $ok = if ($res.code -eq $expect) { 'OK  ' } else { 'FAIL' }
  Write-Output "$ok [$($res.code)] $label"
}

$ba = Login 'admin@applicationconnect.test' 'Admin@12345'
foreach ($p in '/admin/finance/income','/admin/finance/income/create','/admin/finance/purchases','/admin/finance/purchases/create','/admin/finance/cashbook','/admin/finance/reports','/admin/finance/reports?period=weekly','/admin/finance/reports?period=annual') {
  $r = Get-Status 'GET' "$base$p" $ba.session; Check "BA $p" $r 200
}

# Record an income transaction through the real form.
$svcRow = & 'C:\xampp\mysql\bin\mysql.exe' -u root mbsmp -N -e "SELECT id FROM services WHERE business_id=1 AND deleted_at IS NULL ORDER BY id LIMIT 1;" 2>$null
$svcId = ($svcRow | Out-String).Trim()
$form = Get-Status 'GET' "$base/admin/finance/income/create" $ba.session
$token = Get-Token $form.content
$r = Get-Status 'POST' "$base/admin/finance/income" $ba.session @{ _token = $token; service_id = $svcId; amount = '12.50'; transaction_at = '2026-12-28T10:30'; payment_method = 'cash'; reference = 'SMOKE-INCOME-1' }
Write-Output "INFO income POST => code=$($r.code) url=$($r.url)"
$list = Get-Status 'GET' "$base/admin/finance/income" $ba.session
Write-Output "INFO income listed: $($list.content -match 'SMOKE-INCOME-1')"
$txRow = & 'C:\xampp\mysql\bin\mysql.exe' -u root mbsmp -N -e "SELECT id FROM income_transactions WHERE reference='SMOKE-INCOME-1' ORDER BY id DESC LIMIT 1;" 2>$null
$txId = ($txRow | Out-String).Trim()
if ($txId) {
  $revPage = Get-Status 'GET' "$base/admin/finance/income" $ba.session
  $token = Get-Token $revPage.content
  $r = Get-Status 'POST' "$base/admin/finance/income/$txId/reverse" $ba.session @{ _token = $token; reversal_reason = 'smoke test cleanup' }
  Write-Output "INFO income reverse => code=$($r.code)"
}

foreach ($fmt in 'csv','xlsx','pdf') {
  $r = Get-Status 'GET' "$base/admin/finance/reports/export?format=$fmt&period=monthly" $ba.session
  Write-Output "INFO finance export $fmt => code $($r.code) bytes $($r.content.Length)"
}

# Language switch keeps the session and page.
$r = Get-Status 'GET' "$base/language/sw?redirect=%2Fadmin%2Ffinance%2Fincome" $ba.session
Check 'switch to Kiswahili' $r 200
Write-Output "INFO swahili income page: $($r.content -match 'Mapato ya Kila Siku')"
$r = Get-Status 'GET' "$base/admin/finance/cashbook" $ba.session
Write-Output "INFO swahili cashbook page: $($r.content -match 'Daftari la Fedha')"
$r = Get-Status 'GET' "$base/language/en?redirect=%2Fadmin%2Ffinance%2Fincome" $ba.session
Write-Output "INFO back to English: $($r.content -match 'Daily Income')"

# Public site in Kiswahili for a guest visitor.
$g = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$r = Get-Status 'GET' "$base/language/sw?redirect=%2Fapplicationconnect-center%2Ftrack" $g
Check 'guest track (sw)' $r 200
Write-Output "INFO guest swahili track: $($r.content -match 'Fuatilia Ombi Lako')"
$r = Get-Status 'GET' "$base/applicationconnect-center/track" $g
Write-Output "INFO guest cookie remembered: $($r.content -match 'Fuatilia Ombi Lako')"
