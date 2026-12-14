<?php /* expects $title */
$nav = [];
if (is_logged_in()) {
    $nav = current_role() === 'Admin'
      ? ['admin/dashboard.php' => 'Dashboard', 'admin/inspections.php' => 'Inspections', 'admin/actions.php' => 'Corrective Actions',
         'admin/reports.php' => 'Reports', 'admin/equipment.php' => 'Equipment', 'admin/checklist.php' => 'Checklist Items']
      : ['inspector/dashboard.php' => 'Dashboard', 'inspector/inspections.php' => 'My Inspections', 'inspector/actions.php' => 'My Actions'];
}
$here = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Equipment Inspection') ?> | EICM</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(base_url('assets/style.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark eicm-nav">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="<?= e(base_url(is_logged_in() ? dashboard_path() : 'login.php')) ?>">&#9881; EICM</a>
    <?php if ($nav): ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nv"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nv">
      <ul class="navbar-nav me-auto">
        <?php foreach ($nav as $p => $l): ?>
          <li class="nav-item"><a class="nav-link <?= basename($p) === $here ? 'active fw-semibold' : '' ?>" href="<?= e(base_url($p)) ?>"><?= e($l) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <span class="badge text-bg-light me-2"><?= e($_SESSION['username'] ?? '') ?> &middot; <?= e(current_role()) ?></span>
      <a class="btn btn-sm btn-outline-light" href="<?= e(base_url('logout.php')) ?>">Logout</a>
    </div>
    <?php endif; ?>
  </div>
</nav>
