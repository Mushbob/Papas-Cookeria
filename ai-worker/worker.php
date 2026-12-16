<?php
require_once __DIR__.'/shared/Assets.php';
require_once __DIR__.'/shared/Search.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
try {
 $env=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
 $j=json_decode(base64_decode($env['message']['data']??'',true),true,512,JSON_THROW_ON_ERROR);
 $id=$j['id']??'';$kind=$j['kind']??'';
 if(!is_string($id)||!preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/i',$id)||!in_array($kind,['asset','search'],true)){http_response_code(204);exit;}
} catch(Throwable $e){http_response_code(204);exit;}
try {
 $table=$kind==='asset'?'assets':'search_jobs';$db=Database::connect();
 $db->prepare("UPDATE $table SET status='PENDING',updated_at=now() WHERE id=? AND status='PROCESSING' AND updated_at<now()-interval '15 minutes'")->execute([$id]);
 if($kind==='asset')processAsset($id);else processSearch($id);
 $s=$db->prepare("SELECT status FROM $table WHERE id=?");$s->execute([$id]);$status=$s->fetchColumn();
 http_response_code(in_array($status,['PENDING','PROCESSING'],true)?503:204);
} catch(Throwable $e){error_log('Worker failure: '.get_class($e));http_response_code(503);}