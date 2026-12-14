<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    csrf_check();
    try { $pdo->prepare('DELETE FROM inspection WHERE inspection_no = ?')->execute([$_POST['inspection_no'] ?? '']); flash('success', 'Inspection deleted.'); }
    catch (PDOException $ex) { flash('danger', db_error_message($ex)); }
    redirect('admin/inspections.php');
}
$rows = $pdo->query("SELECT i.inspection_no, i.inspection_date, e.equipment_name, e.installation_area, n.inspector_name,
        fn_count_failed_items(i.inspection_no) AS failed,
        (SELECT COUNT(*) FROM corrective_action c WHERE c.inspection_no = i.inspection_no) AS actions
    FROM inspection i JOIN equipment e USING (equipment_id) JOIN inspector n USING (inspector_id)
    ORDER BY i.inspection_date DESC, i.inspection_no DESC")->fetchAll();
$title = 'All Inspections'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <h3 class="text-success mb-3">All Inspections <small class="text-muted fs-6">BR2</small></h3>
  <?php show_flash(); ?>
  <div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>No.</th><th>Date</th><th>Equipment</th><th>Inspector</th><th>Failed</th><th>Actions</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $i): ?>
      <tr><td><a href="<?= e(base_url('inspection_view.php?no=' . urlencode($i['inspection_no']))) ?>"><?= e($i['inspection_no']) ?></a></td>
        <td><?= e($i['inspection_date']) ?></td><td><?= e($i['equipment_name']) ?> <small class="text-muted">(<?= e($i['installation_area']) ?>)</small></td>
        <td><?= e($i['inspector_name']) ?></td>
        <td><span class="badge text-bg-<?= $i['failed'] ? 'danger' : 'success' ?>"><?= (int)$i['failed'] ?></span></td><td><?= (int)$i['actions'] ?></td>
        <td class="text-end"><form method="post" class="d-inline" onsubmit="return confirm('Delete inspection and its results?')">
          <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="inspection_no" value="<?= e($i['inspection_no']) ?>">
          <button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
