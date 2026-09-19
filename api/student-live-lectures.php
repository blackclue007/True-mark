<?php
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json');
$u = user();
if (!$u || $u['role'] !== 'student') {
    http_response_code(401);
    exit(json_encode(['ok'=>false,'success'=>false,'error'=>'Student authentication is required.']));
}

error_log('STUDENT LIVE LECTURE API CALLED; student session ID: '.$u['id'].'; DB_HOST='.DB_HOST.'; DB_NAME='.DB_NAME.'; DB_USER='.DB_USER);
try {
    $studentQuery = db()->prepare('SELECT id,department,year FROM students WHERE id=? LIMIT 1');
    $studentQuery->execute([$u['id']]);
    $student = $studentQuery->fetch();
    if (!$student) throw new RuntimeException('Student record not found for session.');
    // Deliberate diagnostic baseline: the student portal must first prove it can render
    // the same live records the faculty portal reads. Eligibility filtering is not applied here.
    $q = db()->prepare("SELECT l.id,l.lecture_name,l.subject,l.faculty_name,l.department,l.year,l.lecture_date,l.start_time,l.end_time,l.building,l.room_number AS room,l.radius,l.status,l.started_at, EXISTS(SELECT 1 FROM attendance a WHERE a.lecture_id=l.id AND a.student_id=? AND a.status IN ('present','manual')) AS attendance_marked FROM lectures l WHERE LOWER(TRIM(l.status))='live' AND LOWER(TRIM(l.department))=LOWER(TRIM(?)) AND LOWER(TRIM(l.year))=LOWER(TRIM(?)) ORDER BY l.started_at DESC,l.start_time ASC");
    $q->execute([$u['id'], $student['department'], $student['year']]);
    $lectures = $q->fetchAll();
    foreach ($lectures as &$lecture) {
        $lecture['attendance_marked'] = (bool)$lecture['attendance_marked'];
        $lecture['attendance_available'] = !$lecture['attendance_marked'];
    }
    unset($lecture);
    error_log('Student live lecture SQL result count: '.count($lectures));
    echo json_encode(['ok'=>true,'success'=>true,'student'=>['id'=>(int)$student['id'],'department'=>$student['department'],'year'=>$student['year']],'lectures'=>$lectures]);
} catch (Throwable $error) {
    error_log('Student live lecture query failed: '.$error->getMessage());
    http_response_code(500);
    echo json_encode(['ok'=>false,'success'=>false,'error'=>'Database query failed']);
}
