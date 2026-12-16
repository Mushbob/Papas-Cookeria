<?php
require_once __DIR__.'/../shared/Auth.php';
require_once __DIR__.'/../shared/GoogleAuthenticator.php';
Auth::start();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$id=$_SESSION['pending_id']??null;
if(!$id || ($_SESSION['pending_until']??0)<time()){header('Location: /login.php');exit;}
$db=Database::connect();
$ga=new PHPGangsta_GoogleAuthenticator();
$error='';
$db->beginTransaction();
try {
$s=$db->prepare("SELECT email,totp_secret,CASE WHEN totp_enabled THEN 1 ELSE 0 END AS enabled,totp_last_step,totp_attempts,CASE WHEN totp_locked_until>now() THEN 1 ELSE 0 END AS locked FROM users WHERE id=? AND is_active=true FOR UPDATE");
$s->execute([$id]);$u=$s->fetch();
if(!$u){$db->rollBack();header('Location: /login.php');exit;}
$enroll=!(int)$u['enabled'];
if($enroll && empty($_SESSION['enrollment_secret'])) $_SESSION['enrollment_secret']=$ga->createSecret(32);
$secret=$enroll?$_SESSION['enrollment_secret']:$u['totp_secret'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!Auth::verifyCsrf($_POST['csrf_token']??'')) $error='Invalid request.';
 elseif((int)$u['locked']) $error='Too many attempts. Try again in five minutes.';
 else {
 $code=$_POST['code']??'';$step=null;$now=(int)floor(time()/30);
 if(is_string($code)&&preg_match('/^[0-9]{6}$/D',$code)&&$secret){for($i=-1;$i<=1;$i++){if($now+$i>(int)$u['totp_last_step'] && hash_equals($ga->getCode($secret,$now+$i),$code)){$step=$now+$i;break;}}}
 if($step!==null){
 $db->prepare('UPDATE users SET totp_secret=?,totp_enabled=true,totp_last_step=?,totp_attempts=0,totp_locked_until=NULL WHERE id=?')->execute([$secret,$step,$id]);
 $db->commit();session_regenerate_id(true);$_SESSION=['user_id'=>$id,'mfa_verified'=>true];header('Location: /dashboard.php');exit;
 }
 $db->prepare("UPDATE users SET totp_attempts=CASE WHEN totp_attempts>=4 THEN 0 ELSE totp_attempts+1 END,totp_locked_until=CASE WHEN totp_attempts>=4 THEN now()+interval '5 minutes' ELSE NULL END WHERE id=?")->execute([$id]);
 $error='Invalid or already used code. Wait for a new code.';
 }
}
$db->commit();
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('TOTP verification failed');http_response_code(503);exit('Verification temporarily unavailable.');}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
$uri='otpauth://totp/'.rawurlencode("Papa's Cookeria:".$u['email']).'?secret='.rawurlencode($secret??'').'&issuer='.rawurlencode("Papa's Cookeria").'&digits=6&period=30';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cookeria Authenticator</title><link rel="stylesheet" href="/css/style.css"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"></head><body><div class="auth-container"><h1 class="brand">Papa's Cookeria</h1><div class="auth-card"><h2><?= $enroll?'Set up authenticator':'Verify your identity' ?></h2>
<?php if($enroll): ?><p>Scan with Google Authenticator or enter the manual key. Never share either.</p><div id="qrcode" data-uri="<?=h($uri)?>"></div><details><summary>Manual setup key</summary><code><?=h($secret)?></code></details><script src="/js/qrcode.min.js"></script><script>if(typeof QRCode!== 'undefined'){const q=document.getElementById('qrcode');new QRCode(q,{text:q.dataset.uri,width:200,height:200});}</script><?php endif; ?>
<?php if($error): ?><p class="alert alert-danger"><?=h($error)?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=h(Auth::csrfToken())?>"><label for="code">Six-digit code</label><input class="form-control mb-3" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required><button class="btn btn-primary w-100">Verify and sign in</button></form><a href="/login.php">Return to sign in</a></div></div></body></html>