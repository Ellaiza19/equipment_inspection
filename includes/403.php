<?php $title = 'Access Denied'; require __DIR__ . '/header.php'; ?>
<div class="container py-5 text-center">
  <h1 class="display-4 text-danger">403</h1>
  <p class="lead">Access denied. Your role is not permitted to view this page.</p>
  <a class="btn btn-success" href="<?= e(base_url(dashboard_path())) ?>">Back to my dashboard</a>
</div>
<?php require __DIR__ . '/footer.php'; ?>
