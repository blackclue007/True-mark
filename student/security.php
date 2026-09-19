<?php
require_once __DIR__.'/../includes/layout.php';
$u=require_role('student');
$q=db()->prepare("SELECT s.name,s.face_registered,
  EXISTS(SELECT 1 FROM face_data fd WHERE fd.student_id=s.id AND fd.descriptor IS NOT NULL AND fd.descriptor<>'') AS has_face_template
  FROM students s WHERE s.id=? LIMIT 1");
$q->execute([$u['id']]);
$me=$q->fetch() ?: [];
$faceReady=!empty($me['face_registered'])&&!empty($me['has_face_template']);
top('Security & Verification');
?>
<div class="student-page profile-page">
  <header class="portal-header"><p class="eyebrow mb-1">ACCOUNT SECURITY</p><h1 class="page-title mb-1">Security &amp; Verification</h1><p class="small-muted mb-0">Review the real checks used to protect your attendance.</p></header>
  <div class="profile-grid mt-4">
    <section class="profile-card profile-security">
      <p class="eyebrow">VERIFICATION STATUS</p>
      <div class="security-list">
        <div><i class="bi bi-person-badge <?=$faceReady?'text-success':'text-warning'?>"></i><span>Face Recognition</span><strong class="<?=$faceReady?'text-success':'text-warning'?>"><?=$faceReady?'Registered & Verified':'Not Registered'?></strong></div>
        <div><i id="gpsIcon" class="bi bi-geo-alt text-muted"></i><span>GPS Verification</span><strong id="gpsStatus" class="text-muted">Checking browser support…</strong></div>
        <div><i class="bi bi-shield-check text-success"></i><span>Account Status</span><strong class="text-success">Authenticated session</strong></div>
      </div>
      <?php if(!$faceReady):?><a href="face-register.php" class="btn btn-primary btn-sm mt-4">Register face</a><?php endif?>
    </section>
    <section class="profile-card"><p class="eyebrow">SIGNED-IN ACCOUNT</p><dl class="info-list"><div><dt>Name</dt><dd><?=e($me['name']??$u['name'])?></dd></div><div><dt>Role</dt><dd>Student</dd></div></dl><p class="small-muted mb-0">GPS is checked in your browser during attendance verification. Allow precise location when prompted.</p></section>
  </div>
</div>
<script>
(()=>{const status=document.getElementById('gpsStatus'),icon=document.getElementById('gpsIcon');const set=(text,ok)=>{status.textContent=text;status.className=ok?'text-success':'text-warning';icon.className='bi bi-geo-alt '+(ok?'text-success':'text-warning')};if(!navigator.geolocation){set('Not supported by this browser',false);return}navigator.permissions?.query?.({name:'geolocation'}).then(p=>set(p.state==='denied'?'Permission required':'Available for attendance verification',p.state!=='denied')).catch(()=>set('Available for attendance verification',true));if(!navigator.permissions?.query)set('Available for attendance verification',true);})();
</script>
<?php bottom(); ?>
