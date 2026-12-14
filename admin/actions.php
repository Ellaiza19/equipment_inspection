<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/actions_lib.php';
require_role('Admin');
$pdo = db();
handle_action_update($pdo, null, 'admin/actions.php');

$f = $_GET['status'] ?? '';
if (in_array($f, STATUSES, true)) { $st = $pdo->prepare('SELECT * FROM vw_corrective_action_detail WHERE status = ? ORDER BY is_overdue DESC, due_date'); $st->execute([$f]); }
else { $st = $pdo->query('SELECT * FROM vw_corrective_action_detail ORDER BY is_overdue DESC, due_date'); }
$rows = $st->fetchAll();
$title = 'Corrective Actions'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="text-success mb-0">Corrective Actions</h3>
    <div class="btn-group btn-group-sm">
      <a class="btn btn-outline-success <?= $f === '' ? 'active' : '' ?>" href="actions.php">All</a>
      <?php foreach (STATUSES as $s): ?><a class="btn btn-outline-success <?= $f === $s ? 'active' : '' ?>" href="actions.php?status=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?>
    </div>
  </div>
  <?php show_flash(); ?>
  <div class="card"><?php render_actions($rows, true); ?></div>
  <p class="small text-muted mt-2">New actions are raised from a failed item inside an inspection (open the inspection number).</p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
