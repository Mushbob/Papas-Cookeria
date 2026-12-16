<?php
require_once __DIR__.'/../shared/Auth.php';
require_once __DIR__.'/../shared/Cloud.php';
$u=Auth::requireLogin();$db=Database::connect();$error='';
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!Auth::verifyCsrf($_POST['csrf_token']??'')){http_response_code(403);exit('Invalid token');}
 try{
 
 $f=$_FILES['asset']??[];if(($f['error']??1)!==UPLOAD_ERR_OK||$f['size']>10*1024*1024)throw new RuntimeException('Upload failed or exceeds 10 MB');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
 if(!in_array($mime,['image/jpeg','image/png','application/pdf','audio/mpeg','audio/wav','audio/x-wav','audio/mp4']))throw new RuntimeException('Unsupported file type');
 $key=bin2hex(random_bytes(24));$path='/var/www/html/storage/uploads/'.$key;
 if(cloudMode()){ $stream=fopen($f["tmp_name"],"rb"); try{(new Google\Cloud\Storage\StorageClient())->bucket(cloudBucket())->upload($stream,["name"=>$key,"metadata"=>["contentType"=>$mime]]);}finally{if(is_resource($stream))fclose($stream);} }elseif(!move_uploaded_file($f["tmp_name"],$path))throw new RuntimeException("Storage failed");
 try{$stmt=$db->prepare("INSERT INTO assets(user_id,filename,mime_type,storage_uri) VALUES(?,?,?,?) RETURNING id");$stmt->execute([$u["id"],substr(basename($f["name"]),0,250),$mime,$key]);$id=$stmt->fetchColumn();}catch(Throwable $e){if(!cloudMode())unlink($path);throw $e;} try{queueCloud("asset",$id);}catch(Throwable $e){$db->prepare("UPDATE assets SET status='FAILED',error_message=? WHERE id=? AND status='PENDING'")->execute(["Queue submission failed; upload again.",$id]);throw $e;}
 header('Location: /assets.php',true,303);exit;
 }catch(Throwable $e){$error='Upload rejected or failed. Check file type and size.';error_log($e->getMessage());}
}
$s=$db->prepare('SELECT * FROM assets WHERE user_id=? ORDER BY created_at DESC');$s->execute([$u['id']]);
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Smart assets</title><link rel="stylesheet" href="/css/style.css"></head><body><main style="max-width:900px;margin:40px auto;padding:20px"><a href="/dashboard.php">Back to dashboard</a><h1>Smart asset library</h1><p>Upload a recipe photo, PDF or audio file. AI analyzes files asynchronously. Uploaded content is sent to Google Vertex AI; only upload files you are authorized to share.</p><p><?=h($error)?></p><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=h(Auth::csrfToken())?>"><input type="file" name="asset" required><button>Upload</button></form><p><a href="/assets.php">Refresh processing states</a></p><?php foreach($s as $a):?><article class="dashboard-card"><h3><?=h($a['filename'])?></h3><strong><?=h($a['status'])?></strong><p><?=h($a['summary']??$a['error_message']??'Waiting for worker')?></p></article><?php endforeach;?></main></body></html>
