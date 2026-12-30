<?php
require_once __DIR__ . '/db_connect.php';
require_login(false);

$search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$params = array();
$whereClauses = array();

if (!is_admin()) {
    $whereClauses[] = 'd.user_id = ?';
    $params[] = current_user_id();
}

if ($search !== '') {
    $whereClauses[] = '(LOWER(d.title) LIKE LOWER(?) OR LOWER(d.description) LIKE LOWER(?))';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

$whereSql = !empty($whereClauses) ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

$rows = $db->fetchAll(
    "SELECT d.id, d.title, d.description, d.share_token, d.user_id, d.date_created,
            TRIM(COALESCE(u.lastname, '') || CASE WHEN COALESCE(u.firstname, '') != '' THEN ', ' || u.firstname ELSE '' END || CASE WHEN COALESCE(u.middlename, '') != '' THEN ' ' || u.middlename ELSE '' END) AS owner_name
     FROM documents d
     LEFT JOIN users u ON u.id = d.user_id
     $whereSql
     ORDER BY datetime(d.date_created) DESC, d.id DESC",
    $params
);
?>
<div class="col-lg-12">
  <div class="card card-outline card-primary">
    <div class="card-header">
      <div class="d-flex flex-wrap justify-content-between align-items-center">
        <form method="get" action="index.php" class="form-inline my-1">
          <input type="hidden" name="page" value="document_list">
          <div class="input-group input-group-sm">
            <input type="text" name="q" class="form-control" placeholder="Search title or description..." value="<?php echo e($search); ?>">
            <div class="input-group-append">
              <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
              <?php if ($search !== ''): ?>
                <a href="index.php?page=document_list" class="btn btn-default" title="Clear search"><i class="fas fa-times"></i></a>
              <?php endif; ?>
            </div>
          </div>
        </form>
        <div class="card-tools my-1">
          <a class="btn btn-sm btn-default btn-flat border-primary" href="./index.php?page=new_document">
            <i class="fa fa-plus"></i> Add New
          </a>
        </div>
      </div>
    </div>
    <div class="card-body table-responsive">
      <table class="table table-hover table-bordered" id="list">
        <?php if (is_admin()): ?>
        <colgroup>
          <col width="8%">
          <col width="24%">
          <col width="36%">
          <col width="18%">
          <col width="14%">
        </colgroup>
        <?php else: ?>
        <colgroup>
          <col width="8%">
          <col width="28%">
          <col width="50%">
          <col width="14%">
        </colgroup>
        <?php endif; ?>
        <thead>
          <tr>
            <th class="text-center">#</th>
            <th>Title</th>
            <th>Description</th>
            <?php if (is_admin()): ?>
            <th>User</th>
            <?php endif; ?>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php $i = 1; foreach ($rows as $row):
              $plainDesc = html_entity_decode((string) $row['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
              $plainDesc = str_replace(array('<li>', '</li>'), array('', ', '), $plainDesc);
              $plainDesc = trim(preg_replace('/\s+/', ' ', strip_tags($plainDesc)));
              $ownerName = trim((string) $row['owner_name']);
          ?>
          <tr>
            <th class="text-center"><?php echo $i++; ?></th>
            <td><b><?php echo e(ucwords((string) $row['title'])); ?></b></td>
            <td><span class="truncate"><?php echo e($plainDesc); ?></span></td>
            <?php if (is_admin()): ?>
            <td><?php echo e($ownerName !== '' ? ucwords($ownerName) : 'Deleted User'); ?></td>
            <?php endif; ?>
            <td class="text-center">
              <div class="btn-group">
                <a href="./index.php?page=edit_document&id=<?php echo (int) $row['id']; ?>" class="btn btn-primary btn-flat btn-sm" title="Edit">
                  <i class="fas fa-edit"></i>
                </a>
                <a href="./index.php?page=view_document&id=<?php echo e((string) $row['share_token']); ?>" class="btn btn-info btn-flat btn-sm" title="View">
                  <i class="fas fa-eye"></i>
                </a>
                <button type="button" class="btn btn-danger btn-flat btn-sm delete_document" data-id="<?php echo (int) $row['id']; ?>" title="Delete">
                  <i class="fas fa-trash"></i>
                </button>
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
    $('#list').DataTable({
      searching: true
    });
    $(document).on('click', '.delete_document', function() {
      var id = parseInt($(this).attr('data-id'), 10);
      _conf('Are you sure you want to delete this document?', 'delete_document', [id]);
    });
  });

  function delete_document(id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_file',
      method: 'POST',
      data: { id: id, csrf_token: getCsrfToken() },
      error: function() {
        end_load();
        alert_toast('Failed to delete document.', 'error');
      },
      success: function(resp) {
        if (String(resp).trim() === '1') {
          alert_toast('Document successfully deleted.', 'success');
          setTimeout(function() {
            location.reload();
          }, 900);
        } else {
          end_load();
          alert_toast('Unable to delete document.', 'error');
        }
      }
    });
  }
</script>
