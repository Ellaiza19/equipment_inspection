<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect(dashboard_path());

$errors = []; $old = ['username' => '', 'full_name' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['username']  = trim($_POST['username'] ?? '');
    $old['full_name'] = trim($_POST['full_name'] ?? '');
    $pw  = $_POST['password'] ?? '';
    $pw2 = $_POST['confirm'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $old['username'])) $errors[] = 'Username: 4-30 letters, numbers or underscore.';
    if (!preg_match("/^[A-Za-z .'-]{2,80}$/", $old['full_name'])) $errors[] = 'Enter a valid full name (letters only, 2-80 chars).';
    if (strlen($pw) < 8 || !preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw) || !preg_match('/\d/', $pw))
        $errors[] = 'Password must be 8+ characters with upper-case, lower-case and a number.';
    if ($pw !== $pw2) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {   // stored procedure: inspector + user created in ONE transaction; role is always Inspector
            $st = db()->prepare('CALL sp_register_inspector(?,?,?,@new_inspector)');
            $st->execute([$old['username'], password_hash($pw, PASSWORD_DEFAULT), $old['full_name']]);
            $st->closeCursor();
            redirect('login.php?msg=registered');
        } catch (PDOException $ex) { $errors[] = db_error_message($ex); }
    }
}
$title = 'Register'; require __DIR__ . '/includes/header.php';
?>
<div class="container">
  <div class="card auth-card">
    <div class="card-header card-header-forest"><h5 class="mb-0">Inspector registration</h5></div>
    <div class="card-body">
      <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Full name</label>
          <input name="full_name" class="form-control" required maxlength="80" value="<?= e($old['full_name']) ?>"></div>
        <div class="mb-3"><label class="form-label">Username</label>
          <input name="username" class="form-control" required maxlength="30" value="<?= e($old['username']) ?>"></div>
        <div class="mb-3"><label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Confirm password</label>
          <input type="password" name="confirm" class="form-control" required></div>
        <button class="btn btn-success w-100">Create account</button>
      </form>
      <p class="text-center mt-3 mb-0 small">Already registered? <a href="login.php">Login</a></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
