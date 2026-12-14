<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');
$pdo = db();

$compliance = call_rows($pdo, 'CALL sp_equipment_compliance_report()');   // procedure (uses fn_compliance_rate inside)
$overdue    = call_rows($pdo, 'CALL sp_overdue_actions()');                // procedure
$workload   = $pdo->query("SELECT n.inspector_id, n.inspector_name,
        (SELECT COUNT(*) FROM inspection i WHERE i.inspector_id = n.inspector_id) AS inspections,
        fn_count_open_actions(n.inspector_id) AS open_actions                -- function inside SELECT
    FROM inspector n ORDER BY n.inspector_id")->fetchAll();
$title = 'Reports'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <h3 class="text-success mb-3">Compliance Reports</h3>
  <div class="row g-4">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header card-header-forest">Compliance per machine <small>(CALL sp_equipment_compliance_report)</small></div>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Machine</th><th>Area</th><th>Frequency</th><th>Inspections</th><th style="width:30%">Compliance</th></tr></thead><tbody>
        <?php foreach ($compliance as $r): $p = $r['compliance_rate']; ?>
          <tr><td><?= e($r['equipment_id'] . ' ' . $r['equipment_name']) ?></td><td><?= e($r['installation_area']) ?></td>
            <td><?= e($r['inspection_frequency']) ?></td><td><?= (int)$r['inspections'] ?></td>
            <td><?php if ($p === null): ?><span class="text-muted">No data</span><?php else: ?>
              <div class="progress" role="progressbar"><div class="progress-bar <?= $p >= 80 ? 'bg-success' : ($p >= 50 ? 'bg-warning text-dark' : 'bg-danger') ?>" style="width:<?= (float)$p ?>%"><?= e($p) ?>%</div></div><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody></table></div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header card-header-forest">Inspector workload <small>(fn_count_open_actions)</small></div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Inspector</th><th>Inspections</th><th>Open actions</th></tr></thead><tbody>
        <?php foreach ($workload as $w): ?>
          <tr><td><?= e($w['inspector_id'] . ' ' . $w['inspector_name']) ?></td><td><?= (int)$w['inspections'] ?></td>
            <td><span class="badge text-bg-<?= $w['open_actions'] ? 'warning text-dark' : 'success' ?>"><?= (int)$w['open_actions'] ?></span></td></tr>
        <?php endforeach; ?></tbody></table></div></div></div>
  </div>
  <div class="card mt-4"><div class="card-header card-header-forest">Overdue corrective actions <small>(CALL sp_overdue_actions)</small></div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Action</th><th>Equipment</th><th>Failed item</th><th>Responsible</th><th>Due</th><th>Days late</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($overdue as $a): ?>
        <tr class="table-danger"><td><?= e($a['action_id']) ?></td><td><?= e($a['equipment_name']) ?></td><td><?= e($a['checklist_item_name']) ?></td>
          <td><?= e($a['responsible_person']) ?></td><td><?= e($a['due_date']) ?></td><td><?= (int)$a['days_overdue'] ?></td><td><?= badge($a['status']) ?></td></tr>
      <?php endforeach; if (!$overdue): ?><tr><td colspan="7" class="text-center text-muted py-3">Nothing overdue.</td></tr><?php endif; ?>
      </tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
