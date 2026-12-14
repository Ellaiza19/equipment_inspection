<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
}

// Base URL of the project folder (works for /equipment_inspection under htdocs)
function base_url(string $path = ''): string {
    $root = str_replace('\\', '/', dirname(__DIR__));
    $doc  = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));
    return substr($root, strlen($doc)) . '/' . ltrim($path, '/');
}

function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function redirect(string $path): never { header('Location: ' . base_url($path)); exit; }

function is_logged_in(): bool { return !empty($_SESSION['user_id']); }

function current_role(): ?string { return $_SESSION['role'] ?? null; }

function dashboard_path(): string {
    return current_role() === 'Admin' ? 'admin/dashboard.php' : 'inspector/dashboard.php';
}

/* ---- Server-side access control (RBAC) ---- */
function require_login(): void {
    if (!is_logged_in()) redirect('login.php');
    // Re-check the account still exists and role has not changed (DB is the source of truth)
    $st = db()->prepare('SELECT role, inspector_id FROM users WHERE user_id = ?');
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u) { logout_user(); redirect('login.php'); }
    $_SESSION['role'] = $u['role'];
    $_SESSION['inspector_id'] = $u['inspector_id'];
}

function require_role(string ...$roles): void {
    require_login();
    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        require __DIR__ . '/403.php';
        exit;
    }
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---- CSRF ---- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(400); exit('Invalid request (CSRF check failed).'); }
}
