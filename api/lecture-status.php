<?php
require_once __DIR__.'/../includes/bootstrap.php';
$u = require_role('admin', 'faculty', 'super_admin');
header('Content-Type: application/json'); ensure_lecture_schema();
$id = (int)($_GET['lecture_id'] ?? 0);
$lecture = lecture_owned_by($id, (int)$u['id']);
if (!$lecture) { http_response_code(404); exit(json_encode(['ok'=>false,'error'=>'Lecture not found.'])); }
$q = db()->prepare("SELECT COUNT(*) FROM attendance WHERE lecture_id=? AND status='present'"); $q->execute([$id]);
echo json_encode(['ok'=>true,'lecture'=>['id'=>(int)$lecture['id'],'lecture_name'=>$lecture['lecture_name'],'subject'=>$lecture['subject'],'faculty_name'=>$lecture['faculty_name'],'department'=>$lecture['department'],'year'=>$lecture['year'],'status'=>$lecture['status'],'attendance_code'=>$lecture['attendance_code'],'started_at'=>$lecture['started_at'],'ended_at'=>$lecture['ended_at'],'expires_at'=>$lecture['code_expires_at'],'present'=>(int)$q->fetchColumn()]]);
