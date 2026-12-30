<?php
require_once __DIR__ . '/db_connect.php';
require_login(false);

$targetId = isset($_GET['id']) ? (int) $_GET['id'] : current_user_id();
if (!is_admin() && $targetId !== current_user_id()) {
    http_response_code(403);
    echo '<div class="alert alert-danger mb-0">Access denied.</div>';
    exit;
}

$meta = $db->fetchOne(
    'SELECT id, firstname, middlename, lastname, email, avatar FROM users WHERE id = ? LIMIT 1',
    array($targetId)
);

if (!$meta) {
    http_response_code(404);
    echo '<div class="alert alert-warning mb-0">Account not found.</div>';
    exit;
}

$avatar = safe_upload_filename((string) $meta['avatar']);
$hasAvatar = ($avatar !== '' && resolve_upload_file($avatar) !== null);
?>
<div class="container-fluid">
  <div id="msg"></div>
  <form action="" id="manage-user">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="id" value="<?php echo (int) $meta['id']; ?>">
    <div class="form-group">
      <label for="mu-firstname">First Name</label>
      <input type="text" name="firstname" id="mu-firstname" class="form-control" value="<?php echo e((string) $meta['firstname']); ?>" required>
    </div>
    <div class="form-group">
      <label for="mu-middlename">Middle Name</label>
      <input type="text" name="middlename" id="mu-middlename" class="form-control" value="<?php echo e((string) $meta['middlename']); ?>">
    </div>
    <div class="form-group">
      <label for="mu-lastname">Last Name</label>
      <input type="text" name="lastname" id="mu-lastname" class="form-control" value="<?php echo e((string) $meta['lastname']); ?>" required>
    </div>
    <div class="form-group">
      <label for="mu-email">Email</label>
      <input type="email" name="email" id="mu-email" class="form-control" value="<?php echo e((string) $meta['email']); ?>" required autocomplete="off">
    </div>
    <div class="form-group">
      <label for="mu-password">Password</label>
      <input type="password" name="password" id="mu-password" class="form-control" value="" minlength="6" autocomplete="new-password">
      <small><i>Leave blank if you do not want to change your password.</i></small>
    </div>
    <div class="form-group">
      <label for="mu-customFile" class="control-label">Avatar</label>
      <div class="custom-file">
        <input type="file" class="custom-file-input" id="mu-customFile" name="img" accept=".jpg,.jpeg,.png,.gif,.webp" onchange="displayImgModal(this)">
        <label class="custom-file-label" for="mu-customFile">Choose file</label>
      </div>
    </div>
    <div class="form-group d-flex justify-content-center">
      <img src="<?php echo $hasAvatar ? e('assets/uploads/' . rawurlencode($avatar)) : ''; ?>" alt="Avatar preview" id="cimg" class="img-fluid img-thumbnail <?php echo $hasAvatar ? '' : 'd-none'; ?>">
    </div>
  </form>
</div>
<style>
  img#cimg {
    max-height: 15vh;
  }
</style>
<script>
  function displayImgModal(input) {
    if (input.files && input.files[0]) {
      var reader = new FileReader();
      reader.onload = function(e) {
        $('#cimg').attr('src', e.target.result).removeClass('d-none');
      };
      reader.readAsDataURL(input.files[0]);
    }
  }
  $('#manage-user').on('submit', function(e) {
    e.preventDefault();
    start_load();
    $.ajax({
      url: 'ajax.php?action=update_user',
      data: new FormData(this),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function() {
        end_load();
        $('#msg').html('<div class="alert alert-danger py-2">Failed to update account.</div>');
      },
      success: function(resp) {
        var code = String(resp).trim();
        if (code === '1') {
          alert_toast('Account successfully updated.', 'success');
          setTimeout(function() {
            location.reload();
          }, 900);
        } else if (code === '2') {
          $('#msg').html('<div class="alert alert-danger py-2">Email already exists.</div>');
          end_load();
        } else {
          $('#msg').html('<div class="alert alert-danger py-2">Please check your input and try again.</div>');
          end_load();
        }
      }
    });
  });
</script>
