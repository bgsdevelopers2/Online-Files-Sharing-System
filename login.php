<?php
require_once __DIR__ . '/db_connect.php';
start_secure_session();

if (is_logged_in()) {
    header('Location: index.php?page=home');
    exit;
}

$csrfToken = csrf_token();
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/header.php'; ?>
<body class="bg-dark hold-transition">
  <main id="main" class="d-flex align-items-center justify-content-center min-vh-100">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
          <h4 class="text-white text-center mb-3"><b>Online Document Sharing System</b></h4>
          <div class="card shadow">
            <div class="card-body p-4">
              <?php if (isset($_GET['registered']) && $_GET['registered'] === '1'): ?>
                <div class="alert alert-success py-2">Account created successfully. Please sign in.</div>
              <?php endif; ?>
              <form id="login-form">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <div class="form-group">
                  <label for="email" class="control-label text-dark">Email</label>
                  <input type="email" id="email" name="email" class="form-control form-control-sm" required autofocus>
                </div>
                <div class="form-group">
                  <label for="password" class="control-label text-dark">Password</label>
                  <input type="password" id="password" name="password" class="form-control form-control-sm" required>
                </div>
                <div class="text-center">
                  <button type="submit" class="btn btn-sm btn-block btn-primary">Login</button>
                </div>
              </form>
              <div class="text-center mt-3">
                <small class="text-muted">New here? <a href="register.php">Create an account</a></small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <script>
    $('#login-form').on('submit', function(e) {
      e.preventDefault();
      var $form = $(this);
      var $btn = $form.find('button[type="submit"]');
      $btn.prop('disabled', true).text('Logging in...');
      $form.find('.alert-danger').remove();

      $.ajax({
        url: 'ajax.php?action=login',
        method: 'POST',
        data: $form.serialize(),
        error: function() {
          $form.prepend('<div class="alert alert-danger py-2">Unable to sign in right now. Please try again.</div>');
          $btn.prop('disabled', false).text('Login');
        },
        success: function(resp) {
          if (String(resp).trim() === '1') {
            location.href = 'index.php?page=home';
          } else {
            $form.prepend('<div class="alert alert-danger py-2">Email or password is incorrect.</div>');
            $btn.prop('disabled', false).text('Login');
          }
        }
      });
    });
  </script>
</body>
</html>
