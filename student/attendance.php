<?php
require_once __DIR__.'/../includes/layout.php';
require_role('student');
top('Mark attendance');
?>
<link rel="stylesheet" href="<?=BASE_URL?>/assets/face-unlock.css">
<div class="row justify-content-center"><div class="col-lg-8">
  <div class="card unlock-card p-4 p-md-5">
    <div id="entry">
      <p class="eyebrow mb-2">SECURE CHECK-IN</p>
      <h1 class="page-title">Mark attendance</h1>
      <p class="small-muted">Enter the six-digit code once. Face and location verification continue automatically.</p>
      <ol class="verification-steps" aria-label="Attendance verification steps"><li class="active"><i class="bi bi-key"></i>Code</li><li><i class="bi bi-camera"></i>Face</li><li><i class="bi bi-geo-alt"></i>GPS</li><li><i class="bi bi-check2-circle"></i>Confirmed</li></ol>
      <div class="input-group input-group-lg"><input id="code" inputmode="numeric" maxlength="6" class="form-control" placeholder="000000" aria-label="Six-digit attendance code"><button id="start" class="btn btn-primary">Continue</button></div>
    </div>
    <div id="verify" hidden>
      <ol class="verification-steps" aria-label="Attendance verification steps"><li class="done"><i class="bi bi-key"></i>Code</li><li class="active"><i class="bi bi-camera"></i>Face</li><li><i class="bi bi-geo-alt"></i>GPS</li><li><i class="bi bi-check2-circle"></i>Confirmed</li></ol>
      <div class="unlock-camera"><video id="video" autoplay muted playsinline></video><div id="faceGuide" class="face-guide invalid"><span class="guide-dot"></span></div><div class="scan-line"></div></div>
      <div class="unlock-status mt-4"><span class="unlock-orb"></span><div><p id="status" class="mb-1 fw-semibold">Loading secure face recognition...</p><p id="message" class="small-muted mb-0" aria-live="polite">Preparing camera...</p></div></div>
    </div>
  </div>
</div></div>
<div id="toastHost" class="toast-host" aria-live="polite"></div>
<script>window.attendanceConfig={base:'<?=BASE_URL?>',csrf:'<?=csrf()?>'};</script>
<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.min.js"></script>
<script type="module" src="<?=BASE_URL?>/assets/face-unlock/attendance.js"></script>
<?php bottom(); ?>
