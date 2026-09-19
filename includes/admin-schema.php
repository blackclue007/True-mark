<?php
declare(strict_types=1);
function ensure_admin_schema(): void {
    static $ready = false;if ($ready) return;$pdo = db();
    $adminFields = $pdo->query('SHOW COLUMNS FROM admins')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('faculty_id',$adminFields,true)) $pdo->exec('ALTER TABLE admins ADD COLUMN faculty_id VARCHAR(60) NULL UNIQUE AFTER name');
    if (!in_array('department',$adminFields,true)) $pdo->exec('ALTER TABLE admins ADD COLUMN department VARCHAR(100) NULL AFTER email');
    if (!in_array('phone',$adminFields,true)) $pdo->exec('ALTER TABLE admins ADD COLUMN phone VARCHAR(30) NULL AFTER department');
    if (!in_array('status',$adminFields,true)) $pdo->exec("ALTER TABLE admins ADD COLUMN status ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER role");
    if (!in_array('password_change_required',$adminFields,true)) $pdo->exec('ALTER TABLE admins ADD COLUMN password_change_required TINYINT(1) NOT NULL DEFAULT 0 AFTER status');
    $attendanceFields = $pdo->query('SHOW COLUMNS FROM attendance')->fetchAll(PDO::FETCH_COLUMN);
    $status = $pdo->query("SHOW COLUMNS FROM attendance LIKE 'status'")->fetch();
    if ($status && !str_contains(strtolower((string)$status['Type']),"'absent'")) $pdo->exec("ALTER TABLE attendance MODIFY COLUMN status ENUM('present','absent','manual') NOT NULL DEFAULT 'present'");
    if (!in_array('attendance_method',$attendanceFields,true)) $pdo->exec("ALTER TABLE attendance ADD COLUMN attendance_method ENUM('face','manual') NOT NULL DEFAULT 'face' AFTER status");
    if (!in_array('manual_reason',$attendanceFields,true)) $pdo->exec('ALTER TABLE attendance ADD COLUMN manual_reason VARCHAR(255) NULL AFTER attendance_method');
    if (!in_array('modified_by',$attendanceFields,true)) $pdo->exec('ALTER TABLE attendance ADD COLUMN modified_by INT NULL AFTER manual_reason');
    if (!in_array('modified_at',$attendanceFields,true)) $pdo->exec('ALTER TABLE attendance ADD COLUMN modified_at DATETIME NULL AFTER modified_by');
    $pdo->exec("UPDATE attendance SET attendance_method='manual' WHERE status='manual'");$ready=true;
}
function can_manage_lecture(array $user,int $lectureId): ?array {ensure_lecture_schema();$q=db()->prepare('SELECT * FROM lectures WHERE id=? LIMIT 1');$q->execute([$lectureId]);$lecture=$q->fetch();if(!$lecture)return null;return $user['role']==='super_admin'||(int)$lecture['admin_id']===(int)$user['id']?$lecture:null;}
