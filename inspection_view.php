<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db(); $no = $_GET['no'] ?? '';

$st = $pdo->prepare('SELECT i.*, e.equipment_name, e.installation_area, e.inspection_frequency, n.inspector_name
    FROM inspection i JOIN equipment e USING (equipment_id) JOIN inspector n USING (inspector_id) WHERE i.inspection_no = ?');
$st->execute([$no]); $ins = $st->fetch();
if (!$ins) { http_response_code(404); exit('Inspection not found.'); }

$isAdmin = current_role() === 'Admin';
$isOwner = current_role() === 'Inspector' && $_SESSION['inspector_id'] === $ins['inspector_id'];
if (!$isAdmin && !$isOwner) { http_response_code(403); require __DIR__ . '/includes/403.php'; exit; }   // inspectors see only their own
$self = 'inspection_view.php?no=' . urlencode($no);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    try {
        if ($do === 'save_results') {
            if (!$isOwner) { http_response_code(403); require __DIR__ . '/includes/403.php'; exit; }
            $pdo->beginTransaction();
            $up = $pdo->prepare('CALL sp_save_inspection_result(?,?,?,?)');          // stored procedure
            foreach (($_POST['result'] ?? []) as $cid => $res) {
                $note = trim($_POST['note'][$cid] ?? '');
                if (!in_array($res, RESULTS, true)) throw new UserError('Invalid result value.');
                if ($res === 'Fail' && $note === '') throw new UserError("A finding note is required for every failed item ($cid).");
                if (str_len($note) > 1000) throw new UserError('Notes are limited to 1000 characters.');
                $up->execute([$no, $cid, $res, $note === '' ? null : $note]); $up->closeCursor();
            }
            $pdo->commit(); flash('success', 'Inspection results saved.');
        } elseif ($do === 'add_action') {
            $cid = $_POST['checklist_item_id'] ?? ''; $who = trim($_POST['responsible_person'] ?? ''); $due = $_POST['due_date'] ?? '';
            if ($who === '' || str_len($who) > 80) throw new UserError('Responsible person is required (max 80 characters).');
            if (!valid_date($due) || $due < $ins['inspection_date']) throw new UserError('Due date must be on or after the inspection date.');
            // stored procedure: validates, generates CA-xx, inserts in a transaction (trigger enforces BR4)
            $cp = $pdo->prepare('CALL sp_add_corrective_action(?,?,?,?,@new_action)');
            $cp->execute([$no, $cid, $who, $due]); $cp->closeCursor();
            $id = $pdo->query('SELECT @new_action')->fetchColumn();
            flash('success', "Corrective action $id created.");
        }
    } catch (UserError $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', $ex->getMessage());
    } catch (PDOException $ex)     { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', db_error_message($ex)); }
    redirect($self);
}

$st = $pdo->prepare('SELECT d.checklist_item_id, c.checklist_item_name, d.result, d.finding_note
    FROM inspection_details d JOIN checklist_item c USING (checklist_item_id) WHERE d.inspection_no = ? ORDER BY d.checklist_item_id');
$st->execute([$no]); $details = $st->fetchAll();
$st = $pdo->prepare('SELECT * FROM corrective_action WHERE inspection_no = ? ORDER BY action_id');
$st->execute([$no]);
$acts = []; foreach ($st->fetchAll() as $a) $acts[$a['checklist_item_id']][] = $a;
$fq = $pdo->prepare('SELECT fn_count_failed_items(?)'); $fq->execute([$no]); $failed = (int)$fq->fetchColumn();   // stored function

$back = $isAdmin ? 'admin/inspections.php' : 'inspector/inspections.php';
$title = 'Inspection ' . $no; require __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <a href="<?= e(base_url($back)) ?>" class="small">&larr; Back</a>
  <h3 class="text-success my-2">Inspection <?= e($ins['inspection_no']) ?></h3>
  <?php show_flash(); ?>
  <div class="card mb-3"><div class="card-body row g-2 small">
    <div class="col-md-3"><span class="text-muted">Date</span><br><strong><?= e($ins['inspection_date']) ?></strong></div>
    <div class="col-md-3"><span class="text-muted">Equipment</span><br><strong><?= e($ins['equipment_id'] . ' — ' . $ins['equipment_name']) ?></strong></div>
    <div class="col-md-3"><span class="text-muted">Area / Frequency</span><br><strong><?= e($ins['installation_area'] . ' / ' . $ins['inspection_frequency']) ?></strong></div>
    <div class="col-md-3"><span class="text-muted">Inspector</span><br><strong><?= e($ins['inspector_name']) ?></strong>
      &middot; <span class="badge text-bg-<?= $failed ? 'danger' : 'success' ?>"><?= $failed ?> failed</span></div>
  </div></div>

  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="do" value="save_results">
    <div class="card mb-3"><div class="card-header card-header-forest">Checklist results <?= $isOwner ? '' : '(read-only)' ?></div>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Item</th><th style="width:170px">Result</th><th>Finding note</th></tr></thead><tbody>
        <?php foreach ($details as $d): $locked = !empty($acts[$d['checklist_item_id']]); ?>
          <tr><td><?= e($d['checklist_item_name']) ?></td>
            <?php if ($isOwner): ?>
              <td><select name="result[<?= e($d['checklist_item_id']) ?>]" class="form-select form-select-sm" <?= $locked ? 'title="Has corrective actions"' : '' ?>>
                <?php foreach (RESULTS as $r): ?><option <?= $d['result'] === $r ? 'selected' : '' ?> <?= $locked && $r !== 'Fail' ? 'disabled' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></td>
              <td><input name="note[<?= e($d['checklist_item_id']) ?>]" class="form-control form-control-sm" maxlength="1000" value="<?= e($d['finding_note'] ?? '') ?>"></td>
            <?php else: ?>
              <td><?= badge($d['result']) ?></td><td><?= e($d['finding_note'] ?? '') ?></td>
            <?php endif; ?></tr>
        <?php endforeach; ?></tbody></table></div>
      <?php if ($isOwner): ?><div class="card-footer text-end"><button class="btn btn-success">Save results</button></div><?php endif; ?>
    </div>
  </form>

  <?php $failedRows = array_filter($details, fn($r) => $r['result'] === 'Fail'); ?>
  <div class="card"><div class="card-header card-header-forest">Corrective actions for failed items <small>(BR4 / BR5)</small></div>
    <div class="card-body">
    <?php if (!$failedRows): ?><p class="text-muted mb-0">No failed items — nothing to correct. (Save results first if you just changed a result.)</p><?php endif; ?>
    <?php foreach ($failedRows as $d): $cid = $d['checklist_item_id']; ?>
      <div class="border rounded p-3 mb-3">
        <div class="fw-semibold"><?= e($d['checklist_item_name']) ?> <?= badge('Fail') ?></div>
        <div class="small text-muted mb-2"><?= e($d['finding_note'] ?? '') ?></div>
        <?php foreach ($acts[$cid] ?? [] as $a): ?>
          <div class="small mb-1"><strong><?= e($a['action_id']) ?></strong> &middot; <?= e($a['responsible_person']) ?> &middot; due <?= e($a['due_date']) ?>
            &middot; <?= badge($a['status']) ?><?= $a['completion_date'] ? ' &middot; completed ' . e($a['completion_date']) : '' ?></div>
        <?php endforeach; ?>
        <form method="post" class="row g-2 mt-1">
          <?= csrf_field() ?><input type="hidden" name="do" value="add_action"><input type="hidden" name="checklist_item_id" value="<?= e($cid) ?>">
          <div class="col-md-5"><input name="responsible_person" class="form-control form-control-sm" placeholder="Responsible person" required maxlength="80"></div>
          <div class="col-md-3"><input type="date" name="due_date" class="form-control form-control-sm" required min="<?= e($ins['inspection_date']) ?>"></div>
          <div class="col-md-4"><button class="btn btn-sm btn-outline-success">+ Create corrective action</button></div>
        </form>
      </div>
    <?php endforeach; ?>
    </div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
