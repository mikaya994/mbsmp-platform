$ErrorActionPreference = 'Stop'
<#
  Live smoke test for the mobile API (http://127.0.0.1:8010/api/v1).
  Run the dev server first (php artisan serve --port=8010) with the seeded demo data.
  Adds one income record (ref SMOKE-API-*) and one small expense per run.
#>
$base = 'http://127.0.0.1:8010/api/v1'
$script:failures = 0
$script:passes = 0

function Api([string]$Method, [string]$Path, [string]$Token = '', $Body = $null) {
    $headers = @{ Accept = 'application/json' }
    if ($Token) { $headers['Authorization'] = "Bearer $Token" }
    $params = @{ Uri = "$base$Path"; Method = $Method; Headers = $headers; UseBasicParsing = $true; TimeoutSec = 60 }
    if ($null -ne $Body) {
        $params['ContentType'] = 'application/json'
        $params['Body'] = ($Body | ConvertTo-Json -Depth 6)
    }
    try {
        $r = Invoke-WebRequest @params
        return @{ code = [int]$r.StatusCode; json = ($r.Content | ConvertFrom-Json) }
    } catch {
        $code = 0; $content = ''
        if ($_.Exception.Response) {
            $code = [int]$_.Exception.Response.StatusCode
            try { $sr = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream()); $content = $sr.ReadToEnd() } catch {}
        }
        $json = $null
        if ($content) { try { $json = $content | ConvertFrom-Json } catch {} }
        return @{ code = $code; json = $json }
    }
}
function Check([string]$Label, $Result, [int]$Expect, [scriptblock]$Extra = $null) {
    $ok = ($Result.code -eq $Expect)
    if ($ok -and $Extra) { try { $ok = [bool](& $Extra $Result) } catch { $ok = $false } }
    if ($ok) { $script:passes++; Write-Output "OK   [$($Result.code)] $Label" }
    else { $script:failures++; Write-Output "FAIL [$($Result.code)] $Label" }
}

Write-Output '--- auth ---'
$meta = Api 'GET' '/meta'
Check 'meta returns statuses, methods, locales' $meta 200 { param($r) $r.json.data.statuses.Count -eq 11 -and $r.json.data.payment_methods.Count -ge 4 }
Check 'unauthenticated dashboard is 401' (Api 'GET' '/dashboard') 401
Check 'invalid token is 401' (Api 'GET' '/me' 'not-a-token') 401
Check 'bad password is 422' (Api 'POST' '/auth/login' '' @{ login = 'admin@applicationconnect.test'; password = 'wrong' }) 422

$loginA = Api 'POST' '/auth/login' '' @{ login = 'admin@applicationconnect.test'; password = 'Admin@12345'; device_name = 'smoke-api' }
Check 'business A admin login returns token + tenant' $loginA 200 { param($r) $r.json.token.Length -gt 20 -and $r.json.user.business.slug -eq 'applicationconnect-center' -and $r.json.user.modules.finance -eq $true }
$tokA = $loginA.json.token

Write-Output '--- business admin API ---'
$me = Api 'GET' '/me' $tokA
Check 'me returns permissions and modules' $me 200 { param($r) $r.json.data.permissions.Count -gt 10 -and $r.json.data.modules.requests -eq $true }

$dash = Api 'GET' '/dashboard' $tokA
Check 'dashboard returns stats, finance and recent requests' $dash 200 { param($r) $r.json.data.stats.total_requests -ge 1 -and $null -ne $r.json.data.finance.cashbook.closing -and $r.json.data.recent_requests.Count -ge 1 }

$reqList = Api 'GET' '/requests' $tokA
Check 'requests list returns tenant requests' $reqList 200 { param($r) $r.json.meta.total -ge 1 -and $r.json.data[0].reference_no -like 'ACC-*' }
$reqId = $reqList.json.data[0].id
$reqDetail = Api 'GET' "/requests/$reqId" $tokA
Check 'request detail returns customer, job, history, answers' $reqDetail 200 { param($r) $r.json.data.customer_name.Length -gt 0 -and $null -ne $r.json.data.job -and $r.json.data.history.Count -ge 1 }

$lookups = Api 'GET' '/lookups' $tokA
Check 'lookups list services, categories, staff' $lookups 200 { param($r) $r.json.data.services.Count -ge 1 -and $r.json.data.staff.Count -ge 2 }
$serviceId = $lookups.json.data.services[0].id
$catId = $lookups.json.data.expense_categories[0].id

