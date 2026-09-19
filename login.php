<?php
require_once __DIR__.'/includes/layout.php';
if (user()) { $r=user()['role']; redirect($r==='student'?'/student/dashboard.php':($r==='faculty'?'/faculty/dashboard.php':'/admin/dashboard.php')); }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $table=($_POST['role']??'student')==='student'?'students':'admins';
    if ($table==='admins') ensure_admin_schema();
    $q=db()->prepare("SELECT * FROM $table WHERE email=? LIMIT 1"); $q->execute([strtolower(trim($_POST['email']??''))]); $account=$q->fetch();
    if ($account && ($table==='students'||($account['status']??'active')==='active') && password_verify($_POST['password']??'', $account['password'])) {
        login(['id'=>$account['id'],'name'=>$account['name'],'email'=>$account['email'],'role'=>$account['role']??'student','password_change_required'=>$account['password_change_required']??false]);
        $role=$account['role']??'student'; if ($role==='faculty' && !empty($account['password_change_required'])) redirect('/faculty/profile.php?temporary=1');
        redirect($role==='student'?'/student/dashboard.php':($role==='faculty'?'/faculty/dashboard.php':'/admin/dashboard.php'));
    }
    $error='Incorrect email, password, account type, or inactive account.';
}
top('Sign in');
?>
<section class="auth-page"><div class="auth-intro"><p class="auth-kicker">TRUEMARK ACCESS</p><h1>Attendance you can trust.<span> Simplified.</span></h1><p>Secure sign-in for students, faculty, and administrators—built around verified attendance.</p><div class="auth-assurance"><i class="bi bi-shield-check"></i><span>Face recognition, location checks, and real-time records.</span></div></div><div class="auth-card"><p class="auth-kicker">WELCOME BACK</p><h2>Sign in to TrueMark</h2><p class="small-muted">Use the account type and credentials provided to you.</p><?php if($error):?><div class="alert alert-danger mt-3"><?=e($error)?></div><?php endif?><form method="post" class="vstack gap-3 mt-4"><input type="hidden" name="csrf" value="<?=csrf()?>"><label class="form-label mb-0">Account type<select class="form-select mt-1" name="role"><option value="student">Student</option><option value="staff">Faculty or administrator</option></select></label><label class="form-label mb-0">Email address<input type="email" required name="email" class="form-control mt-1" autocomplete="email" placeholder="you@example.com"></label><label class="form-label mb-0">Password<input type="password" required name="password" class="form-control mt-1" autocomplete="current-password" placeholder="Enter your password"></label><button class="btn btn-primary w-100">Sign in securely <i class="bi bi-arrow-right ms-1"></i></button></form><p class="small text-center mt-4 mb-0">New student? <a href="register.php">Create an account</a></p></div></section>
<?php bottom();?>
