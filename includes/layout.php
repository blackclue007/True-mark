<?php
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/brand.php';

function student_sidebar(array $u): void {
    $current=basename($_SERVER['PHP_SELF']??'');
    $items=[['dashboard.php','grid-1x2','Dashboard'],['attendance-history.php','clipboard2-check','Attendance'],['lectures.php','calendar3','Lectures'],['analytics.php','bar-chart','Analytics'],['profile.php','person','Profile']];
    ?>
<aside class="student-sidebar" aria-label="Student navigation">
  <?=truemark_brand('sidebar-brand',BASE_URL.'/student/dashboard.php','Student Portal')?>
  <nav class="sidebar-nav"><?php foreach($items as [$file,$icon,$label]):$active=$current===$file||($file==='profile.php'&&in_array($current,['security.php','face-register.php'],true));?>
    <a class="<?=$active?'active':''?>" href="<?=BASE_URL?>/student/<?=$file?>"><i class="bi bi-<?=$icon?>"></i><?=e($label)?></a>
  <?php endforeach?></nav>
  <div class="sidebar-user"><i class="bi bi-person-circle"></i><div><strong><?=e($u['name'])?></strong><span>Student</span><a href="<?=BASE_URL?>/logout.php"><i class="bi bi-box-arrow-right"></i> Sign out</a></div></div>
</aside>
<?php }

function admin_sidebar(array $u): void {
    $current=basename($_SERVER['PHP_SELF']??'');$faculty=$u['role']==='faculty';$prefix=$faculty?'faculty':'admin';
    $items=$faculty?[['dashboard.php','grid-1x2','Dashboard'],['lectures.php','calendar3','My Lectures'],['attendance.php','clipboard2-check','Attendance'],['students.php','people','My Students'],['analytics.php','bar-chart','Analytics'],['reports.php','file-earmark-text','Reports'],['profile.php','person','Profile']]:[['dashboard.php','grid-1x2','Dashboard'],['lectures.php','calendar3','Lectures'],['students.php','people','Students'],['faculty.php','person-workspace','Faculty'],['attendance.php','clipboard2-check','Attendance'],['analytics.php','bar-chart','Analytics'],['reports.php','file-earmark-text','Reports'],['profile.php','person','Profile'],['settings.php','gear','Settings']];
    ?>
<aside class="admin-sidebar" aria-label="<?=$faculty?'Faculty':'Administrator'?> navigation">
  <?=truemark_brand('admin-brand',BASE_URL.'/'.$prefix.'/dashboard.php',$faculty?'Faculty Portal':'Admin Control Centre')?>
  <nav class="admin-nav"><?php foreach($items as [$file,$icon,$label]):?><a class="<?=$current===$file?'active':''?>" href="<?=BASE_URL?>/<?=$prefix?>/<?=$file?>"><i class="bi bi-<?=$icon?>"></i><?=e($label)?></a><?php endforeach?></nav>
  <div class="admin-user"><i class="bi bi-person-circle"></i><div><strong><?=e($u['name'])?></strong><span><?=$faculty?'Faculty':'Administrator'?></span><a href="<?=BASE_URL?>/logout.php"><i class="bi bi-box-arrow-right"></i> Sign out</a></div></div>
</aside>
<?php }

function top(string $title,bool $app=false):void{$u=user();$student=$u&&$u['role']==='student';$admin=$u&&!$student;$faculty=$u&&$u['role']==='faculty';?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> · TRUE MARK</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?=BASE_URL?>/assets/app.css?v=20260831.1" rel="stylesheet"><?php if($student):?><link href="<?=BASE_URL?>/assets/student-portal.css?v=20260823.3" rel="stylesheet"><?php endif?><?php if($admin):?><link href="<?=BASE_URL?>/assets/admin-portal.css?v=20260823.3" rel="stylesheet"><?php endif?></head>
<body class="<?=$student?'student-portal-body':($admin?'admin-portal-body':'public-body')?>"><?php if($student):?>
<div class="student-mobile-bar"><?=truemark_brand('sidebar-brand',BASE_URL.'/student/dashboard.php')?><button id="studentMenuToggle" class="btn btn-sm btn-outline-light" type="button" data-bs-toggle="offcanvas" data-bs-target="#studentMenu" aria-controls="studentMenu" aria-label="Open student menu"><i class="bi bi-list"></i></button></div>
<div class="offcanvas offcanvas-start student-offcanvas" tabindex="-1" id="studentMenu"><?php student_sidebar($u)?></div><?php student_sidebar($u)?><main class="student-main container-fluid py-4 py-lg-5">
<?php elseif($admin):?>
<div class="admin-mobile-bar"><?=truemark_brand('admin-brand',BASE_URL.'/'.($faculty?'faculty':'admin').'/dashboard.php')?><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMenu" aria-label="Open menu"><i class="bi bi-list"></i></button></div><div class="offcanvas offcanvas-start admin-offcanvas" tabindex="-1" id="adminMenu"><?php admin_sidebar($u)?></div><?php admin_sidebar($u)?><main class="admin-main"><header class="admin-topbar"><div><p class="admin-kicker"><?=$faculty?'FACULTY PORTAL':'TRUEMARK CONTROL CENTRE'?></p><h1><?=e($title)?></h1></div><div class="admin-top-actions"><div class="admin-search"><i class="bi bi-search"></i><input aria-label="Search" placeholder="Search students, lectures..."></div><button class="btn btn-light btn-icon" aria-label="Notifications"><i class="bi bi-bell"></i></button><span class="admin-avatar"><?=e(strtoupper(substr($u['name'],0,1)))?></span></div></header><div class="admin-content">
<?php else:?><nav class="public-nav"><div class="public-nav__inner"><?=truemark_brand('public-brand',BASE_URL.'/')?><div class="public-nav__links"><a href="<?=BASE_URL?>/">Home</a><a href="<?=BASE_URL?>/register.php">Student account</a></div><a class="btn btn-outline-primary public-nav__action" href="<?=BASE_URL?>/login.php">Sign in</a></div></nav><main class="public-main"><?php endif?>
<?php }
function bottom():void{$u=user();if($u&&$u['role']!=='student')echo '</div>';?>
<?php if(!$u):?><footer class="public-footer"><span>© <?=date('Y')?> TrueMark</span><span>Secure, verified attendance</span></footer><?php endif?></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
<?php }
