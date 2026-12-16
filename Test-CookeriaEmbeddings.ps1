$ErrorActionPreference = 'Stop'
$php = @'
<?php
require '/var/www/html/vendor/autoload.php';
use Google\Cloud\AIPlatform\V1\Client\PredictionServiceClient;
use Google\Cloud\AIPlatform\V1\PredictRequest;
use Google\Protobuf\Value;
function val($x) { $v = new Value(); $v->mergeFromJsonString(json_encode($x, JSON_THROW_ON_ERROR)); return $v; }
$project = getenv('AI_PROJECT');
if (!$project) throw new RuntimeException('AI_PROJECT missing');
$client = new PredictionServiceClient(['apiEndpoint'=>'us-central1-aiplatform.googleapis.com','transport'=>'rest']);
$tests = [
 ['gemini-embedding-001', ['content'=>'Pan-seared beef steak with rosemary'], ['outputDimensionality'=>768], 'embeddings'],
 ['multimodalembedding@001', ['text'=>'Pan-seared beef steak with rosemary'], ['dimension'=>1408], 'textEmbedding']
];
foreach ($tests as [$model,$instance,$params,$key]) {
 try {
  $req=(new PredictRequest())->setEndpoint("projects/$project/locations/us-central1/publishers/google/models/$model")->setInstances([val($instance)])->setParameters(val($params));
  $res=$client->predict($req);
  $pred=json_decode($res->getPredictions()[0]->serializeToJsonString(),true,512,JSON_THROW_ON_ERROR);
  $vec=$key==='embeddings'?($pred[$key]['values']??[]):($pred[$key]??[]);
  echo $model, ': ',count($vec),' dimensions',PHP_EOL;
 } catch(Throwable $e) { echo $model, ': FAILED: ', $e->getMessage(),PHP_EOL; }
}
$client->close();
'@
$temp = Join-Path ([System.IO.Path]::GetTempPath()) ('cookeria-embed-' + [guid]::NewGuid() + '.php')
try {
 [System.IO.File]::WriteAllText($temp,$php,(New-Object System.Text.UTF8Encoding($false)))
 docker compose run --rm --no-deps -v "${temp}:/tmp/cookeria-embed.php:ro" ai-worker php /tmp/cookeria-embed.php
 if ($LASTEXITCODE -ne 0) { throw 'Embedding test failed' }
} finally { Remove-Item $temp -ErrorAction SilentlyContinue }
