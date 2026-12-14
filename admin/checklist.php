<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    try {
        $name = trim($_POST['checklist_item_name'] ?? '');
        if ($do === 'delete') {
            $pdo->prepare('DELETE FROM checklist_item WHERE checklist_item_id = ?')->execute([$_POST['checklist_item_id'] ?? '']);
            flash('success', 'Checklist item deleted.');
        } elseif ($do === 'add' || $do === 'edit') {
            if ($name === '' || str_len($name) > 120) throw new UserError('Item name is required (max 120 characters).');
            if ($do === 'add') {
                $pdo->beginTransaction();
                $id = next_id($pdo, 'checklist_item', 'checklist_item_id', 'CK-');
                $pdo->prepare('INSERT INTO checklist_item VALUES (?,?)')->execute([$id, $name]);
                $pdo->commit(); flash('success', "Checklist item $id added.");
            } else {
                $pdo->prepare('UPDATE checklist_item SET checklist_item_name = ? WHERE checklist_item_id = ?')->execute([$name, $_POST['checklist_item_id'] ?? '']);
                flash('success', 'Checklist item updated.');
            }
        }
    } catch (UserError $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', $ex->getMessage());
    } catch (PDOException $ex)     { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', db_error_message($ex)); }
    redirect('admin/checklist.php');
}
$edit = null;
if (!empty($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM checklist_item WHERE checklist_item_id = ?'); $st->execute([$_GET['edit']]); $edit = $st->fetch() ?: null; }
$rows = $pdo->query('SELECT * FROM checklist_item ORDER BY checklist_item_id')->fetchAll();
$title = 'Checklist Items'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <h3 class="text-success mb-3">Checklist Items <small class="text-muted fs-6">BR3</small></h3>
  <?php show_flash(); ?>
  <div class="card mb-4"><div class="card-header card-header-forest"><?= $edit ? 'Edit ' . e($edit['checklist_item_id']) : 'Add checklist item' ?></div>
    <div class="card-body"><form method="post" class="row g-2">
      <?= csrf_field() ?><input type="hidden" name="do" value="<?= $edit ? 'edit' : 'add' ?>">
      <?php if ($edit): ?><input type="hidden" name="checklist_item_id" value="<?= e($edit['checklist_item_id']) ?>"><?php endif; ?>
      <div class="col-md-8"><input name="checklist_item_name" class="form-control" placeholder="e.g. Safety guard in place" required maxlength="120" value="<?= e($edit['checklist_item_name'] ?? '') ?>"></div>
      <div class="col-md-4 d-flex gap-2"><button class="btn btn-success"><?= $edit ? 'Update' : 'Add' ?></button>
        <?php if ($edit): ?><a class="btn btn-outline-secondary" href="checklist.php">Cancel</a><?php endif; ?></div>
    </form>
    <p class="small text-muted mt-2 mb-0">New inspections load every checklist item automatically.</p></div></div>
  <div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>ID</th><th>Item</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $c): ?>
      <tr><td><?= e($c['checklist_item_id']) ?></td><td><?= e($c['checklist_item_name']) ?></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-success" href="?edit=<?= urlencode($c['checklist_item_id']) ?>">Edit</a>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this item?')">
            <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="checklist_item_id" value="<?= e($c['checklist_item_id']) ?>">
            <button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
