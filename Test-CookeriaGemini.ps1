$ErrorActionPreference = 'Stop'
$adc = Join-Path $env:APPDATA 'gcloud\application_default_credentials.json'
if (!(Test-Path $adc)) { throw 'ADC file missing' }
$php = @'
<?php
require '/var/www/html/vendor/autoload.php';
use Google\Cloud\AIPlatform\V1\Client\PredictionServiceClient;
use Google\Cloud\AIPlatform\V1\GenerateContentRequest;
use Google\Cloud\AIPlatform\V1\Content;
use Google\Cloud\AIPlatform\V1\Part;
$client = new PredictionServiceClient(['apiEndpoint'=>'aiplatform.googleapis.com','transport'=>'rest']);
$request = new GenerateContentRequest();
$request->setModel('projects/papas-cookeria-cis3100/locations/global/publishers/google/models/gemini-3.8-flash');
$request->setContents([(new Content())->setRole('user')->setParts([(new Part())->setText('Reply with only: Cookeria AI connected')])]);
$response = $client->generateContent($request);
foreach ($response->getCandidates() as $candidate) { foreach ($candidate->getContent()->getParts() as $part) { echo $part->getText(), PHP_EOL; } }
$client->close();
'@
$temp = Join-Path ([System.IO.Path]::GetTempPath()) ('cookeria-test-' + [guid]::NewGuid() + '.php')
try {
 [System.IO.File]::WriteAllText($temp,$php,(New-Object System.Text.UTF8Encoding($false)))
 docker compose run --rm --no-deps -e GOOGLE_APPLICATION_CREDENTIALS=/tmp/cookeria-adc.json -v "${adc}:/tmp/cookeria-adc.json:ro" -v "${temp}:/tmp/cookeria-test.php:ro" ai-worker php /tmp/cookeria-test.php
 if ($LASTEXITCODE -ne 0) { throw 'Vertex AI inference test failed' }
} finally { Remove-Item $temp -ErrorAction SilentlyContinue }

