<?php
require_once __DIR__.'/../includes/bootstrap.php';
$u = require_role('admin', 'faculty', 'super_admin');
header('Content-Type: application/json'); ensure_lecture_schema();
$lectureId = (int)($_GET['lecture_id'] ?? 0);
if ($lectureId < 1) { http_response_code(422); exit(json_encode(['ok'=>false,'success'=>false,'error'=>'A valid lecture ID is required.'])); }
$lecture = can_manage_lecture($u, $lectureId);
if (!$lecture) { http_response_code(404); exit(json_encode(['ok'=>false,'success'=>false,'error'=>'Lecture not found.'])); }
$q = db()->prepare("SELECT s.id AS student_id,s.roll_no,s.prn,s.name,s.department,s.year,a.attendance_time,a.face_confidence,a.distance AS gps_distance,a.attendance_method,CASE WHEN a.id IS NULL OR a.status='absent' THEN 'ABSENT' ELSE 'PRESENT' END AS status FROM students s LEFT JOIN attendance a ON a.student_id=s.id AND a.lecture_id=? WHERE s.department=? AND s.year=? ORDER BY CAST(s.roll_no AS UNSIGNED) ASC,s.roll_no ASC");
$q->execute([$lectureId, $lecture['department'], $lecture['year']]);
$students = $q->fetchAll();
$present = count(array_filter($students, fn(array $student): bool => $student['status'] === 'PRESENT'));
$total = count($students); $absent = $total - $present;
echo json_encode(['ok'=>true,'success'=>true,'lecture'=>['id'=>(int)$lecture['id'],'name'=>$lecture['lecture_name'],'subject'=>$lecture['subject'],'date'=>$lecture['lecture_date'],'start_time'=>$lecture['start_time'],'end_time'=>$lecture['end_time'],'faculty'=>$lecture['faculty_name'],'department'=>$lecture['department'],'year'=>$lecture['year'],'status'=>strtoupper($lecture['status'])],'summary'=>['total'=>$total,'present'=>$present,'absent'=>$absent,'percentage'=>$total ? round($present / $total * 100, 2) : 0],'students'=>$students]);
