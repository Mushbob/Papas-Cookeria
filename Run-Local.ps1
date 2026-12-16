$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
function Check { if ($LASTEXITCODE -ne 0) { throw "Command failed: $LASTEXITCODE" } }
if (!(Test-Path .env)) {
  $password = [guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
  (Get-Content .env.example -Raw).Replace('DB_PASS=', "DB_PASS=$password") | Set-Content .env -Encoding ascii
}
docker compose up -d --build
Check
docker compose ps
Check
$url = 'http://localhost:8080/'
for ($i=0; $i -lt 60; $i++) {
  try { $r=Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 5; if ($r.StatusCode -eq 200) { Start-Process $url; Write-Host 'HTTP smoke test passed'; exit 0 } } catch { Start-Sleep -Seconds 2 }
}
docker compose logs --tail 80
throw 'HTTP smoke test failed'
