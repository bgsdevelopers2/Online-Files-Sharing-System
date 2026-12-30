<?php
$first = isset($_SESSION['login_firstname']) ? (string) $_SESSION['login_firstname'] : '';
$last = isset($_SESSION['login_lastname']) ? (string) $_SESSION['login_lastname'] : '';
$avatar = isset($_SESSION['login_avatar']) ? safe_upload_filename((string) $_SESSION['login_avatar']) : '';
$avatarExists = ($avatar !== '' && resolve_upload_file($avatar) !== null);
$initials = strtoupper(substr($first, 0, 1) . substr($last, 0, 1));
$activePage = isset($resolvedPage) ? $resolvedPage : 'home';
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <div class="dropdown">
    <a href="javascript:void(0)" class="brand-link dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
      <?php if (!$avatarExists): ?>
        <span class="brand-image img-circle elevation-3 d-flex justify-content-center align-items-center bg-primary text-white font-weight-500" style="width: 38px; height: 38px;">
          <?php echo e($initials !== '' ? $initials : 'U'); ?>
        </span>
      <?php else: ?>
        <span class="image">
          <img src="assets/uploads/<?php echo e(rawurlencode($avatar)); ?>" style="width: 38px; height: 38px; object-fit: cover;" class="img-circle elevation-2" alt="User Image">
        </span>
      <?php endif; ?>
      <span class="brand-text font-weight-light"><?php echo e(ucwords(trim($first . ' ' . $last))); ?></span>
    </a>
    <div class="dropdown-menu">
      <a class="dropdown-item manage_account" href="javascript:void(0)" data-id="<?php echo (int) current_user_id(); ?>">Manage Account</a>
      <div class="dropdown-divider"></div>
      <a class="dropdown-item" href="ajax.php?action=logout">Logout</a>
    </div>
  </div>
  <div class="sidebar">
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column nav-flat" data-widget="treeview" role="menu" data-accordion="false">
        <li class="nav-item">
          <a href="./index.php?page=home" class="nav-link nav-home">
            <i class="nav-icon fas fa-tachometer-alt"></i>
            <p>Dashboard</p>
          </a>
        </li>
        <?php if (is_admin()): ?>
        <li class="nav-item">
          <a href="#" class="nav-link nav-edit_user">
            <i class="nav-icon fas fa-users"></i>
            <p>
              Users
              <i class="right fas fa-angle-left"></i>
            </p>
          </a>
          <ul class="nav nav-treeview">
            <li class="nav-item">
              <a href="./index.php?page=new_user" class="nav-link nav-new_user tree-item">
                <i class="fas fa-angle-right nav-icon"></i>
                <p>Add New</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="./index.php?page=user_list" class="nav-link nav-user_list tree-item">
                <i class="fas fa-angle-right nav-icon"></i>
                <p>List</p>
              </a>
            </li>
          </ul>
        </li>
        <?php endif; ?>
        <li class="nav-item">
          <a href="#" class="nav-link nav-is-tree nav-edit_document nav-view_document">
            <i class="nav-icon fa fa-folder-open"></i>
            <p>
              Documents
              <i class="right fas fa-angle-left"></i>
            </p>
          </a>
          <ul class="nav nav-treeview">
            <li class="nav-item">
              <a href="./index.php?page=new_document" class="nav-link nav-new_document tree-item">
                <i class="fas fa-angle-right nav-icon"></i>
                <p>Add New</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="./index.php?page=document_list" class="nav-link nav-document_list tree-item">
                <i class="fas fa-angle-right nav-icon"></i>
                <p>List</p>
              </a>
            </li>
          </ul>
        </li>
      </ul>
    </nav>
  </div>
</aside>
<script>
  $(document).ready(function() {
    var page = <?php echo json_encode($activePage); ?>;
    var $link = $('.nav-link.nav-' + page);
    if ($link.length > 0) {
      $link.addClass('active');
      if ($link.hasClass('tree-item')) {
        $link.closest('.nav-treeview').siblings('a').addClass('active');
        $link.closest('.nav-treeview').parent().addClass('menu-open');
      }
      if ($link.hasClass('nav-is-tree')) {
        $link.parent().addClass('menu-open');
      }
    }
    $('.manage_account').on('click', function() {
      uni_modal('Manage Account', 'manage_user.php?id=' + encodeURIComponent($(this).attr('data-id')));
    });
  });
</script>
