<?php
require_once __DIR__ . '/db_connect.php';
require_login(false);

$docId = isset($docId) ? (int) $docId : 0;
$docTitle = isset($docTitle) ? (string) $docTitle : '';
$docDescription = isset($docDescription) ? (string) $docDescription : '';
$docFileJson = isset($docFileJson) ? (string) $docFileJson : '[]';
$existingFiles = json_decode($docFileJson, true);
if (!is_array($existingFiles)) {
    $existingFiles = array();
}
?>
<div class="col-lg-12">
  <div class="card card-outline card-primary">
    <div class="card-body">
      <form action="" id="manage-upload">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="id" value="<?php echo $docId > 0 ? $docId : ''; ?>">
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label for="doc-title" class="control-label">Title</label>
              <input type="text" id="doc-title" class="form-control form-control-sm" name="title" value="<?php echo e($docTitle); ?>" required>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-10">
            <div class="form-group">
              <label for="doc-description" class="control-label">Description</label>
              <textarea name="description" id="doc-description" cols="30" rows="10" class="summernote form-control"><?php echo e($docDescription); ?></textarea>
            </div>
          </div>
        </div>
        <div id="f-inputs" class="d-none"></div>

        <div class="callout callout-info">
          <div id="actions" class="row">
            <div class="col-lg-6">
              <div class="btn-group w-100" id="upload_btns">
                <span class="btn btn-success btn-flat col-sm-4 col fileinput-button dz-clickable">
                  <i class="fas fa-plus"></i>
                  <span>Add files</span>
                </span>
              </div>
              <small class="text-muted d-block mt-1">Allowed: PDF, DOC, DOCX, TXT, XLS, XLSX, PPT, PPTX, CSV, Images, ZIP (max 15 MB each).</small>
            </div>
            <div class="col-lg-6 d-flex align-items-center">
              <div class="fileupload-process w-100">
                <div id="total-progress" class="progress progress-striped active" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                  <div class="progress-bar progress-bar-success" style="width:0%;" data-dz-uploadprogress=""></div>
                </div>
              </div>
            </div>
          </div>
          <div class="table table-striped files" id="previews">
            <div id="template" class="row mt-2">
              <div class="col-auto">
                <span class="preview"><img src="data:," alt="" data-dz-thumbnail /></span>
              </div>
              <div class="col d-flex align-items-center">
                <p class="mb-0">
                  <span class="lead" data-dz-name></span>
                  (<span data-dz-size></span>)
                </p>
                <strong class="error text-danger ml-2" data-dz-errormessage></strong>
              </div>
              <div class="col-4 d-flex align-items-center">
                <div class="progress progress-striped active w-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                  <div class="progress-bar progress-bar-success" style="width:0%;" data-dz-uploadprogress></div>
                </div>
              </div>
              <div class="col-auto d-flex align-items-center">
                <div class="btn-group">
                  <button type="button" class="btn btn-primary start d-none">
                    <i class="fas fa-upload"></i>
                    <span>Start</span>
                  </button>
                  <button type="button" class="btn btn-danger delete">
                    <i class="fas fa-trash"></i>
                    <span>Delete</span>
                  </button>
                </div>
              </div>
            </div>
            <div id="default-preview">
              <?php foreach ($existingFiles as $k => $v):
                  $safeFile = safe_upload_filename((string) $v);
                  $fullPath = $safeFile !== '' ? resolve_upload_file($safeFile) : null;
                  if ($fullPath === null) {
                      continue;
                  }
                  $displayName = display_upload_name($safeFile);
                  $sizeBytes = filesize($fullPath);
              ?>
              <div class="def-item">
                <input type="hidden" class="inp-file" name="fname[]" value="<?php echo e($safeFile); ?>" data-uuid="<?php echo e($k); ?>">
                <div class="row mt-2 dz-processing dz-success dz-complete">
                  <div class="col-auto">
                    <span class="preview"><img src="data:," alt="" data-dz-thumbnail=""></span>
                  </div>
                  <div class="col d-flex align-items-center">
                    <p class="mb-0">
                      <span class="lead"><?php echo e($displayName); ?></span>
                      (<span><strong><?php echo (int) $sizeBytes; ?></strong> Bytes</span>)
                    </p>
                  </div>
                  <div class="col-4 d-flex align-items-center">
                    <div class="progress progress-striped active w-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100">
                      <div class="progress-bar progress-bar-success" style="width: 100%;"></div>
                    </div>
                  </div>
                  <div class="col-auto d-flex align-items-center">
                    <div class="btn-group">
                      <button class="btn btn-danger delete" type="button" data-uuid="<?php echo e($k); ?>">
                        <i class="fas fa-trash"></i>
                        <span>Delete</span>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </form>
    </div>
    <div class="card-footer border-top border-info">
      <div class="d-flex w-100 justify-content-center align-items-center">
        <button class="btn btn-flat bg-gradient-primary mx-2" type="submit" form="manage-upload">Save</button>
        <a class="btn btn-flat bg-gradient-secondary mx-2" href="index.php?page=document_list">Cancel</a>
      </div>
    </div>
  </div>
