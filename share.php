<?php
require_once __DIR__ . '/db_connect.php';
start_secure_session();

$isSharedView = true;
$pageTitle = 'Shared Document';
$shareToken = isset($_GET['id']) ? trim((string) $_GET['id']) : '';

ob_start();
include __DIR__ . '/view_document.php';
$sharedContent = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/header.php'; ?>
<body class="hold-transition layout-fixed layout-navbar-fixed layout-footer-fixed sidebar-collapse">
<div class="wrapper">
  <?php include __DIR__ . '/topbar.php'; ?>

  <div class="content-wrapper">
    <div class="toast" id="alert_toast" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="toast-body text-white"></div>
    </div>
    <div id="toastsContainerTopRight" class="toasts-top-right fixed"></div>

    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Shared Document</h1>
          </div>
        </div>
        <hr class="border-primary">
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <?php echo $sharedContent; ?>
      </div>
    </section>

    <div class="modal fade" id="confirm_modal" role="dialog">
      <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Confirmation</h5>
          </div>
          <div class="modal-body">
            <div id="delete_content"></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-primary" id="confirm">Continue</button>
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="uni_modal" role="dialog">
      <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"></h5>
          </div>
          <div class="modal-body"></div>
          <div class="modal-footer">
            <button type="button" class="btn btn-primary" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="viewer_modal" role="dialog">
      <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
          <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"><span class="fa fa-times"></span></button>
          <img src="" alt="">
        </div>
      </div>
    </div>
  </div>

  <footer class="main-footer">
    <strong>&copy; <?php echo date('Y'); ?> Online Document Sharing System</strong>
    <div class="float-right d-none d-sm-inline-block">
      <b>Cloudflare D1 Edition</b>
    </div>
  </footer>
</div>

<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
