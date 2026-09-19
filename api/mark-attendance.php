<?php
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json');
$u = user();
if (!$u || $u['role'] !== 'student') { http_response_code(401); exit(json_encode(['ok'=>false,'success'=>false,'message'=>'Student authentication is required.'])); }
if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { http_response_code(419); exit(json_encode(['ok'=>false,'success'=>false,'message'=>'Your session has expired. Please reload and try again.'])); }
ensure_face_schema();
ensure_lecture_schema();
$data = json_decode(file_get_contents('php://input'), true);
$fail = static function (string $message, array $extra = []): never { exit(json_encode(['ok'=>false,'success'=>false,'message'=>$message,'error'=>$message] + $extra)); };
$lectureId = (int)($data['lecture_id'] ?? 0);
$lat = filter_var($data['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
$lng = filter_var($data['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
$live = $data['live_descriptor'] ?? null;
if ($lat === false || $lng === false) {
    audit($u['id'],$lectureId ?: null,'attendance_rejected','Missing or invalid GPS coordinates');
    $fail('GPS verification data is invalid. Please allow precise location and try again.');
}
if (!valid_face_descriptor($live)) {
    audit($u['id'],$lectureId ?: null,'attendance_rejected','Live descriptor missing or invalid length');
    $fail('Live face descriptor is invalid. Please verify your face again.');
}
$q = db()->prepare("SELECT l.*,s.face_registered FROM lectures l JOIN students s ON s.id=? WHERE l.id=? AND l.status='live' AND l.code_expired=0 AND l.code_expires_at>NOW()");
$q->execute([$u['id'],$lectureId]);
$lecture = $q->fetch();
if (!$lecture || !$lecture['face_registered']) {
    audit($u['id'],$lectureId,'attendance_rejected','Invalid lecture or face not registered');
    $fail('Lecture has already ended or attendance is unavailable.');
}
$q = db()->prepare('SELECT descriptor FROM face_data WHERE student_id=?');
$q->execute([$u['id']]);
$stored = json_decode((string)$q->fetchColumn(), true);
if (!valid_face_descriptor($stored)) $fail('Face not registered. Please register your face again.');
$faceDistance = face_distance($stored,$live);
$confidence = max(0,(1-$faceDistance)*100);
error_log(sprintf('Face verification student=%d stored_length=%d live_length=%d distance=%.6f confidence=%.2f matched=%s', $u['id'], count($stored), count($live), $faceDistance, $confidence, $faceDistance <= FACE_THRESHOLD ? 'true' : 'false'));
if ($faceDistance > FACE_THRESHOLD) {
    audit($u['id'],$lectureId,'face_not_recognized','Distance: '.round($faceDistance,6));
    $fail('Face Not Recognized.');
}
$locationDistance = distance_m((float)$lecture['latitude'],(float)$lecture['longitude'],$lat,$lng);
if ($locationDistance > (float)$lecture['radius']) {
    audit($u['id'],$lectureId,'outside_radius','Distance: '.round($locationDistance));
    $fail('You are outside the attendance area ('.round($locationDistance).' m away).');
}
try {
    $q = db()->prepare('INSERT INTO attendance (lecture_id,student_id,latitude,longitude,distance,face_score,face_distance,face_confidence) VALUES (?,?,?,?,?,?,?,?)');
    $q->execute([$lectureId,$u['id'],$lat,$lng,$locationDistance,$confidence,$faceDistance,$confidence]);
    $attendanceId = (int)db()->lastInsertId();
    db()->prepare('INSERT INTO notifications(student_id,title,message) VALUES(?,?,?)')->execute([$u['id'],'Attendance marked','Your attendance was recorded for '.$lecture['subject'].'.']);
    audit($u['id'],$lectureId,'attendance_marked','Face distance: '.round($faceDistance,6));
    echo json_encode(['ok'=>true,'success'=>true,'attendance_marked'=>true,'message'=>'Attendance registered successfully','lecture_id'=>$lectureId,'attendance_id'=>$attendanceId,'lecture_name'=>$lecture['lecture_name'],'subject'=>$lecture['subject'],'lecture_date'=>$lecture['lecture_date'],'start_time'=>$lecture['start_time'],'distance'=>$faceDistance,'confidence'=>$confidence]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') { audit($u['id'],$lectureId,'duplicate'); $fail('Attendance already registered.', ['already_marked'=>true]); }
    error_log('Attendance insert failed: '.$e->getMessage()); $fail('Unable to register attendance.');
}
