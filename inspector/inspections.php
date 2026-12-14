<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Inspector');
$pdo = db(); $iid = $_SESSION['inspector_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $eq = $_POST['equipment_id'] ?? ''; $date = $_POST['inspection_date'] ?? '';
    try {
        if (!valid_date($date) || $date > date('Y-m-d')) throw new UserError('Enter a valid inspection date (not in the future).');
        $chk = $pdo->prepare('SELECT 1 FROM equipment WHERE equipment_id = ?'); $chk->execute([$eq]);
        if (!$chk->fetch()) throw new UserError('Select a valid machine.');
        for ($try = 0; $try < 3; $try++) {                  // retry on the rare duplicate-ID race
            $no = next_id($pdo, 'inspection', 'inspection_no', 'INS-');
            try {   // stored procedure = one transaction (COMMIT / ROLLBACK inside)
                $pdo->prepare('CALL sp_create_inspection(?,?,?,?)')->execute([$no, $date, $eq, $iid]);
                flash('success', "Inspection $no created. Record the result for each checklist item.");
                redirect('inspection_view.php?no=' . urlencode($no));
            } catch (PDOException $ex) { if ((int)($ex->errorInfo[1] ?? 0) !== 1062 || $try === 2) throw $ex; }
        }
    } catch (UserError $ex) { flash('danger', $ex->getMessage());
    } catch (PDOException $ex)     { flash('danger', db_error_message($ex)); }
    redirect('inspector/inspections.php');
}

$equipment = $pdo->query('SELECT equipment_id, equipment_name, installation_area, inspection_frequency FROM equipment ORDER BY equipment_id')->fetchAll();
$st = $pdo->prepare("SELECT i.inspection_no, i.inspection_date, e.equipment_name, e.installation_area, fn_count_failed_items(i.inspection_no) AS failed
    FROM inspection i JOIN equipment e USING (equipment_id) WHERE i.inspector_id = ? ORDER BY i.inspection_date DESC, i.inspection_no DESC");
$st->execute([$iid]); $mine = $st->fetchAll();
$title = 'My Inspections'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <h3 class="text-success mb-3">My Inspections</h3>
  <?php show_flash(); ?>
  <div class="card mb-4"><div class="card-header card-header-forest">Start a new inspection</div>
    <div class="card-body"><form method="post" class="row g-2">
      <?= csrf_field() ?>
      <div class="col-md-6"><select name="equipment_id" class="form-select" required>
        <option value="">Select machine…</option>
        <?php foreach ($equipment as $q): ?><option value="<?= e($q['equipment_id']) ?>"><?= e($q['equipment_id'] . ' — ' . $q['equipment_name'] . ' (' . $q['installation_area'] . ', ' . $q['inspection_frequency'] . ')') ?></option><?php endforeach; ?>
      </select></div>
      <div class="col-md-3"><input type="date" name="inspection_date" class="form-control" required value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="col-md-3"><button class="btn btn-success w-100">Create inspection</button></div>
    </form></div></div>
  <div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>No.</th><th>Date</th><th>Equipment</th><th>Failed items</th><th></th></tr></thead><tbody>
    <?php foreach ($mine as $i): ?>
      <tr><td><?= e($i['inspection_no']) ?></td><td><?= e($i['inspection_date']) ?></td>
        <td><?= e($i['equipment_name']) ?> <small class="text-muted">(<?= e($i['installation_area']) ?>)</small></td>
        <td><span class="badge text-bg-<?= $i['failed'] ? 'danger' : 'success' ?>"><?= (int)$i['failed'] ?></span></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-success" href="<?= e(base_url('inspection_view.php?no=' . urlencode($i['inspection_no']))) ?>">Open</a></td></tr>
    <?php endforeach; if (!$mine): ?><tr><td colspan="5" class="text-center text-muted py-3">No inspections yet.</td></tr><?php endif; ?>
    </tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
