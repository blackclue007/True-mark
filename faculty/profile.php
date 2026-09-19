<?php
require_once __DIR__.'/../includes/layout.php';
$u=require_faculty(); ensure_admin_schema(); $error=''; $notice='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $current=$_POST['current_password']??''; $new=$_POST['new_password']??''; $confirm=$_POST['confirm_password']??'';
    $q=db()->prepare('SELECT password FROM admins WHERE id=? AND role=\'faculty\' LIMIT 1'); $q->execute([$u['id']]); $record=$q->fetch();
    if (!$record || !password_verify($current,$record['password'])) $error='Your current password is incorrect.';
    elseif (strlen($new)<8) $error='Your new password must have at least 8 characters.';
    elseif ($new!==$confirm) $error='New password and confirmation do not match.';
    elseif (password_verify($new,$record['password'])) $error='Your new password must be different from your current password.';
    else { $q=db()->prepare('UPDATE admins SET password=?,password_change_required=0 WHERE id=? AND role=\'faculty\''); $q->execute([password_hash($new,PASSWORD_DEFAULT),$u['id']]); $_SESSION['user']['password_change_required']=false; $notice='Password changed successfully.'; }
}
$q=db()->prepare('SELECT name,faculty_id,email,department,status,created_at FROM admins WHERE id=? AND role=\'faculty\' LIMIT 1'); $q->execute([$u['id']]); $me=$q->fetch();
top('Faculty Profile');
?>
<div class="admin-page-header"><div><h2>Faculty Profile</h2><p>Review your account details and keep your access secure.</p></div></div>
<?php if(isset($_GET['temporary'])&&!$notice):?><div class="alert alert-warning">Please change your temporary password before continuing.</div><?php endif?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif?><?php if($notice):?><div class="alert alert-success"><?=e($notice)?></div><?php endif?>
<section class="admin-grid"><article class="admin-panel"><h3>Account information</h3><dl class="info-list mt-3"><div><dt>Name</dt><dd><?=e($me['name']??$u['name'])?></dd></div><div><dt>Faculty ID</dt><dd><?=e($me['faculty_id']?:'—')?></dd></div><div><dt>Email</dt><dd><?=e($me['email']??$u['email'])?></dd></div><div><dt>Department</dt><dd><?=e($me['department']?:'—')?></dd></div><div><dt>Account status</dt><dd><span class="admin-status <?=($me['status']??'inactive')==='active'?'live':'ended'?>"><?=e(strtoupper($me['status']??'inactive'))?></span></dd></div></dl></article><article class="admin-panel"><h3>Change Password</h3><p class="small-muted mt-2">Use a new password of at least eight characters.</p><form method="post" class="vstack gap-3 mt-3"><input type="hidden" name="csrf" value="<?=csrf()?>"><label class="form-label">Current password<input class="form-control mt-1" type="password" required autocomplete="current-password" name="current_password"></label><label class="form-label">New password<input class="form-control mt-1" type="password" required minlength="8" autocomplete="new-password" name="new_password"></label><label class="form-label">Confirm new password<input class="form-control mt-1" type="password" required minlength="8" autocomplete="new-password" name="confirm_password"></label><button class="btn btn-primary">Change password</button></form></article></section>
<?php bottom(); ?>
