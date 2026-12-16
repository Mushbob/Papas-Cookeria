<?php
require_once __DIR__.'/Database.php';
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/Embeddings.php';
function processSearch(?string $jobId=null): bool {
 $db=Database::connect();
 $db->exec("UPDATE search_jobs SET status='FAILED',updated_at=now() WHERE status='PROCESSING' AND updated_at < now()-interval '15 minutes'");
 $claim=$db->prepare("UPDATE search_jobs SET status='PROCESSING',updated_at=now() WHERE id=(SELECT id FROM search_jobs WHERE status='PENDING' AND (CAST(? AS uuid) IS NULL OR id=CAST(? AS uuid)) ORDER BY created_at FOR UPDATE SKIP LOCKED LIMIT 1) RETURNING *"); $claim->execute([$jobId,$jobId]); $j=$claim->fetch();
 if(!$j)return false;
 try {
 $fields="id,filename,summary,extracted_metadata->>'title' AS title,extracted_metadata->>'estimated_calories_per_serving' AS calories";
 if($j['mode']==='keyword') {
 $s=$db->prepare("SELECT $fields,NULL AS score FROM assets WHERE user_id=? AND status='COMPLETED' AND strpos(lower(concat_ws(' ',filename,summary,extracted_metadata::text)),lower(?))>0 ORDER BY created_at DESC LIMIT 20");
 $s->execute([$j['user_id'],$j['query']]);
 } else {
 $visual=$j['mode']==='visual';
 $v=$visual?cookeriaEmbedding('multimodalembedding@001',['text'=>$j['query']],['dimension'=>1408],'textEmbedding',1408):cookeriaEmbedding('gemini-embedding-001',['content'=>$j['query']],['outputDimensionality'=>768],'embeddings',768);
 $col=$visual?'multimodal_embedding':'text_embedding';
 $s=$db->prepare("SELECT $fields,1-($col <=> CAST(? AS vector)) AS score FROM assets WHERE user_id=? AND status='COMPLETED' AND $col IS NOT NULL ORDER BY $col <=> CAST(? AS vector) LIMIT 20");
 $s->execute([$v,$j['user_id'],$v]);
 }
 $db->prepare("UPDATE search_jobs SET status='COMPLETED',results=CAST(? AS jsonb),updated_at=now() WHERE id=?")->execute([json_encode($s->fetchAll(),JSON_THROW_ON_ERROR),$j['id']]);
 echo 'Completed search '.$j['id'].PHP_EOL;
 } catch(Throwable $e) { error_log('Search failed: '.get_class($e).' code '.$e->getCode()); $db->prepare("UPDATE search_jobs SET status='FAILED',updated_at=now() WHERE id=?")->execute([$j['id']]); }
 return true;
}