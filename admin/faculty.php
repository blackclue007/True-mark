<?php
require_once __DIR__.'/../includes/layout.php';
require_once __DIR__.'/../includes/mailer.php';
$u=require_admin(); ensure_admin_schema();
$error=''; $notice=''; $noticeType='success';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $action=$_POST['action']??'';
    if ($action==='create') {
        $name=trim($_POST['name']??''); $facultyId=trim($_POST['faculty_id']??''); $email=strtolower(trim($_POST['email']??'')); $department=trim($_POST['department']??''); $phone=trim($_POST['phone']??'');
        if ($name===''||$facultyId===''||$department==='') $error='Name, faculty ID, and department are required.';
        elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Enter a valid faculty email address.';
        else {
            $temporaryPassword=bin2hex(random_bytes(6)).'A!';
            try {
                $q=db()->prepare("INSERT INTO admins(name,faculty_id,email,department,phone,password,role,status,password_change_required) VALUES(?,?,?,?,?,?,'faculty','active',1)");
                $q->execute([$name,$facultyId,$email,$department,$phone?:null,password_hash($temporaryPassword,PASSWORD_DEFAULT)]);
                [$sent,$mailMessage]=send_faculty_welcome_email($name,$email,$temporaryPassword);
                $notice=$sent?'Faculty account created and login credentials sent successfully.':'Faculty account created, but the welcome email could not be sent. Please check SMTP configuration.';
                if (!$sent && str_starts_with($mailMessage,'SMTP is not configured.')) $notice.=' '.$mailMessage;
                $noticeType=$sent?'success':'warning';
            } catch (PDOException $exception) { $error=str_contains(strtolower($exception->getMessage()),'faculty_id')?'That faculty ID is already registered.':'That email address is already registered.'; }
        }
    } elseif ($action==='toggle') {
        $q=db()->prepare("UPDATE admins SET status=IF(status='active','inactive','active') WHERE id=? AND role='faculty'"); $q->execute([(int)($_POST['faculty_id']??0)]);
        $notice=$q->rowCount()?'Faculty account status updated.':'Faculty account not found.';
    }
}
$term=trim($_GET['q']??''); $sql="SELECT a.id,a.faculty_id,a.name,a.email,a.department,a.status,a.created_at,COUNT(DISTINCT l.id) lectures FROM admins a LEFT JOIN lectures l ON l.admin_id=a.id WHERE a.role='faculty'"; $params=[];
if ($term!=='') { $sql.=' AND (a.name LIKE ? OR a.email LIKE ? OR a.faculty_id LIKE ? OR a.department LIKE ?)'; $params=array_fill(0,4,'%'.$term.'%'); }
$sql.=' GROUP BY a.id ORDER BY a.name'; $q=db()->prepare($sql); $q->execute($params); $rows=$q->fetchAll();
top('Faculty Management');
?>
<div class="admin-page-header"><div><h2>Faculty Management</h2><p>Create faculty accounts and manage their access.</p></div><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createFaculty"><i class="bi bi-person-plus me-1"></i>Create Faculty Account</button></div>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif?><?php if($notice):?><div class="alert alert-<?=e($noticeType)?>"><?=e($notice)?></div><?php endif?>
<form class="admin-panel mb-3" method="get"><div class="d-flex gap-2"><input class="form-control" name="q" value="<?=e($term)?>" placeholder="Search faculty, email, ID, or department"><button class="btn btn-primary">Search</button></div></form>
<div class="admin-table-card"><div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Email</th><th>Faculty ID</th><th>Department</th><th>Lectures</th><th>Status</th><th>Created</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><strong><?=e($row['name'])?></strong></td><td><?=e($row['email'])?></td><td><?=e($row['faculty_id']?:'—')?></td><td><?=e($row['department']?:'—')?></td><td><?=e((string)$row['lectures'])?></td><td><span class="admin-status <?=$row['status']==='active'?'live':'ended'?>"><?=e(strtoupper($row['status']))?></span></td><td><?=e(date('d M Y',strtotime($row['created_at'])))?></td><td><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="faculty_id" value="<?=e((string)$row['id'])?>"><button class="btn btn-sm btn-outline-primary"><?=$row['status']==='active'?'Deactivate':'Activate'?></button></form></td></tr><?php endforeach;if(!$rows):?><tr><td colspan="8" class="admin-empty">No faculty accounts found.</td></tr><?php endif?></tbody></table></div></div>
<div class="modal fade" id="createFaculty" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content lecture-modal"><form method="post"><div class="modal-header"><h3 class="mb-0">Create Faculty Account</h3><button class="btn-close" type="button" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="create"><p class="small-muted">A strong temporary password is generated automatically, stored only as a hash, and sent using the configured SMTP service.</p><div class="admin-form-grid"><label class="form-label">Full name<input class="form-control mt-1" required name="name"></label><label class="form-label">Faculty / Employee ID<input class="form-control mt-1" required name="faculty_id"></label><label class="form-label">Email<input class="form-control mt-1" required type="email" name="email"></label><label class="form-label">Department<input class="form-control mt-1" required name="department"></label><label class="form-label">Phone number <span class="small-muted">(optional)</span><input class="form-control mt-1" name="phone"></label></div></div><div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create and email credentials</button></div></form></div></div></div>
<?php bottom(); ?>
