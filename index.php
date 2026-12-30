<?php
require_once __DIR__ . '/db_connect.php';
start_secure_session();
require_login(false);

$requestedPage = isset($_GET['page']) ? (string) $_GET['page'] : 'home';
$resolvedPage = resolve_page($requestedPage);
$pages = allowed_pages();
$accessDenied = false;

if ($resolvedPage === null) {
    $resolvedPage = 'home';
    $pageNotFound = true;
    http_response_code(404);
} else {
    $pageNotFound = false;
    if ($pages[$resolvedPage] === 'admin' && !is_admin()) {
        $accessDenied = true;
        http_response_code(403);
    }
}

$pageContent = '';
if (!$pageNotFound && !$accessDenied) {
    ob_start();
    include __DIR__ . '/' . $resolvedPage . '.php';
    $pageContent = ob_get_clean();
}

$pageTitle = $pageNotFound ? 'Page Not Found' : ($accessDenied ? 'Access Denied' : ucwords(str_replace('_', ' ', $resolvedPage)));
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed layout-footer-fixed">
<div class="wrapper">
  <?php include __DIR__ . '/topbar.php'; ?>
  <?php include __DIR__ . '/sidebar.php'; ?>

  <div class="content-wrapper">
    <div class="toast" id="alert_toast" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="toast-body text-white"></div>
    </div>
    <div id="toastsContainerTopRight" class="toasts-top-right fixed"></div>

    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?php echo e($pageTitle); ?></h1>
          </div>
        </div>
        <hr class="border-primary">
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <?php
        if ($pageNotFound) {
            echo '<div class="alert alert-warning">The requested page does not exist. <a href="index.php?page=home">Return to Dashboard</a>.</div>';
        } elseif ($accessDenied) {
            echo '<div class="alert alert-danger"><strong>Access Denied:</strong> Administrator privileges are required to view this page.</div>';
        } else {
            echo $pageContent;
        }
        ?>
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

    <div class="modal fade" id="uni_modal_right" role="dialog">
      <div class="modal-dialog modal-full-height modal-md" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"></h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span class="fa fa-arrow-right"></span>
            </button>
          </div>
          <div class="modal-body"></div>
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
