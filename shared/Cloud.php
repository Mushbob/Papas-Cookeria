<?php
require_once __DIR__.'/../vendor/autoload.php';
function cloudMode(): bool { return getenv('ENV_MODE')==='CLOUD'; }
function cloudBucket(): string { $b=getenv('GCS_BUCKET_NAME'); if(!$b)throw new RuntimeException('Bucket missing'); return $b; }
function cloudObject(string $key) { return (new Google\Cloud\Storage\StorageClient())->bucket(cloudBucket())->object($key); }
function queueCloud(string $kind,string $id): void {
 if(!cloudMode())return;
 $p=new Google\Cloud\PubSub\PubSubClient(['projectId'=>getenv('AI_PROJECT')]);
 $p->topic(getenv('PUBSUB_TOPIC') ?: 'cookeria-local-uploads')->publish(['data'=>json_encode(['kind'=>$kind,'id'=>$id],JSON_THROW_ON_ERROR)]);
}