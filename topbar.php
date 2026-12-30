<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-primary navbar-dark">
  <ul class="navbar-nav">
    <?php if (is_logged_in()): ?>
    <li class="nav-item">
      <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link text-white" href="./" role="button"><b>Online Document Sharing System</b></a>
    </li>
  </ul>

  <ul class="navbar-nav ml-auto">
    <?php if (!is_logged_in()): ?>
    <li class="nav-item">
      <a class="nav-link text-white" href="login.php"><i class="fas fa-sign-in-alt mr-1"></i> Login</a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link" data-widget="fullscreen" href="#" role="button" title="Toggle Fullscreen">
        <i class="fas fa-expand-arrows-alt"></i>
      </a>
    </li>
  </ul>
</nav>
<!-- /.navbar -->
