<!-- SweetAlert2 -->
<script src="assets/plugins/sweetalert2/sweetalert2.min.js"></script>
<!-- Toastr -->
<script src="assets/plugins/toastr/toastr.min.js"></script>
<!-- Select2 -->
<script src="assets/plugins/select2/js/select2.full.min.js"></script>
<!-- Summernote -->
<script src="assets/plugins/summernote/summernote-bs4.min.js"></script>
<!-- Dropzone -->
<script src="assets/plugins/dropzone/min/dropzone.min.js"></script>
<script src="assets/plugins/bs-custom-file-input/bs-custom-file-input.min.js"></script>
<!-- Bootstrap -->
<script src="assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- overlayScrollbars -->
<script src="assets/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<!-- AdminLTE App -->
<script src="assets/dist/js/adminlte.js"></script>
<!-- DataTables & Plugins -->
<script src="assets/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="assets/plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="assets/plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
<script src="assets/plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
<script src="assets/plugins/jszip/jszip.min.js"></script>
<script src="assets/plugins/pdfmake/pdfmake.min.js"></script>
<script src="assets/plugins/pdfmake/vfs_fonts.js"></script>
<script src="assets/plugins/datatables-buttons/js/buttons.html5.min.js"></script>
<script src="assets/plugins/datatables-buttons/js/buttons.print.min.js"></script>
<script src="assets/plugins/datatables-buttons/js/buttons.colVis.min.js"></script>
<script>
  // Pure vanilla JS preloader safety fallback (prevents stuck spinner under any load failure)
  (function() {
    function hidePreloaders() {
      var ids = ['preloader', 'preloader2'];
      for (var i = 0; i < ids.length; i++) {
        var el = document.getElementById(ids[i]);
        if (el && el.parentNode) {
          el.style.display = 'none';
          el.parentNode.removeChild(el);
        }
      }
    }
    document.addEventListener('DOMContentLoaded', function() {
      setTimeout(hidePreloaders, 3000);
    });
    window.addEventListener('load', hidePreloaders);
    setTimeout(hidePreloaders, 6000);
  })();

  window.getCsrfToken = function() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  };

  window.start_load = function() {
    if ($('#preloader2').length === 0) {
      $('body').prepend('<div id="preloader2"></div>');
    }
  };

  window.end_load = function() {
    $('#preloader2').fadeOut('fast', function() {
      $(this).remove();
    });
  };

  window.viewer_modal = function($src) {
    $src = $src || '';
    start_load();
    var cleanSrc = $src.split('?')[0];
    var ext = cleanSrc.split('.').pop().toLowerCase();
    var view;
    if (ext === 'mp4') {
      view = $('<video controls autoplay></video>').attr('src', $src);
    } else {
      view = $('<img alt="Preview">').attr('src', $src);
    }
    $('#viewer_modal .modal-content video, #viewer_modal .modal-content img').remove();
    $('#viewer_modal .modal-content').append(view);
    $('#viewer_modal').modal({
      show: true,
      backdrop: 'static',
      keyboard: false,
      focus: true
    });
    end_load();
  };

  window.uni_modal = function($title, $url, $size) {
    $title = $title || '';
    $size = $size || '';
    start_load();
    $.ajax({
      url: $url,
      error: function() {
        end_load();
        alert_toast('Failed to load dialog content.', 'error');
      },
      success: function(resp) {
        if (resp) {
          $('#uni_modal .modal-title').html($title);
          $('#uni_modal .modal-body').html(resp);
          if ($size !== '') {
            $('#uni_modal .modal-dialog').attr('class', 'modal-dialog ' + $size);
          } else {
            $('#uni_modal .modal-dialog').attr('class', 'modal-dialog modal-md');
          }
          $('#uni_modal').modal({
            show: true,
            backdrop: 'static',
            keyboard: false,
            focus: true
          });
        }
        end_load();
      }
    });
  };

  window._conf = function($msg, $func, $params) {
    $params = $params || [];
    $('#confirm_modal .modal-body').html($msg);
    $('#confirm_modal #confirm').off('click').on('click', function() {
      $('#confirm_modal').modal('hide');
      if (typeof window[$func] === 'function') {
        window[$func].apply(null, $params);
      }
    });
    $('#confirm_modal').modal('show');
  };

  window.alert_toast = function($msg, $bg, $pos) {
    $msg = $msg || 'Done';
    $bg = $bg || 'success';
    var Toast = Swal.mixin({
      toast: true,
      position: $pos || 'top-end',
      showConfirmButton: false,
      timer: 4500
    });
    Toast.fire({
      icon: $bg,
      title: $msg
    });
  };

  $(function() {
    if ($.fn.select2) {
      $('.select2').select2({
        placeholder: 'Please select here',
        width: '100%'
      });
    }
    if (typeof bsCustomFileInput !== 'undefined') {
      bsCustomFileInput.init();
    }
    if ($.fn.summernote) {
      $('.summernote').summernote({
        height: 280,
        toolbar: [
          ['style', ['style']],
          ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
          ['fontname', ['fontname']],
          ['fontsize', ['fontsize']],
          ['color', ['color']],
          ['para', ['ol', 'ul', 'paragraph', 'height']],
          ['table', ['table']],
          ['view', ['undo', 'redo', 'fullscreen', 'help']]
        ]
      });
    }
  });
</script>
