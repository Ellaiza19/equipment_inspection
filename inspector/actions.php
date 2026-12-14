<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/actions_lib.php';
require_role('Inspector');
$pdo = db(); $iid = $_SESSION['inspector_id'];
handle_action_update($pdo, $iid, 'inspector/actions.php');

$st = $pdo->prepare('SELECT * FROM vw_corrective_action_detail WHERE inspector_id = ? ORDER BY is_overdue DESC, due_date');
$st->execute([$iid]); $rows = $st->fetchAll();
$title = 'My Corrective Actions'; require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <h3 class="text-success mb-3">My Corrective Actions</h3>
  <?php show_flash(); ?>
  <div class="card"><?php render_actions($rows, false); ?></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