$before = (Api 'GET' '/finance/summary' $tokA).json.data.ranges.today.income
$inc = Api 'POST' '/finance/income' $tokA @{ service_id = $serviceId; amount = 55.5; transaction_at = (Get-Date).ToString('yyyy-MM-ddTHH:mm'); payment_method = 'cash'; reference = 'SMOKE-API-1' }
Check 'record income (201)' $inc 201 { param($r) $r.json.data.amount -eq 55.5 }
$exp = Api 'POST' '/finance/expenses' $tokA @{ title = 'Smoke API expense'; amount = 10.5; expense_category_id = $catId; expense_date = (Get-Date).ToString('yyyy-MM-dd'); payment_method = 'cash' }
Check 'record expense (201)' $exp 201 { param($r) $r.json.data.title -eq 'Smoke API expense' }
$after = (Api 'GET' '/finance/summary' $tokA).json.data.ranges.today.income
Check 'summary income increased by 55.5' @{ code = 200 } 200 { $after -eq ($before + 55.5) }
Check 'invalid income payload rejected (422)' (Api 'POST' '/finance/income' $tokA @{ service_id = 999999; amount = 5; transaction_at = (Get-Date).ToString('yyyy-MM-ddTHH:mm'); payment_method = 'cash' }) 422

$unread = Api 'GET' '/notifications/unread' $tokA
Check 'unread notifications endpoint' $unread 200 { param($r) $null -ne $r.json.data.unread }
Check 'admin cannot use super-admin API (403)' (Api 'GET' '/super-admin/businesses' $tokA) 403

Write-Output '--- staff permissions ---'
$loginS = Api 'POST' '/auth/login' '' @{ login = 'staff@applicationconnect.test'; password = 'Staff@12345'; device_name = 'smoke-api' }
Check 'staff login' $loginS 200
$tokS = $loginS.json.token
Check 'staff blocked from finance summary (403)' (Api 'GET' '/finance/summary' $tokS) 403
Check 'staff blocked from recording income (403)' (Api 'POST' '/finance/income' $tokS @{ service_id = $serviceId; amount = 1; transaction_at = (Get-Date).ToString('yyyy-MM-ddTHH:mm'); payment_method = 'cash' }) 403
$staffDash = Api 'GET' '/dashboard' $tokS
Check 'staff dashboard shows only assigned stats' $staffDash 200 { param($r) $r.json.data.staff_view -eq $true -and $r.json.data.finance -eq $null }
$staffReqs = Api 'GET' '/requests' $tokS
Check 'staff request list is filtered to assignments' $staffReqs 200 { param($r) $r.json.meta.total -le 3 }

Write-Output '--- tenant isolation ---'
$loginB = Api 'POST' '/auth/login' '' @{ login = 'admin@autocare.test'; password = 'Admin@12345'; device_name = 'smoke-api' }
Check 'business B admin login' $loginB 200 { param($r) $r.json.user.business.slug -eq 'autocare-garage-car-hire' }
$tokB = $loginB.json.token
Check 'business B cannot open business A request (404)' (Api 'GET' "/requests/$reqId" $tokB) 404
Check 'business B cannot change business A request status (404)' (Api 'POST' "/requests/$reqId/status" $tokB @{ status = 'accepted' }) 404
$listB = Api 'GET' '/requests' $tokB
Check 'business B list contains no ACC references' $listB 200 { param($r) -not (($r.json.data | ForEach-Object { $_.reference_no }) -match '^ACC-') }
Check 'business B cannot use service of business A (422)' (Api 'POST' '/finance/income' $tokB @{ service_id = $serviceId; amount = 5; transaction_at = (Get-Date).ToString('yyyy-MM-ddTHH:mm'); payment_method = 'cash' }) 422

Write-Output '--- super admin + logout ---'
$loginSA = Api 'POST' '/auth/login' '' @{ login = 'superadmin@mbsmp.test'; password = 'SuperAdmin@123'; device_name = 'smoke-api' }
Check 'super admin login' $loginSA 200 { param($r) $r.json.user.role -eq 'super_admin' }
$tokSA = $loginSA.json.token
$saDash = Api 'GET' '/super-admin/dashboard' $tokSA
Check 'super admin dashboard' $saDash 200 { param($r) $r.json.data.stats.businesses_total -ge 2 }
$bizList = Api 'GET' '/super-admin/businesses' $tokSA
Check 'super admin businesses list' $bizList 200 { param($r) $r.json.meta.total -ge 2 -and $r.json.meta.counts.active -ge 1 }
$bizId = $bizList.json.data[0].id
Check 'super admin business detail' (Api 'GET' "/super-admin/businesses/$bizId" $tokSA) 200

Check 'logout revokes token' (Api 'POST' '/auth/logout' $tokA @{}) 200
Check 'revoked token is rejected (401)' (Api 'GET' '/me' $tokA) 401

Write-Output ''
Write-Output "API smoke finished: $($script:passes) passed, $($script:failures) failed"
if ($script:failures -gt 0) { exit 1 }
