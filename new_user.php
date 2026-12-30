<?php
require_once __DIR__ . '/db_connect.php';
require_admin(false);

$userId = isset($userId) ? (int) $userId : 0;
$userFirstname = isset($userFirstname) ? (string) $userFirstname : '';
$userMiddlename = isset($userMiddlename) ? (string) $userMiddlename : '';
$userLastname = isset($userLastname) ? (string) $userLastname : '';
$userContact = isset($userContact) ? (string) $userContact : '';
$userAddress = isset($userAddress) ? (string) $userAddress : '';
$userEmail = isset($userEmail) ? (string) $userEmail : '';
$userType = isset($userType) ? (int) $userType : 2;
$userAvatar = isset($userAvatar) ? safe_upload_filename((string) $userAvatar) : '';
$hasAvatar = ($userAvatar !== '' && resolve_upload_file($userAvatar) !== null);
?>
<div class="col-lg-12">
  <div class="card">
    <div class="card-body">
      <form action="" id="manage_user">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="id" value="<?php echo $userId > 0 ? $userId : ''; ?>">
        <div class="row">
          <div class="col-md-6 border-right">
            <b class="text-muted">Personal Information</b>
            <div class="form-group mt-2">
              <label class="control-label">First Name</label>
              <input type="text" name="firstname" class="form-control form-control-sm" required value="<?php echo e($userFirstname); ?>">
            </div>
            <div class="form-group">
              <label class="control-label">Middle Name</label>
              <input type="text" name="middlename" class="form-control form-control-sm" value="<?php echo e($userMiddlename); ?>">
            </div>
            <div class="form-group">
              <label class="control-label">Last Name</label>
              <input type="text" name="lastname" class="form-control form-control-sm" required value="<?php echo e($userLastname); ?>">
            </div>
            <div class="form-group">
              <label class="control-label">Contact No.</label>
              <input type="text" name="contact" class="form-control form-control-sm" required value="<?php echo e($userContact); ?>">
            </div>
            <div class="form-group">
              <label class="control-label">Address</label>
              <textarea name="address" cols="30" rows="4" class="form-control" required><?php echo e($userAddress); ?></textarea>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label class="control-label">Avatar</label>
              <div class="custom-file">
                <input type="file" class="custom-file-input" id="customFile" name="img" accept=".jpg,.jpeg,.png,.gif,.webp" onchange="displayImg(this)">
                <label class="custom-file-label" for="customFile">Choose file</label>
              </div>
            </div>
            <div class="form-group d-flex justify-content-center">
              <img src="<?php echo $hasAvatar ? e('assets/uploads/' . rawurlencode($userAvatar)) : ''; ?>" alt="Avatar preview" id="cimg" class="img-fluid img-thumbnail <?php echo $hasAvatar ? '' : 'd-none'; ?>">
            </div>
            <b class="text-muted">System Credentials</b>
            <div class="form-group mt-2">
              <label class="control-label">User Role</label>
              <select name="type" id="type" class="custom-select custom-select-sm">
                <option value="2" <?php echo $userType === 2 ? 'selected' : ''; ?>>User</option>
                <option value="1" <?php echo $userType === 1 ? 'selected' : ''; ?>>Admin</option>
              </select>
            </div>
            <div class="form-group">
              <label class="control-label">Email</label>
              <input type="email" class="form-control form-control-sm" name="email" required value="<?php echo e($userEmail); ?>">
              <small id="msg"></small>
            </div>
            <div class="form-group">
              <label class="control-label">Password</label>
              <input type="password" class="form-control form-control-sm" name="password" minlength="6" <?php echo $userId > 0 ? '' : 'required'; ?>>
              <?php if ($userId > 0): ?>
              <small><i>Leave blank if you do not want to change the password.</i></small>
              <?php endif; ?>
            </div>
            <div class="form-group">
              <label class="control-label">Confirm Password</label>
              <input type="password" class="form-control form-control-sm" name="cpass" <?php echo $userId > 0 ? '' : 'required'; ?>>
              <small id="pass_match" data-status=""></small>
            </div>
          </div>
        </div>
        <hr>
        <div class="col-lg-12 justify-content-center d-flex">
          <button class="btn btn-primary mr-2" type="submit">Save</button>
          <a class="btn btn-secondary" href="index.php?page=user_list">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
<style>
  img#cimg {
    max-height: 15vh;
  }
</style>
<script>
  $('[name="password"],[name="cpass"]').on('input', function() {
    var pass = $('[name="password"]').val();
    var cpass = $('[name="cpass"]').val();
    if (pass === '' && cpass === '') {
      $('#pass_match').attr('data-status', '').empty();
    } else if (cpass === pass) {
      $('#pass_match').attr('data-status', '1').html('<i class="text-success">Password Matched.</i>');
    } else {
      $('#pass_match').attr('data-status', '2').html('<i class="text-danger">Password does not match.</i>');
    }
  });

  function displayImg(input) {
    if (input.files && input.files[0]) {
      var reader = new FileReader();
      reader.onload = function(e) {
        $('#cimg').attr('src', e.target.result).removeClass('d-none');
      };
      reader.readAsDataURL(input.files[0]);
    }
  }

  $('#manage_user').on('submit', function(e) {
    e.preventDefault();
    $('input').removeClass('border-danger');
    $('#msg').empty();

    var pass = $('[name="password"]').val();
    var cpass = $('[name="cpass"]').val();
    if ((pass !== '' || cpass !== '') && pass !== cpass) {
      $('[name="password"],[name="cpass"]').addClass('border-danger');
      $('#pass_match').attr('data-status', '2').html('<i class="text-danger">Password does not match.</i>');
      return false;
    }

    start_load();
    $.ajax({
      url: 'ajax.php?action=save_user',
      data: new FormData(this),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function() {
        end_load();
        alert_toast('Failed to save user.', 'error');
      },
      success: function(resp) {
        var code = String(resp).trim();
        if (code === '1') {
          alert_toast('User successfully saved.', 'success');
          setTimeout(function() {
            location.replace('index.php?page=user_list');
          }, 750);
        } else if (code === '2') {
          $('#msg').html('<div class="alert alert-danger py-1 mt-1">Email already exists.</div>');
          $('[name="email"]').addClass('border-danger');
          end_load();
        } else {
          end_load();
          alert_toast('Please check all fields and try again.', 'error');
        }
      }
    });
  });
</script>
