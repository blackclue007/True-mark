<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/attendance-analytics.php';
header('Content-Type: application/json'); $u=user(); if (!$u || $u['role']!=='student') { http_response_code(401); exit(json_encode(['ok'=>false,'error'=>'Student authentication is required.'])); }
$summary = student_attendance_analytics((int)$u['id'])['summary'];
echo json_encode(['ok'=>true,'attendance_rate'=>$summary['percentage'],'total_lectures'=>$summary['total'],'present'=>$summary['present'],'absent'=>$summary['absent']]);
