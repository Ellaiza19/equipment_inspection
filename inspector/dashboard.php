<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Inspector');                   // server-side RBAC: Inspector only
$pdo = db();
$iid = $_SESSION['inspector_id'];            // data is scoped to THIS inspector

$st = $pdo->prepare("SELECT i.inspection_no, i.inspection_date, e.equipment_name, e.installation_area,
        fn_count_failed_items(i.inspection_no) AS failed
    FROM inspection i JOIN equipment e USING (equipment_id)
    WHERE i.inspector_id = ? ORDER BY i.inspection_date DESC");
$st->execute([$iid]); $mine = $st->fetchAll();

$st = $pdo->prepare("SELECT * FROM vw_corrective_action_detail WHERE inspector_id = ? ORDER BY is_overdue DESC, due_date");
$st->execute([$iid]); $actions = $st->fetchAll();

$totalFailed = array_sum(array_column($mine, 'failed'));
$oq = $pdo->prepare('SELECT fn_count_open_actions(?)'); $oq->execute([$iid]); $openCount = (int)$oq->fetchColumn();   // stored function
$overdue     = count(array_filter($actions, fn($a) => $a['is_overdue']));

$title = 'Inspector Dashboard'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <h3 class="text-success mb-3">Inspector Dashboard <small class="text-muted fs-6">Your inspections &amp; follow-ups</small></h3>
  <div class="row g-3 mb-4">
    <?php foreach ([[count($mine), 'My inspections'], [$totalFailed, 'Failed items found'], [$openCount, 'Actions still open'], [$overdue, 'Overdue']] as [$n, $l]): ?>
      <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body">
        <div class="num"><?= (int)$n ?></div><div class="small text-muted"><?= e($l) ?></div></div></div></div>
    <?php endforeach; ?>
  </div>

  <div class="card mb-4"><div class="card-header card-header-forest">My inspections</div>
    <div class="table-responsive"><table class="table table-sm mb-0">
      <thead><tr><th>No.</th><th>Date</th><th>Equipment</th><th>Area</th><th>Failed items</th></tr></thead><tbody>
      <?php foreach ($mine as $i): ?>
        <tr><td><?= e($i['inspection_no']) ?></td><td><?= e($i['inspection_date']) ?></td><td><?= e($i['equipment_name']) ?></td>
            <td><?= e($i['installation_area']) ?></td>
            <td><span class="badge text-bg-<?= $i['failed'] ? 'danger' : 'success' ?>"><?= (int)$i['failed'] ?></span></td></tr>
      <?php endforeach; if (!$mine): ?><tr><td colspan="5" class="text-muted text-center">No inspections yet.</td></tr><?php endif; ?>
      </tbody></table></div></div>

  <div class="card"><div class="card-header card-header-forest">Corrective actions from my inspections</div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
      <thead><tr><th>Action</th><th>Inspection</th><th>Failed item</th><th>Finding</th><th>Responsible</th><th>Due</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($actions as $a): ?>
        <tr class="<?= $a['is_overdue'] ? 'table-danger' : '' ?>">
          <td><?= e($a['action_id']) ?></td><td><?= e($a['inspection_no']) ?></td><td><?= e($a['checklist_item_name']) ?></td>
          <td><?= e($a['finding_note'] ?? '—') ?></td><td><?= e($a['responsible_person']) ?></td>
          <td><?= e($a['due_date']) ?></td><td><?= badge($a['status']) ?></td></tr>
      <?php endforeach; if (!$actions): ?><tr><td colspan="7" class="text-muted text-center">No corrective actions.</td></tr><?php endif; ?>
      </tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