</div>
<script>
  $(document).on('click', '#default-preview .delete', function() {
    var uuid = $(this).attr('data-uuid');
    var $btn = $(this);
    var $inp = $('.inp-file[data-uuid="' + uuid + '"]');
    if ($inp.length === 0) {
      return;
    }
    start_load();
    var fname = $inp.val();
    $.ajax({
      url: 'ajax.php?action=remove_file',
      method: 'POST',
      data: { fname: fname, csrf_token: getCsrfToken() },
      error: function() {
        end_load();
        alert_toast('Failed to remove file.', 'error');
      },
      success: function(resp) {
        end_load();
        if (String(resp).trim() === '1') {
          $inp.remove();
          $btn.closest('.def-item').remove();
        } else {
          alert_toast('Unable to remove file.', 'error');
        }
      }
    });
  });

  $(function() {
    if (typeof Dropzone === 'undefined') {
      return;
    }
    Dropzone.autoDiscover = false;
    var previewNode = document.querySelector('#template');
    if (!previewNode) {
      return;
    }
    previewNode.id = '';
    var previewTemplate = previewNode.parentNode.innerHTML;
    previewNode.parentNode.removeChild(previewNode);

    var myDropzone = new Dropzone(document.body, {
      url: 'ajax.php?action=upload_file',
      headers: { 'X-CSRF-Token': getCsrfToken() },
      thumbnailWidth: 80,
      thumbnailHeight: 80,
      parallelUploads: 5,
      maxFilesize: 15,
      previewTemplate: previewTemplate,
      acceptedFiles: '.pdf,.doc,.docx,.txt,.xls,.xlsx,.ppt,.pptx,.csv,.jpg,.jpeg,.png,.gif,.webp,.zip',
      autoQueue: true,
      previewsContainer: '#previews',
      clickable: '.fileinput-button'
    });

    myDropzone.on('addedfile', function(file) {
      document.querySelector('#total-progress .progress-bar').style.width = '0%';
      file.previewElement.querySelector('.delete').onclick = function() {
        var $inp = $('.inp-file[data-uuid="' + file.upload.uuid + '"]');
        if ($inp.length === 0) {
          myDropzone.removeFile(file);
          return;
        }
        start_load();
        $.ajax({
          url: 'ajax.php?action=remove_file',
          method: 'POST',
          data: { fname: $inp.val(), csrf_token: getCsrfToken() },
          error: function() {
            end_load();
            alert_toast('Failed to remove file.', 'error');
          },
          success: function(resp) {
            end_load();
            if (String(resp).trim() === '1') {
              $inp.remove();
              myDropzone.removeFile(file);
            }
          }
        });
      };
    });

    myDropzone.on('totaluploadprogress', function(progress) {
      document.querySelector('#total-progress .progress-bar').style.width = progress + '%';
    });

    myDropzone.on('sending', function(file, xhr, formData) {
      document.querySelector('#total-progress').style.opacity = '1';
      formData.append('csrf_token', getCsrfToken());
      var startBtn = file.previewElement.querySelector('.start');
      if (startBtn) {
        startBtn.setAttribute('disabled', 'disabled');
      }
    });

    myDropzone.on('error', function(file, message) {
      var msg = (typeof message === 'object' && message && message.error) ? message.error : String(message || 'Upload failed.');
      alert_toast(msg, 'error');
    });

    myDropzone.on('success', function(file, resp) {
      var parsed = resp;
      if (typeof resp === 'string') {
        try {
          parsed = JSON.parse(resp);
        } catch (err) {
          alert_toast('Invalid server upload response.', 'error');
          return;
        }
      }
      if (parsed && parsed.status == 1 && parsed.fname) {
        var $inp = $('<input type="hidden" class="inp-file" name="fname[]">')
          .val(parsed.fname)
          .attr('data-uuid', file.upload.uuid);
        $('#f-inputs').append($inp);
      } else {
        alert_toast((parsed && parsed.error) ? parsed.error : 'Upload failed.', 'error');
      }
    });
  });

  $('#manage-upload').on('submit', function(e) {
    e.preventDefault();
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_upload',
      data: new FormData(this),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function() {
        end_load();
        alert_toast('Failed to save document. Please try again.', 'error');
      },
      success: function(resp) {
        if (String(resp).trim() === '1') {
          alert_toast('Document successfully saved.', 'success');
          setTimeout(function() {
            location.href = 'index.php?page=document_list';
          }, 900);
        } else {
          end_load();
          alert_toast('Unable to save document. Make sure Title is provided.', 'error');
        }
      }
    });
  });
</script>
