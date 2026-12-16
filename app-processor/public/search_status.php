<?php
require_once __DIR__.'/../shared/Auth.php';
header('Content-Type: application/json');header('Cache-Control: no-store');
$u=Auth::user();if(!$u){http_response_code(401);echo '{}';exit;}
$id=$_GET['id']??'';if(!is_string($id)||!preg_match('/^[a-f0-9-]{36}$/i',$id)){http_response_code(400);echo '{}';exit;}
$s=Database::connect()->prepare('SELECT status,results FROM search_jobs WHERE id=CAST(? AS uuid) AND user_id=?');
$s->execute([$id,$u['id']]);$r=$s->fetch();if(!$r){http_response_code(404);echo '{}';exit;}
echo json_encode(['status'=>$r['status'],'results'=>json_decode($r['results']??'[]',true)]);