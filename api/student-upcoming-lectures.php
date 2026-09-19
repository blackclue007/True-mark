<?php
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json');
$u=user(); if (!$u || $u['role']!=='student') { http_response_code(401); exit(json_encode(['ok'=>false,'error'=>'Student authentication is required.'])); }
try {
    $q=db()->prepare('SELECT department,year FROM students WHERE id=?'); $q->execute([$u['id']]); $student=$q->fetch();
    // Upcoming is a manual lifecycle state. Do not hide it because its scheduled time has passed.
    $q=db()->prepare("SELECT id,lecture_name,subject,faculty_name,department,year,lecture_date,start_time,end_time,building,room_number,radius,status FROM lectures WHERE LOWER(TRIM(status))='upcoming' AND LOWER(TRIM(department))=LOWER(TRIM(?)) AND LOWER(TRIM(year))=LOWER(TRIM(?)) ORDER BY lecture_date,start_time");
    $q->execute([$student['department'],$student['year']]); echo json_encode(['ok'=>true,'success'=>true,'lectures'=>$q->fetchAll()]);
} catch (Throwable $error) { error_log('Upcoming lecture query failed: '.$error->getMessage()); http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Database query failed']); }
