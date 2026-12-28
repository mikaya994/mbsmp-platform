$ErrorActionPreference='Stop'
$base='http://127.0.0.1:8010'
$mysql='C:\xampp\mysql\bin\mysql.exe'
function Call($method,$url,$session,$body,$headers) {
  try {
    $p = @{ Uri=$url; Method=$method; WebSession=$session; UseBasicParsing=$true; MaximumRedirection=5; TimeoutSec=60 }
    if ($body) { $p.Body=$body }
    if ($headers) { $p.Headers=$headers }
    $r = Invoke-WebRequest @p
    return @{ code=[int]$r.StatusCode; content=$r.Content; url=$r.BaseResponse.ResponseUri.AbsoluteUri }
  } catch { return @{ code=[int]$_.Exception.Response.StatusCode; content=''; url='' } }
}
function Login($email,$password) {
  $s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
  $lp = Call 'GET' "$base/login" $s
  $t=''; if ($lp.content -match 'name="_token"\s+value="([^"]+)"') { $t=$Matches[1] }
  $r = Call 'POST' "$base/login" $s @{ _token=$t; login=$email; password=$password }
  return @{ s=$s; c=$r.content }
}
$admin = Login 'admin@applicationconnect.test' 'Admin@12345'
$staffId = (& $mysql -u root mbsmp -N -e "SELECT id FROM users WHERE email='staff@applicationconnect.test';").Trim()
$roleId = (& $mysql -u root mbsmp -N -e "SELECT id FROM roles WHERE business_id=1 ORDER BY id LIMIT 1;").Trim()
$expenseId = (& $mysql -u root mbsmp -N -e "SELECT id FROM expenses WHERE business_id=1 LIMIT 1;").Trim()
foreach ($p in @("/admin/staff/$staffId/edit", "/admin/roles/$roleId/edit", "/admin/expenses/$expenseId/edit")) {
  $r = Call 'GET' "$base$p" $admin.s
  Write-Output "$(if($r.code -eq 200){'OK  '}else{'FAIL'}) [$($r.code)] $p"
}
$dd = Call 'GET' "$base/admin/notifications/dropdown" $admin.s @{} @{ 'Accept'='application/json'; 'X-Requested-With'='XMLHttpRequest' }
Write-Output "notif dropdown => code $($dd.code) json=$($dd.content -match '"unread"')"
$ticketPage = Call 'GET' "$base/admin/tickets" $admin.s
$t=''; if ($ticketPage.content -match 'name="_token"\s+value="([^"]+)"') { $t=$Matches[1] }
$tk = Call 'POST' "$base/admin/tickets" $admin.s @{ _token=$t; subject='Smoke ticket'; priority='normal'; message='Testing support flow' }
Write-Output "ticket store => code $($tk.code) url $($tk.url)"
if ($tk.url -match '/admin/tickets/(\d+)') {
  $ticketId = $Matches[1]
  $view = Call 'GET' "$base/admin/tickets/$ticketId" $admin.s
  Write-Output "$(if($view.code -eq 200){'OK  '}else{'FAIL'}) [$($view.code)] /admin/tickets/$ticketId"
  $sa = Login 'superadmin@mbsmp.test' 'SuperAdmin@123'
  $sv = Call 'GET' "$base/super-admin/tickets/$ticketId" $sa.s
  Write-Output "$(if($sv.code -eq 200){'OK  '}else{'FAIL'}) [$($sv.code)] /super-admin/tickets/$ticketId"
  $st=''; if ($sv.content -match 'name="_token"\s+value="([^"]+)"') { $st=$Matches[1] }
  $rr = Call 'POST' "$base/super-admin/tickets/$ticketId/respond" $sa.s @{ _token=$st; status='resolved'; response='Resolved by smoke test' }
  Write-Output "superadmin respond => code $($rr.code)"
  $view2 = Call 'GET' "$base/admin/tickets/$ticketId" $admin.s
  Write-Output "reply visible to business => $($view2.content -match 'Resolved by smoke test')"
}
