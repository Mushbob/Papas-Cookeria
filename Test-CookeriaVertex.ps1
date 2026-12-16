$ErrorActionPreference = 'Stop'
Set-Location 'C:\Papas-Cookeria-Local'
$adc = Join-Path $env:APPDATA 'gcloud\application_default_credentials.json'
if (!(Test-Path $adc)) { throw 'ADC file not found.' }
$env:APP_PORT = '8185'
$php = @'
<?php
require '/var/www/html/vendor/autoload.php';
$credentials = Google\Auth\ApplicationDefaultCredentials::getCredentials('https://www.googleapis.com/auth/cloud-platform');
$token = $credentials->fetchAuthToken();
if (empty($token['access_token'])) { throw new RuntimeException('No access token'); }
echo "Container ADC authentication successful\n";
foreach (['Google\\Cloud\\AIPlatform\\V1\\Client\\PredictionServiceClient','Google\\Cloud\\AIPlatform\\V1\\PredictionServiceClient','Google\\Cloud\\AIPlatform\\V1\\GenerateContentRequest'] as $class) {
 echo $class . ': ' . (class_exists($class) ? 'available' : 'not available') . PHP_EOL;
}
'@
$php | docker compose run --rm --no-deps -T -v "${adc}:/tmp/cookeria-adc.json:ro" -e GOOGLE_APPLICATION_CREDENTIALS=/tmp/cookeria-adc.json --entrypoint php ai-worker
if ($LASTEXITCODE -ne 0) { throw 'Container SDK check failed.' }
