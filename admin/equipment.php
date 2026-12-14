<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');
$pdo = db(); $freqs = ['Daily', 'Weekly', 'Monthly', 'Quarterly'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    try {
        if ($do === 'delete') {
            $pdo->prepare('DELETE FROM equipment WHERE equipment_id = ?')->execute([$_POST['equipment_id'] ?? '']);
            flash('success', 'Equipment deleted.');
        } elseif ($do === 'add' || $do === 'edit') {
            $name = trim($_POST['equipment_name'] ?? ''); $type = trim($_POST['equipment_type'] ?? '');
            $area = trim($_POST['installation_area'] ?? ''); $freq = $_POST['inspection_frequency'] ?? '';
            if ($name === '' || $type === '' || $area === '' || str_len($name) > 80 || str_len($type) > 50 || str_len($area) > 50)
                throw new UserError('Name, type and area are required (max 80/50/50 characters).');
            if (!in_array($freq, $freqs, true)) throw new UserError('Invalid inspection frequency.');
            if ($do === 'add') {
                $pdo->beginTransaction();
                $id = next_id($pdo, 'equipment', 'equipment_id', 'EQ-');
                $pdo->prepare('INSERT INTO equipment VALUES (?,?,?,?,?)')->execute([$id, $name, $type, $area, $freq]);
                $pdo->commit(); flash('success', "Equipment $id added.");
            } else {
                $id = $_POST['equipment_id'] ?? '';
                $pdo->prepare('UPDATE equipment SET equipment_name=?, equipment_type=?, installation_area=?, inspection_frequency=? WHERE equipment_id=?')
                    ->execute([$name, $type, $area, $freq, $id]);
                flash('success', "Equipment $id updated.");
            }
        }
    } catch (UserError $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', $ex->getMessage());
    } catch (PDOException $ex)     { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', db_error_message($ex)); }
    redirect('admin/equipment.php');
}

$edit = null;
if (!empty($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM equipment WHERE equipment_id = ?'); $st->execute([$_GET['edit']]); $edit = $st->fetch() ?: null; }
$rows = $pdo->query('SELECT * FROM equipment ORDER BY equipment_id')->fetchAll();
$title = 'Equipment'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <h3 class="text-success mb-3">Equipment Register <small class="text-muted fs-6">BR1</small></h3>
  <?php show_flash(); ?>
  <div class="card mb-4"><div class="card-header card-header-forest"><?= $edit ? 'Edit ' . e($edit['equipment_id']) : 'Add machine' ?></div>
    <div class="card-body"><form method="post" class="row g-2">
      <?= csrf_field() ?><input type="hidden" name="do" value="<?= $edit ? 'edit' : 'add' ?>">
      <?php if ($edit): ?><input type="hidden" name="equipment_id" value="<?= e($edit['equipment_id']) ?>"><?php endif; ?>
      <div class="col-md-3"><input name="equipment_name" class="form-control" placeholder="Name" required maxlength="80" value="<?= e($edit['equipment_name'] ?? '') ?>"></div>
      <div class="col-md-2"><input name="equipment_type" class="form-control" placeholder="Type" required maxlength="50" value="<?= e($edit['equipment_type'] ?? '') ?>"></div>
      <div class="col-md-2"><input name="installation_area" class="form-control" placeholder="Area (e.g. Line A)" required maxlength="50" value="<?= e($edit['installation_area'] ?? '') ?>"></div>
      <div class="col-md-2"><select name="inspection_frequency" class="form-select">
        <?php foreach ($freqs as $f): ?><option <?= ($edit['inspection_frequency'] ?? 'Monthly') === $f ? 'selected' : '' ?>><?= e($f) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3 d-flex gap-2"><button class="btn btn-success"><?= $edit ? 'Update' : 'Add' ?></button>
        <?php if ($edit): ?><a class="btn btn-outline-secondary" href="equipment.php">Cancel</a><?php endif; ?></div>
    </form></div></div>
  <div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Area</th><th>Frequency</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $q): ?>
      <tr><td><?= e($q['equipment_id']) ?></td><td><?= e($q['equipment_name']) ?></td><td><?= e($q['equipment_type']) ?></td>
        <td><?= e($q['installation_area']) ?></td><td><?= e($q['inspection_frequency']) ?></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-success" href="?edit=<?= urlencode($q['equipment_id']) ?>">Edit</a>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this equipment?')">
            <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="equipment_id" value="<?= e($q['equipment_id']) ?>">
            <button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
