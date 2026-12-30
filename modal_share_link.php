<?php
require_once __DIR__ . '/db_connect.php';
require_login(false);

$did = isset($_GET['did']) ? trim((string) $_GET['did']) : '';
if ($did === '') {
    http_response_code(400);
    echo '<div class="alert alert-danger mb-0">Invalid share token.</div>';
    exit;
}

$doc = $db->fetchOne(
    'SELECT id, user_id, share_token FROM documents WHERE share_token = ? LIMIT 1',
    array($did)
);

if (!$doc) {
    http_response_code(404);
    echo '<div class="alert alert-warning mb-0">Document not found.</div>';
    exit;
}

if (!is_admin() && (int) $doc['user_id'] !== current_user_id()) {
    http_response_code(403);
    echo '<div class="alert alert-danger mb-0">Access denied.</div>';
    exit;
}

$shareUrl = base_url() . '/share.php?id=' . rawurlencode((string) $doc['share_token']);
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <p class="text-muted small mb-2">Anyone with this link can view and download the files attached to this document.</p>
    <blockquote class="bg-gray-dark p-3 rounded text-break mb-0" id="link"><?php echo e($shareUrl); ?></blockquote>
  </div>
</div>
<div class="modal-footer display p-0 m-0 pt-3">
  <button type="button" class="btn bg-gradient-primary" onclick="copyToClipboard('#link')">
    <i class="fa fa-copy"></i> Copy to Clipboard
  </button>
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
<script>
  function copyToClipboard(element) {
    var text = $(element).text().trim();
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function() {
        alert_toast('Link Copied', 'success', 'top');
      }).catch(function() {
        fallbackCopy(text);
      });
    } else {
      fallbackCopy(text);
    }
  }

  function fallbackCopy(text) {
    var $temp = $('<input>');
    $('body').append($temp);
    $temp.val(text).select();
    document.execCommand('copy');
    $temp.remove();
    alert_toast('Link Copied', 'success', 'top');
  }
</script>
