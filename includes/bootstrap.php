<?php
declare(strict_types=1);
require_once __DIR__.'/db.php';
require_once __DIR__.'/face-schema.php';
require_once __DIR__.'/lecture-schema.php';
require_once __DIR__.'/admin-schema.php';
ini_set('session.use_strict_mode','1'); session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')]); session_start();
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { http_response_code(419); exit('Invalid request token.'); } }
function redirect(string $path): never { header('Location: '.BASE_URL.$path); exit; }
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_role(string ...$roles): array { $u=user(); if (!$u || !in_array($u['role'],$roles,true)) redirect('/login.php'); $path=str_replace('\\','/',$_SERVER['SCRIPT_NAME']??'');$base=str_replace('\\','/',BASE_URL);if(str_starts_with($path,$base))$path=substr($path,strlen($base));if($u['role']==='faculty'&&str_starts_with($path,'/admin/'))redirect('/faculty/dashboard.php');if($u['role']==='faculty'&&!empty($u['password_change_required'])&&$path!=='/faculty/profile.php')redirect('/faculty/profile.php?temporary=1');return $u; }
function require_admin(): array { return require_role('super_admin'); }
function require_faculty(): array { return require_role('faculty'); }
function login(array $u): void { session_regenerate_id(true); $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role'],'password_change_required'=>(bool)($u['password_change_required']??false)]; }
function distance_m(float $a,float $b,float $c,float $d): float { $r=6371000; $x=deg2rad($c-$a); $y=deg2rad($d-$b); $h=sin($x/2)**2+cos(deg2rad($a))*cos(deg2rad($c))*sin($y/2)**2; return 2*$r*atan2(sqrt($h),sqrt(1-$h)); }
function audit(?int $studentId, ?int $lectureId, string $event, string $reason=''): void { $s=db()->prepare('INSERT INTO audit_logs(student_id,lecture_id,event,reason,ip_address,user_agent) VALUES (?,?,?,?,?,?)'); $s->execute([$studentId,$lectureId,$event,$reason,$_SERVER['REMOTE_ADDR']??'',substr($_SERVER['HTTP_USER_AGENT']??'',0,255)]); }
