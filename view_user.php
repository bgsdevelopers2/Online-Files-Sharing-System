<?php
require_once __DIR__ . '/db_connect.php';
require_admin(false);

$viewId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($viewId <= 0) {
    http_response_code(400);
    echo '<div class="alert alert-danger mb-0">Invalid user ID.</div>';
    exit;
}

$typeArr = array(1 => 'Admin', 2 => 'User');
$user = $db->fetchOne(
    "SELECT id, firstname, lastname, middlename, contact, address, email, type, avatar,
            TRIM(lastname || ', ' || firstname || CASE WHEN middlename != '' THEN ' ' || middlename ELSE '' END) AS name
     FROM users
     WHERE id = ?
     LIMIT 1",
    array($viewId)
);

if (!$user) {
    http_response_code(404);
    echo '<div class="alert alert-warning mb-0">User not found.</div>';
    exit;
}

$avatar = safe_upload_filename((string) $user['avatar']);
$hasAvatar = ($avatar !== '' && resolve_upload_file($avatar) !== null);
$initials = strtoupper(substr((string) $user['firstname'], 0, 1) . substr((string) $user['lastname'], 0, 1));
$roleLabel = isset($typeArr[(int) $user['type']]) ? $typeArr[(int) $user['type']] : 'User';
?>
<div class="container-fluid">
  <div class="card card-widget widget-user shadow">
    <div class="widget-user-header bg-dark">
      <h3 class="widget-user-username"><?php echo e(ucwords((string) $user['name'])); ?></h3>
      <h5 class="widget-user-desc"><?php echo e((string) $user['email']); ?></h5>
    </div>
    <div class="widget-user-image">
      <?php if (!$hasAvatar): ?>
        <span class="brand-image img-circle elevation-2 d-flex justify-content-center align-items-center bg-primary text-white font-weight-500" style="width: 90px; height: 90px;">
          <h4 class="mb-0"><?php echo e($initials !== '' ? $initials : 'U'); ?></h4>
        </span>
      <?php else: ?>
        <img class="img-circle elevation-2" src="assets/uploads/<?php echo e(rawurlencode($avatar)); ?>" style="width: 90px; height: 90px; object-fit: cover;" alt="User Avatar">
      <?php endif; ?>
    </div>
    <div class="card-footer">
      <div class="container-fluid">
        <dl>
          <dt>Contact</dt>
          <dd><?php echo e((string) $user['contact']); ?></dd>
        </dl>
        <dl>
          <dt>Address</dt>
          <dd><?php echo e((string) $user['address']); ?></dd>
        </dl>
        <dl class="mb-0">
          <dt>User Type</dt>
          <dd><?php echo e($roleLabel); ?></dd>
        </dl>
      </div>
    </div>
  </div>
</div>
<div class="modal-footer display p-0 m-0 pt-2">
  <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
</div>
<style>
  #uni_modal .modal-footer {
    display: none;
  }
  #uni_modal .modal-footer.display {
    display: flex;
  }
</style>
