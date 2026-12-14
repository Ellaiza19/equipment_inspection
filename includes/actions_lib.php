<?php
/** Shared by admin/actions.php and inspector/actions.php. $scope = inspector_id to restrict to, or null for all. */
function handle_action_update(PDO $pdo, ?string $scope, string $backPath): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['do'] ?? '') !== 'update_action') return;
    csrf_check();
    $id = $_POST['action_id'] ?? ''; $status = $_POST['status'] ?? ''; $done = trim($_POST['completion_date'] ?? '');
    try {
        $st = $pdo->prepare('SELECT ca.action_id, i.inspection_date, i.inspector_id FROM corrective_action ca
                             JOIN inspection i ON i.inspection_no = ca.inspection_no WHERE ca.action_id = ?');
        $st->execute([$id]); $row = $st->fetch();
        if (!$row || ($scope !== null && $row['inspector_id'] !== $scope)) { http_response_code(403); require __DIR__ . '/403.php'; exit; }
        if (!in_array($status, STATUSES, true)) throw new UserError('Invalid status.');
        if ($status === 'Closed') {
            if ($done === '') $done = null;                    // trigger stamps today's date (BR5)
            elseif (!valid_date($done) || $done < $row['inspection_date'] || $done > date('Y-m-d'))
                throw new UserError('Completion date must be between the inspection date and today.');
        } else $done = null;
        $cp = $pdo->prepare('CALL sp_update_action_status(?,?,?)');             // stored procedure (transaction)
        $cp->execute([$id, $status, $done]); $cp->closeCursor();
        flash('success', "Action $id updated to $status.");
    } catch (UserError $ex) { flash('danger', $ex->getMessage());
    } catch (PDOException $ex)     { flash('danger', db_error_message($ex)); }
    redirect($backPath);
}

function render_actions(array $rows, bool $showInspector): void { ?>
<div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">
  <thead><tr><th>Action</th><th>Inspection</th><th>Equipment</th><?php if ($showInspector): ?><th>Inspector</th><?php endif; ?>
    <th>Failed item / finding</th><th>Responsible</th><th>Due</th><th>Status &amp; update</th></tr></thead><tbody>
  <?php foreach ($rows as $a): ?>
    <tr class="<?= $a['is_overdue'] ? 'table-danger' : '' ?>">
      <td><?= e($a['action_id']) ?></td>
      <td><a href="<?= e(base_url('inspection_view.php?no=' . urlencode($a['inspection_no']))) ?>"><?= e($a['inspection_no']) ?></a></td>
      <td><?= e($a['equipment_name']) ?><br><small class="text-muted"><?= e($a['installation_area']) ?></small></td>
      <?php if ($showInspector): ?><td><?= e($a['inspector_name']) ?></td><?php endif; ?>
      <td><?= e($a['checklist_item_name']) ?><br><small class="text-muted"><?= e($a['finding_note'] ?? '') ?></small></td>
      <td><?= e($a['responsible_person']) ?></td>
      <td><?= e($a['due_date']) ?><?= $a['is_overdue'] ? ' <span class="badge text-bg-danger">Overdue ' . (int)$a['days_overdue'] . 'd</span>' : '' ?></td>
      <td>
        <form method="post" class="d-flex flex-wrap gap-1 align-items-center">
          <?= csrf_field() ?><input type="hidden" name="do" value="update_action"><input type="hidden" name="action_id" value="<?= e($a['action_id']) ?>">
          <select name="status" class="form-select form-select-sm w-auto">
            <?php foreach (STATUSES as $s): ?><option <?= $s === $a['status'] ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
          </select>
          <input type="date" name="completion_date" class="form-control form-control-sm w-auto" value="<?= e($a['completion_date'] ?? '') ?>" max="<?= date('Y-m-d') ?>" title="Completion date (used when Closed; blank = today)">
          <button class="btn btn-sm btn-success">Save</button>
        </form>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-3">No corrective actions found.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php }
