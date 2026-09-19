<?php
require_once __DIR__.'/../includes/layout.php';
$u=require_role('student');
$q=db()->prepare('SELECT * FROM students WHERE id=?');$q->execute([$u['id']]);$me=$q->fetch() ?: [];
$ok='';
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();$p=db()->prepare('UPDATE students SET roll_no=?,department=?,year=? WHERE id=?');$p->execute([trim($_POST['roll_no']),trim($_POST['department']),$_POST['year'],$u['id']]);$ok='Academic information updated.';$q->execute([$u['id']]);$me=$q->fetch() ?: [];}
top('Profile & Security Settings');
?>
<div class="student-page profile-page">
  <header class="portal-header"><p class="eyebrow mb-1">STUDENT PROFILE</p><h1 class="page-title mb-1">Profile &amp; Security Settings</h1><p class="small-muted mb-0">Your account details, academic information, and attendance verification readiness.</p></header>
  <?php if($ok):?><div class="alert alert-success mt-4 mb-0"><?=e($ok)?></div><?php endif?>
  <div class="profile-grid mt-4">
    <section class="profile-card"><p class="eyebrow">PERSONAL INFORMATION</p><dl class="info-list"><div><dt>Name</dt><dd><?=e($me['name']??$u['name'])?></dd></div><div><dt>PRN Number</dt><dd><?=e($me['prn']??'—')?></dd></div><div><dt>Email</dt><dd><?=e($me['email']??$u['email'])?></dd></div></dl><p class="small-muted mb-0">Identity information is protected for account security.</p></section>
    <section class="profile-card"><p class="eyebrow">ACADEMIC INFORMATION</p><form method="post" class="vstack gap-3"><input type="hidden" name="csrf" value="<?=csrf()?>"><label class="form-label mb-0">Roll number<input class="form-control mt-1" name="roll_no" value="<?=e($me['roll_no']??'')?>" required></label><label class="form-label mb-0">Department<input class="form-control mt-1" name="department" value="<?=e($me['department']??'')?>" required></label><label class="form-label mb-0">Academic year<select class="form-select mt-1" name="year"><?php foreach(['FY','SY','TY','Final Year'] as $year):?><option <?=($me['year']??'')===$year?'selected':''?>><?=$year?></option><?php endforeach?></select></label><button class="btn btn-primary align-self-start">Save changes</button></form></section>
    <section class="profile-card profile-security"><p class="eyebrow">SECURITY &amp; VERIFICATION</p><div class="security-list"><div><i class="bi bi-person-badge <?=!empty($me['face_registered'])?'text-success':'text-warning'?>"></i><span>Face Recognition</span><strong class="<?=!empty($me['face_registered'])?'text-success':'text-warning'?>"><?=!empty($me['face_registered'])?'Registered & Verified':'Not Registered'?></strong></div><div><i id="profileGpsIcon" class="bi bi-geo-alt text-muted"></i><span>GPS Verification</span><strong id="profileGpsStatus" class="text-muted">Checking browser support…</strong></div><div><i class="bi bi-shield-check text-success"></i><span>Account Status</span><strong class="text-success">Authenticated session</strong></div></div><?php if(empty($me['face_registered'])):?><a href="face-register.php" class="btn btn-outline-primary btn-sm mt-4">Register face</a><?php endif?></section>
  </div>
</div>
<script>(()=>{const status=document.getElementById('profileGpsStatus'),icon=document.getElementById('profileGpsIcon'),set=(text,ok)=>{status.textContent=text;status.className=ok?'text-success':'text-warning';icon.className='bi bi-geo-alt '+(ok?'text-success':'text-warning')};if(!navigator.geolocation){set('Not supported by this browser',false);return}navigator.permissions?.query?.({name:'geolocation'}).then(p=>set(p.state==='denied'?'Permission Required':'Ready for verification',p.state!=='denied')).catch(()=>set('Ready for verification',true));if(!navigator.permissions?.query)set('Ready for verification',true)})();</script>
<?php bottom();?>
