<?php
require_once __DIR__ . '/db_connect.php';
require_login(false);

if (is_admin()):
    $totalUsers = (int) $db->scalar('SELECT COUNT(*) FROM users WHERE type = 2', array(), 0);
    $totalDocs = (int) $db->scalar('SELECT COUNT(*) FROM documents', array(), 0);
    $myDocs = (int) $db->scalar('SELECT COUNT(*) FROM documents WHERE user_id = ?', array(current_user_id()), 0);
?>
<div class="row">
  <div class="col-12 col-sm-6 col-md-4">
    <div class="info-box">
      <span class="info-box-icon bg-info elevation-1"><i class="fas fa-users"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Total Users</span>
        <span class="info-box-number"><?php echo $totalUsers; ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-md-4">
    <div class="info-box">
      <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-folder"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Total Documents</span>
        <span class="info-box-number"><?php echo $totalDocs; ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-md-4">
    <div class="info-box">
      <span class="info-box-icon bg-success elevation-1"><i class="fas fa-file-alt"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">My Documents</span>
        <span class="info-box-number"><?php echo $myDocs; ?></span>
      </div>
    </div>
  </div>
</div>
<?php else:
    $myDocs = (int) $db->scalar('SELECT COUNT(*) FROM documents WHERE user_id = ?', array(current_user_id()), 0);
    $welcomeName = isset($_SESSION['login_name']) ? (string) $_SESSION['login_name'] : 'User';
?>
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-body">
        Welcome, <b><?php echo e($welcomeName); ?></b>!
      </div>
    </div>
  </div>
</div>
<div class="row">
  <div class="col-12 col-sm-6 col-md-4">
    <div class="info-box">
      <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-folder"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Total Documents</span>
        <span class="info-box-number"><?php echo $myDocs; ?></span>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
