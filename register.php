<?php
require_once __DIR__ . '/db_connect.php';
start_secure_session();

if (is_logged_in()) {
    header('Location: index.php?page=home');
    exit;
}

$csrfToken = csrf_token();
$pageTitle = 'Create Account';
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/header.php'; ?>
<body class="bg-dark hold-transition">
  <main id="main" class="d-flex align-items-center justify-content-center min-vh-100 py-4">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
          <h4 class="text-white text-center mb-3"><b>Online Document Sharing System</b></h4>
          <div class="card shadow">
            <div class="card-body p-4">
              <h5 class="text-dark mb-3">Create an Account</h5>
              <div id="register-msg"></div>
              <form id="register-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <div class="form-row">
                  <div class="form-group col-md-5">
                    <label for="firstname" class="text-dark">First Name</label>
                    <input type="text" id="firstname" name="firstname" class="form-control form-control-sm" required>
                  </div>
                  <div class="form-group col-md-3">
                    <label for="middlename" class="text-dark">Middle Name</label>
                    <input type="text" id="middlename" name="middlename" class="form-control form-control-sm">
                  </div>
                  <div class="form-group col-md-4">
                    <label for="lastname" class="text-dark">Last Name</label>
                    <input type="text" id="lastname" name="lastname" class="form-control form-control-sm" required>
                  </div>
                </div>
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label for="email" class="text-dark">Email</label>
                    <input type="email" id="email" name="email" class="form-control form-control-sm" required>
                  </div>
                  <div class="form-group col-md-6">
                    <label for="contact" class="text-dark">Contact No.</label>
                    <input type="text" id="contact" name="contact" class="form-control form-control-sm">
                  </div>
                </div>
                <div class="form-group">
                  <label for="address" class="text-dark">Address</label>
                  <input type="text" id="address" name="address" class="form-control form-control-sm">
                </div>
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label for="password" class="text-dark">Password</label>
                    <input type="password" id="password" name="password" class="form-control form-control-sm" minlength="6" required>
                  </div>
                  <div class="form-group col-md-6">
                    <label for="cpass" class="text-dark">Confirm Password</label>
                    <input type="password" id="cpass" name="cpass" class="form-control form-control-sm" minlength="6" required>
                  </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm btn-block mt-2">Create Account</button>
              </form>
              <div class="text-center mt-3">
                <small class="text-muted">Already have an account? <a href="login.php">Sign in</a></small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <script>
    $('#register-form').on('submit', function(e) {
      e.preventDefault();
      var $btn = $(this).find('button[type="submit"]');
      var $msg = $('#register-msg');
      $msg.empty();

      if ($('#password').val() !== $('#cpass').val()) {
        $msg.html('<div class="alert alert-danger py-2">Passwords do not match.</div>');
        return;
      }

      $btn.prop('disabled', true).text('Creating account...');
      $.ajax({
        url: 'ajax.php?action=register',
        method: 'POST',
        dataType: 'json',
        data: $(this).serialize(),
        error: function(xhr) {
          var errMsg = 'Unable to create account right now. Please try again.';
          if (xhr.responseJSON && xhr.responseJSON.error) {
            errMsg = xhr.responseJSON.error;
          }
          $msg.html($('<div class="alert alert-danger py-2"></div>').text(errMsg));
          $btn.prop('disabled', false).text('Create Account');
        },
        success: function(resp) {
          if (resp && resp.status == 1) {
            $msg.html('<div class="alert alert-success py-2">Account created! Redirecting to login...</div>');
            setTimeout(function() {
              location.href = 'login.php?registered=1';
            }, 900);
          } else {
            var errMsg = (resp && resp.error) ? resp.error : 'Registration failed.';
            $msg.html($('<div class="alert alert-danger py-2"></div>').text(errMsg));
            $btn.prop('disabled', false).text('Create Account');
          }
        }
      });
    });
  </script>
</body>
</html>
