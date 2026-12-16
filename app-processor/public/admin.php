<?php
require_once __DIR__.'/../shared/Auth.php';
$admin = Auth::requireAdmin();
$db = Database::connect();
function adminEscape($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrf((string)($_POST['csrf_token'] ?? ''))) { http_response_code(403); exit('Invalid request'); }
    $id = (string)($_POST['id'] ?? '');
    $action = (string)($_POST['action'] ?? '');
    $changes = ['promote'=>"role='admin'",'demote'=>"role='member'",'suspend'=>'is_active=FALSE','activate'=>'is_active=TRUE'];
    if ($id === $admin['id'] || !isset($changes[$action]) || !preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/i',$id)) { http_response_code(400); exit('Invalid account change'); }
    $db->beginTransaction();
    try {
        $db->exec('LOCK TABLE users IN SHARE ROW EXCLUSIVE MODE');
        $check=$db->prepare("SELECT 1 FROM users WHERE id=? AND role='admin' AND is_active=TRUE");
        $check->execute([$admin['id']]);
        if (!$check->fetchColumn()) { $db->rollBack(); http_response_code(403); exit('Access denied'); }
        $db->prepare('UPDATE users SET '.$changes[$action].' WHERE id=?')->execute([$id]);
        $db->commit();
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); error_log('Admin update failed'); http_response_code(500); exit('Update failed'); }
    header('Location: /admin.php',true,303); exit;
}
$users=$db->query('SELECT id,username,email,role,is_active,totp_enabled,created_at FROM users ORDER BY username')->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administration - Papa's Cookeria</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="/css/style.css"></head><body><main class="container py-4"><a href="/dashboard.php">Back to dashboard</a><h1 class="my-3">User administration</h1><p>Manage account access and roles. Your own account cannot be changed here.</p><div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>2FA Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>
<?php foreach($users as $u): ?><tr><td><?=adminEscape($u['username'])?></td><td><?=adminEscape($u['email'])?></td><td><?=adminEscape($u['role'])?></td><td><?=$u['is_active']?'Active':'Suspended'?></td><td><?=!empty($u['totp_enabled'])?'Enabled':'Disabled'?></td><td><?=adminEscape($u['created_at']??'')?></td><td><?php if($u['id']!==$admin['id']): ?><form method="post" class="d-flex gap-2"><input type="hidden" name="csrf_token" value="<?=adminEscape(Auth::csrfToken())?>"><input type="hidden" name="id" value="<?=adminEscape($u['id'])?>"><button class="btn btn-outline-primary btn-sm" name="action" value="<?=$u['role']==='admin'?'demote':'promote'?>"><?=$u['role']==='admin'?'Demote':'Promote'?></button><button class="btn btn-outline-secondary btn-sm" name="action" value="<?=$u['is_active']?'suspend':'activate'?>"><?=$u['is_active']?'Suspend':'Reactivate'?></button></form><?php else: ?>Current administrator<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></main></body></html>