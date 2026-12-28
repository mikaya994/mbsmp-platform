$ErrorActionPreference='Stop'
$base='http://127.0.0.1:8010'
function Invoke-Page($method,$url,$session,$body,$headers) {
  try {
    $params = @{ Uri=$url; Method=$method; WebSession=$session; UseBasicParsing=$true; MaximumRedirection=5; TimeoutSec=60 }
    if ($body) { $params.Body=$body }
    if ($headers) { $params.Headers=$headers }
    $r = Invoke-WebRequest @params
    return @{ code=[int]$r.StatusCode; content=$r.Content; url=$r.BaseResponse.ResponseUri.AbsoluteUri }
  } catch {
    return @{ code=[int]$_.Exception.Response.StatusCode; content=''; url='' }
  }
}
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$formSlug = (& $mysql -u root mbsmp -N -e "SELECT slug FROM forms WHERE business_id=(SELECT id FROM businesses WHERE slug='autocare-garage-car-hire') AND title='Car Service Booking' LIMIT 1;").Trim()
Write-Output "form slug: $formSlug"
$formPage = Invoke-Page 'GET' "$base/autocare-garage-car-hire/request/$formSlug" $s
if ($formPage.content -notmatch 'name="_token"\s+value="([^"]+)"') { Write-Output "FAIL no token on public form (code $($formPage.code))"; exit 1 }
$token = $Matches[1]
$body = @{
  _token=$token
  'customer[name]'='Smoke Tester'
  'customer[phone]'='+255799888777'
  'customer[email]'='smoke@example.com'
  'fields[service_type]'='Car Wash'
  'fields[vehicle]'='Subaru Forester'
  'fields[registration]'='T 555 SMK'
  'fields[preferred_date]'='2026-12-30'
  'fields[issue_description]'='SHOULD_BE_HIDDEN_AND_IGNORED'
  'fields[terms]'='yes'
}
$res = Invoke-Page 'POST' "$base/autocare-garage-car-hire/request/$formSlug" $s $body
Write-Output "public submit => code $($res.code) url $($res.url) success=$($res.content -match 'Request submitted successfully')"
$ref = ''
if ($res.url -match '/success/([A-Z0-9-]+)') { $ref = $Matches[1]; Write-Output "new reference: $ref" }
$trackPage = Invoke-Page 'GET' "$base/autocare-garage-car-hire/track" $s
$token = ''; if ($trackPage.content -match 'name="_token"\s+value="([^"]+)"') { $token = $Matches[1] }
$trackRes = Invoke-Page 'POST' "$base/autocare-garage-car-hire/track" $s @{ _token=$token; reference=$ref; phone='+255799888777' }
Write-Output "track new request => code $($trackRes.code) has-ref=$($trackRes.content -match [regex]::Escape($ref)) hidden-answer-not-requested=$($trackRes.content -notmatch 'SHOULD_BE_HIDDEN')"

$login = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$lp = Invoke-Page 'GET' "$base/login" $login
$token = ''; if ($lp.content -match 'name="_token"\s+value="([^"]+)"') { $token = $Matches[1] }
$lr = Invoke-Page 'POST' "$base/login" $login @{ _token=$token; login='admin@applicationconnect.test'; password='Admin@12345' }
$draftId = (& $mysql -u root mbsmp -N -e "SELECT id FROM forms WHERE business_id=1 AND status='draft' ORDER BY id LIMIT 1;").Trim()
$builder = Invoke-Page 'GET' "$base/admin/forms/$draftId/builder" $login
$csrf = ''; if ($builder.content -match 'name="csrf-token" content="([^"]+)"') { $csrf = $Matches[1] }
Write-Output "builder page => code $($builder.code) draftForm=$draftId csrf=$([bool]$csrf)"
$payload = @{
  title='Website Development Inquiry'
  description='Updated from smoke test'
  submit_label='Send Inquiry'
  success_message='Thanks from smoke test'
  appearance=@{ theme_color='#2563eb' }
  sections=@(
    @{
      title='Project'
      fields=@(
        @{ type='short_text'; label='Business / organisation'; field_key='organisation'; is_required=$true; placeholder='Company name'; settings=@{}; options=@() },
        @{ type='dropdown'; label='Budget range'; field_key='budget'; is_required=$true; settings=@{}; options=@(@{label='Under 500k';value='under_500k'}, @{label='500k - 1M';value='500k_1m'}) },
        @{ type='short_text'; label='Timeline detail'; field_key='timeline_detail'; is_required=$true; settings=@{}; options=@(); logic=@{ action='show'; match='all'; rules=@(@{field_key='budget'; operator='equals'; value='500k_1m'}) } }
      )
    }
  )
}
$json = $payload | ConvertTo-Json -Depth 12
$save = Invoke-Page 'PUT' "$base/admin/forms/$draftId/schema" $login $json @{ 'X-CSRF-TOKEN'=$csrf; 'Accept'='application/json'; 'X-Requested-With'='XMLHttpRequest' }
Write-Output "schema save => code $($save.code) ok=$($save.content -match '"ok":true')"
if ($save.content.Length -gt 0) { $save.content.Substring(0,[Math]::Min(200,$save.content.Length)) | Write-Output }
$pub = Invoke-Page 'POST' "$base/admin/forms/$draftId/publish" $login @{ _token=$csrf } @{ 'Accept'='application/json'; 'X-Requested-With'='XMLHttpRequest' }
Write-Output "publish draft => code $($pub.code) status=$($pub.content -match 'published')"
