<?php
require_once __DIR__ . '/db_connect.php';
start_secure_session();

$inSharedMode = !empty($isSharedView);
$lookupToken = isset($shareToken) ? (string) $shareToken : (isset($_GET['id']) ? trim((string) $_GET['id']) : '');

if ($lookupToken === '') {
    http_response_code(400);
    echo '<div class="alert alert-warning">Invalid document link.</div>';
    return;
}

$doc = $db->fetchOne(
    'SELECT id, title, description, file_json, share_token, user_id, date_created FROM documents WHERE share_token = ? LIMIT 1',
    array($lookupToken)
);

if (!$doc) {
    http_response_code(404);
    echo '<div class="alert alert-warning">Document not found or the share link is no longer valid.</div>';
    return;
}

if (!$inSharedMode) {
    require_login(false);
    if (!is_admin() && (int) $doc['user_id'] !== current_user_id()) {
        http_response_code(403);
        echo '<div class="alert alert-danger"><strong>Access Denied:</strong> You do not have permission to view this document.</div>';
        return;
    }
}

$docId = (int) $doc['id'];
$docTitle = (string) $doc['title'];
$docDescription = sanitize_html((string) $doc['description']);
$docShareToken = (string) $doc['share_token'];
$docCreated = (string) $doc['date_created'];
$files = json_decode((string) $doc['file_json'], true);
if (!is_array($files)) {
    $files = array();
}
$canShare = is_logged_in() && (is_admin() || (int) $doc['user_id'] === current_user_id());
?>
<div class="col-lg-12">
  <?php if ($canShare): ?>
  <div class="row">
    <div class="col-md-12 mb-2">
      <button class="btn bg-light border float-right" type="button" id="share">
        <i class="fa fa-share"></i> Share This Document
      </button>
    </div>
  </div>
  <?php endif; ?>
  <div class="row">
    <div class="col-md-7">
      <div class="card card-outline card-info">
        <div class="card-header">
          <div class="card-tools">
            <small class="text-muted">
              Date Uploaded: <?php echo e($docCreated !== '' ? date('M d, Y', strtotime($docCreated)) : 'N/A'); ?>
            </small>
          </div>
        </div>
        <div class="card-body">
          <div class="callout callout-info">
            <dl class="mb-0">
              <dt>Title</dt>
              <dd class="mb-0"><?php echo e($docTitle); ?></dd>
            </dl>
          </div>
          <div class="callout callout-info">
            <dl class="mb-0">
              <dt>Description</dt>
              <dd class="mb-0"><?php echo $docDescription; ?></dd>
            </dl>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-5">
      <div class="card card-outline card-primary">
        <div class="card-header">
          <h3 class="card-title"><b>File/s</b></h3>
        </div>
        <div class="card-body">
          <div class="alert alert-info px-2 py-1">
            <i class="fa fa-info-circle"></i> Click a file to download.
          </div>
          <div class="row">
            <?php
            $shownCount = 0;
            foreach ($files as $v):
                $safeFile = safe_upload_filename((string) $v);
                if ($safeFile === '' || resolve_upload_file($safeFile) === null) {
                    continue;
                }
                $shownCount++;
                $displayName = display_upload_name($safeFile);
                $dlUrl = 'download.php?f=' . rawurlencode($safeFile) . '&t=' . rawurlencode($docShareToken);
            ?>
            <div class="col-sm-4 col-6 mb-3 text-center">
              <a href="<?php echo e($dlUrl); ?>" class="file-item d-inline-block p-1 text-decoration-none">
                <span class="bg-dark rounded px-2 py-2 d-flex justify-content-center align-items-center mx-auto" style="width: 90px; height: 90px;">
                  <i class="fa fa-download fa-2x text-white"></i>
                </span>
                <span class="text-dark small d-block mt-1 text-break"><?php echo e($displayName); ?></span>
              </a>
            </div>
            <?php endforeach; ?>
            <?php if ($shownCount === 0): ?>
            <div class="col-12 text-muted small">No files attached to this document.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  $('.file-item').on('mouseenter', function() {
    $(this).addClass('active');
  }).on('mouseleave', function() {
    $(this).removeClass('active');
  }).on('click', function(e) {
    e.preventDefault();
    var link = $(this).attr('href');
    _conf('Are you sure you want to download this file?', 'dl', [link]);
  });

  function dl(link) {
    start_load();
    window.open(link, '_blank', 'noopener');
    end_load();
  }

  <?php if ($canShare): ?>
  $('#share').on('click', function() {
    uni_modal(
      '<i class="fa fa-share"></i> Share this document using the link',
      'modal_share_link.php?did=' + encodeURIComponent(<?php echo json_encode($docShareToken); ?>)
    );
  });
  <?php endif; ?>
</script>
