<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect(dashboard_path());

const DUMMY_HASH = '$2y$10$abcdefghijklmnopqrstuuK5mQ0xv3Xb1Zq0m2m8Qy6l8vE7mQmQe'; // equalizes timing for unknown users
$error = ''; $info = '';
if (($_GET['msg'] ?? '') === 'loggedout') $info = 'You have been logged out.';
if (($_GET['msg'] ?? '') === 'registered') $info = 'Registration successful. Please log in.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $error = 'Too many failed attempts. Try again in a few minutes.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $st = db()->prepare('SELECT user_id, username, password_hash, role, inspector_id FROM users WHERE username = ?');
        $st->execute([$username]);
        $u = $st->fetch();
        $ok = password_verify($password, $u['password_hash'] ?? DUMMY_HASH) && $u;
        if ($ok) {
            session_regenerate_id(true);                       // prevent session fixation
            $_SESSION = ['user_id' => $u['user_id'], 'username' => $u['username'],
                         'role' => $u['role'], 'inspector_id' => $u['inspector_id']];
            redirect(dashboard_path());
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 300; $_SESSION['fails'] = 0; }
        $error = 'Invalid username or password.';              // generic message
    }
}
$title = 'Login'; require __DIR__ . '/includes/header.php';
?>
<div class="container">
  <div class="card auth-card">
    <div class="card-header card-header-forest"><h5 class="mb-0">Sign in</h5></div>
    <div class="card-body">
      <?php if ($info): ?><div class="alert alert-success"><?= e($info) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Username</label>
          <input name="username" class="form-control" required maxlength="30"></div>
        <div class="mb-3"><label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required></div>
        <button class="btn btn-success w-100">Login</button>
      </form>
      <p class="text-center mt-3 mb-0 small">New inspector? <a href="register.php">Register here</a></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
