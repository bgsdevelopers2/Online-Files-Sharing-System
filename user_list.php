<?php
require_once __DIR__ . '/db_connect.php';
require_admin(false);

$typeLabels = array(1 => 'Admin', 2 => 'User');
$rows = $db->fetchAll(
    "SELECT id, firstname, lastname, middlename, contact, email, type,
            TRIM(lastname || ', ' || firstname || CASE WHEN middlename != '' THEN ' ' || middlename ELSE '' END) AS name
     FROM users
     ORDER BY LOWER(lastname) ASC, LOWER(firstname) ASC"
);
?>
<div class="col-lg-12">
  <div class="card card-outline card-success">
    <div class="card-header">
      <div class="card-tools">
        <a class="btn btn-block btn-sm btn-default btn-flat border-primary" href="./index.php?page=new_user">
          <i class="fa fa-plus"></i> Add New User
        </a>
      </div>
    </div>
    <div class="card-body table-responsive">
      <table class="table table-hover table-bordered" id="list">
        <thead>
          <tr>
            <th class="text-center">#</th>
            <th>Name</th>
            <th>Contact #</th>
            <th>Role</th>
            <th>Email</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php $i = 1; foreach ($rows as $row):
              $roleLabel = isset($typeLabels[(int) $row['type']]) ? $typeLabels[(int) $row['type']] : 'User';
          ?>
          <tr>
            <th class="text-center"><?php echo $i++; ?></th>
            <td><b><?php echo e(ucwords((string) $row['name'])); ?></b></td>
            <td><?php echo e((string) $row['contact']); ?></td>
            <td><?php echo e($roleLabel); ?></td>
            <td><?php echo e((string) $row['email']); ?></td>
            <td class="text-center">
              <button type="button" class="btn btn-default btn-sm btn-flat border-info text-info dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                Action
              </button>
              <div class="dropdown-menu">
                <a class="dropdown-item view_user" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>">View</a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="./index.php?page=edit_user&id=<?php echo (int) $row['id']; ?>">Edit</a>
                <?php if ((int) $row['id'] !== current_user_id()): ?>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item delete_user" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>">Delete</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script>
  $(document).ready(function() {
    $('#list').DataTable();
    $(document).on('click', '.view_user', function() {
      var id = parseInt($(this).attr('data-id'), 10);
      uni_modal('<i class="fa fa-id-card"></i> User Details', 'view_user.php?id=' + id);
    });
    $(document).on('click', '.delete_user', function() {
      var id = parseInt($(this).attr('data-id'), 10);
      _conf('Are you sure you want to delete this user and their documents?', 'delete_user', [id]);
    });
  });

  function delete_user(id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_user',
      method: 'POST',
      data: { id: id, csrf_token: getCsrfToken() },
      error: function() {
        end_load();
        alert_toast('Failed to delete user.', 'error');
      },
      success: function(resp) {
        if (String(resp).trim() === '1') {
          alert_toast('User successfully deleted.', 'success');
          setTimeout(function() {
            location.reload();
          }, 900);
        } else {
          end_load();
          alert_toast('Unable to delete user.', 'error');
        }
      }
    });
  }
</script>
