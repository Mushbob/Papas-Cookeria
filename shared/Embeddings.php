<?php
use Google\Cloud\AIPlatform\V1\Client\PredictionServiceClient;
use Google\Cloud\AIPlatform\V1\PredictRequest;
use Google\Protobuf\Value;
function embeddingValue($x) { $v=new Value(); $v->mergeFromJsonString(json_encode($x,JSON_THROW_ON_ERROR)); return $v; }
function cookeriaEmbedding($model,$instance,$params,$key,$dims): string {
 $project=getenv('AI_PROJECT');
 if(!$project) throw new RuntimeException('AI_PROJECT missing');
 $client=new PredictionServiceClient(['apiEndpoint'=>'us-central1-aiplatform.googleapis.com','transport'=>'rest']);
 try {
 $req=(new PredictRequest())->setEndpoint("projects/$project/locations/us-central1/publishers/google/models/$model")->setInstances([embeddingValue($instance)])->setParameters(embeddingValue($params));
 $res=$client->predict($req);
 $p=json_decode($res->getPredictions()[0]->serializeToJsonString(),true,512,JSON_THROW_ON_ERROR);
 $v=$key==='embeddings'?($p[$key]['values']??[]):($p[$key]??[]);
 if(count($v)!==$dims) throw new RuntimeException('Unexpected embedding dimension');
 return json_encode($v,JSON_THROW_ON_ERROR);
 } finally {$client->close();}
}
function assetVectors($path,$mime,$result): array {
 $text=substr(json_encode($result,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE),0,6000);
 $t=cookeriaEmbedding('gemini-embedding-001',['content'=>$text],['outputDimensionality'=>768],'embeddings',768);
 $m=null;
 if(in_array($mime,['image/jpeg','image/png'],true)) {
 $m=cookeriaEmbedding('multimodalembedding@001',['image'=>['bytesBase64Encoded'=>base64_encode(file_get_contents($path))]],['dimension'=>1408],'imageEmbedding',1408);
 }
 return [$t,$m];
}