<?php
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json'); $u=user();
if (!$u || $u['role']!=='student') { http_response_code(401); exit(json_encode(['ok'=>false,'error'=>'Student authentication is required.'])); }
$q=db()->prepare("SELECT l.subject,l.lecture_name,l.faculty_name,a.attendance_time,CASE WHEN a.status='absent' THEN 'absent' ELSE 'present' END AS status FROM attendance a JOIN lectures l ON l.id=a.lecture_id WHERE a.student_id=? ORDER BY a.attendance_time DESC LIMIT 5"); $q->execute([$u['id']]); echo json_encode(['ok'=>true,'attendance'=>$q->fetchAll()]);
