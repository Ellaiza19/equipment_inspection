<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');                       // server-side RBAC: Admin only
$pdo = db();

$stats = $pdo->query("SELECT
  (SELECT COUNT(*) FROM equipment)  AS equipment,
  (SELECT COUNT(*) FROM inspector)  AS inspectors,
  (SELECT COUNT(*) FROM inspection) AS inspections,
  fn_count_open_actions(NULL) AS open_actions,
  (SELECT COUNT(*) FROM vw_corrective_action_detail WHERE is_overdue = 1) AS overdue")->fetch();

$inspections = $pdo->query("SELECT i.inspection_no, i.inspection_date, e.equipment_name, e.installation_area,
        n.inspector_name, fn_count_failed_items(i.inspection_no) AS failed
    FROM inspection i JOIN equipment e USING (equipment_id) JOIN inspector n USING (inspector_id)
    ORDER BY i.inspection_date DESC")->fetchAll();
$actions = $pdo->query("SELECT * FROM vw_corrective_action_detail ORDER BY is_overdue DESC, due_date")->fetchAll();
$equipment = $pdo->query("SELECT * FROM equipment ORDER BY equipment_id")->fetchAll();
$users = $pdo->query("SELECT u.username, u.role, n.inspector_name, u.created_at
    FROM users u LEFT JOIN inspector n USING (inspector_id) ORDER BY u.user_id")->fetchAll();

$title = 'Admin Dashboard'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <h3 class="text-success mb-3">Admin Dashboard <small class="text-muted fs-6">Plant-wide compliance overview</small></h3>

  <div class="row g-3 mb-4">
    <?php foreach (['equipment' => 'Machines', 'inspectors' => 'Inspectors', 'inspections' => 'Inspections',
                    'open_actions' => 'Open / In-progress actions', 'overdue' => 'Overdue actions'] as $k => $lbl): ?>
      <div class="col-6 col-md"><div class="card stat-card"><div class="card-body">
        <div class="num"><?= (int)$stats[$k] ?></div><div class="small text-muted"><?= e($lbl) ?></div></div></div></div>
    <?php endforeach; ?>
  </div>

  <div class="card mb-4"><div class="card-header card-header-forest">Corrective actions (all)</div>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
      <thead><tr><th>Action</th><th>Inspection</th><th>Equipment</th><th>Failed item</th><th>Responsible</th><th>Due</th><th>Status</th><th>Completed</th></tr></thead>
      <tbody>
      <?php foreach ($actions as $a): ?>
        <tr class="<?= $a['is_overdue'] ? 'table-danger' : '' ?>">
          <td><?= e($a['action_id']) ?></td><td><?= e($a['inspection_no']) ?></td>
          <td><?= e($a['equipment_name']) ?> <small class="text-muted">(<?= e($a['installation_area']) ?>)</small></td>
          <td><?= e($a['checklist_item_name']) ?></td><td><?= e($a['responsible_person']) ?></td>
          <td><?= e($a['due_date']) ?><?= $a['is_overdue'] ? ' <span class="badge text-bg-danger">Overdue</span>' : '' ?></td>
          <td><?= badge($a['status']) ?></td><td><?= e($a['completion_date'] ?? '—') ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div></div>

  <div class="row g-4">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header card-header-forest">All inspections</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>No.</th><th>Date</th><th>Equipment</th><th>Inspector</th><th>Failed items</th></tr></thead><tbody>
        <?php foreach ($inspections as $i): ?>
          <tr><td><?= e($i['inspection_no']) ?></td><td><?= e($i['inspection_date']) ?></td>
              <td><?= e($i['equipment_name']) ?></td><td><?= e($i['inspector_name']) ?></td>
              <td><span class="badge text-bg-<?= $i['failed'] ? 'danger' : 'success' ?>"><?= (int)$i['failed'] ?></span></td></tr>
        <?php endforeach; ?></tbody></table></div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header card-header-forest">User accounts</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Username</th><th>Role</th><th>Inspector</th></tr></thead><tbody>
        <?php foreach ($users as $u): ?>
          <tr><td><?= e($u['username']) ?></td><td><?= e($u['role']) ?></td><td><?= e($u['inspector_name'] ?? '—') ?></td></tr>
        <?php endforeach; ?></tbody></table></div></div></div>
  </div>

  <div class="card mt-4"><div class="card-header card-header-forest">Equipment register</div>
    <div class="table-responsive"><table class="table table-sm mb-0">
      <thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Area</th><th>Frequency</th></tr></thead><tbody>
      <?php foreach ($equipment as $q): ?>
        <tr><td><?= e($q['equipment_id']) ?></td><td><?= e($q['equipment_name']) ?></td><td><?= e($q['equipment_type']) ?></td>
            <td><?= e($q['installation_area']) ?></td><td><?= e($q['inspection_frequency']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
