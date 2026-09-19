<?php
require_once __DIR__.'/../includes/layout.php';
$u = require_role('student');
$rows = []; $error = '';
try {
    $rows = db()->query("SELECT id,lecture_name,subject,department,year,status,attendance_code,started_at,ended_at FROM lectures WHERE LOWER(TRIM(status))='live' ORDER BY started_at DESC,id DESC")->fetchAll();
} catch (Throwable $exception) { $error = $exception->getMessage(); }
top('Live lecture diagnostic');
?>
<div class="card p-4"><p class="text-primary fw-bold mb-1">TEMPORARY DIAGNOSTIC</p><h1 class="page-title">Live lectures found: <?=count($rows)?></h1><p class="small-muted">Database: <?=e(DB_HOST)?> / <?=e(DB_NAME)?>. This page uses the same application connection as both portals.</p><?php if($error):?><div class="alert alert-danger">Database query failed. Check the server log.</div><?php endif?><?php foreach($rows as $row):?><div class="border rounded p-3 mb-3"><strong>Lecture ID: <?=e($row['id'])?> — <?=e($row['lecture_name'])?></strong><div>Subject: <?=e($row['subject'])?> · Department: <?=e($row['department'])?> · Year: <?=e($row['year'])?></div><div>Status: <?=e($row['status'])?> · Code: <?=e($row['attendance_code'])?></div><div class="small-muted">Started: <?=e($row['started_at'])?> · Ended: <?=e($row['ended_at'])?></div></div><?php endforeach?><?php if(!$rows && !$error):?><p class="text-muted">No records have status <code>live</code>.</p><?php endif?></div>
<?php bottom(); ?>
