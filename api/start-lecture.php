<?php
require_once __DIR__.'/../includes/bootstrap.php';
$u = require_role('admin', 'faculty', 'super_admin');
check_csrf(); header('Content-Type: application/json'); ensure_lecture_schema();
$data = json_decode(file_get_contents('php://input'), true) ?: [];
$id = (int)($data['lecture_id'] ?? 0);
$lat = filter_var($data['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
$lng = filter_var($data['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
if (!$id || $lat === false || $lng === false) exit(json_encode(['ok'=>false,'error'=>'Faculty GPS location is required to start the lecture.']));
$lecture = lecture_owned_by($id, (int)$u['id']);
if (!$lecture || $lecture['status'] !== 'upcoming') exit(json_encode(['ok'=>false,'error'=>'Only an upcoming lecture can be started.']));
$code = (string)random_int(100000, 999999);
$pdo = db();
try {
    $pdo->beginTransaction();
    $q = $pdo->prepare("UPDATE lectures SET status='live',attendance_code=?,attendance_code_hash=?,code_expires_at=IF(TIMESTAMP(lecture_date,end_time)>NOW(),TIMESTAMP(lecture_date,end_time),DATE_ADD(NOW(),INTERVAL 2 HOUR)),code_expired=0,started_at=NOW(),ended_at=NULL,ended_by=NULL,latitude=?,longitude=? WHERE id=? AND status='upcoming'");
    $q->execute([$code, password_hash($code, PASSWORD_DEFAULT), $lat, $lng, $id]);
    if ($q->rowCount() !== 1) { $pdo->rollBack(); exit(json_encode(['ok'=>false,'error'=>'Lecture state changed. Please refresh and try again.'])); }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Could not start lecture: '.$error->getMessage());
    exit(json_encode(['ok'=>false,'error'=>'Could not start the lecture. Please try again.']));
}
audit(null, $id, 'lecture_started', 'Started by faculty '.$u['id']);
echo json_encode(['ok'=>true,'success'=>true,'status'=>'live','lecture_id'=>$id,'code'=>$code,'attendance_code'=>$code]);
