<?php
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }

function show_flash(): void {
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        echo '<div class="alert alert-' . e($t) . ' alert-dismissible fade show">' . e($m)
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);
}

function badge(string $s): string {
    $c = ['Open' => 'danger', 'In Progress' => 'warning text-dark', 'Closed' => 'success',
          'Pass' => 'success', 'Fail' => 'danger', 'Not Applicable' => 'secondary'][$s] ?? 'secondary';
    return '<span class="badge text-bg-' . $c . '">' . e($s) . '</span>';
}

/** Next ID such as EQ-04 / CA-07 (call inside a transaction for row locking when possible). */
function next_id(PDO $pdo, string $table, string $col, string $prefix, int $width = 2): string {
    $allowed = ['equipment' => 'equipment_id', 'checklist_item' => 'checklist_item_id',
                'inspection' => 'inspection_no', 'corrective_action' => 'action_id'];
    if (($allowed[$table] ?? null) !== $col) throw new InvalidArgumentException('bad id source');
    $start = strlen($prefix) + 1;
    $max = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING($col, $start) AS UNSIGNED)), 0) FROM $table FOR UPDATE")->fetchColumn();
    return $prefix . str_pad((string)($max + 1), $width, '0', STR_PAD_LEFT);
}

function valid_date(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

/** Turn a DB error into a safe message (trigger messages are shown, others are logged). */
function db_error_message(PDOException $e): string {
    $code = (int)($e->errorInfo[1] ?? 0);
    if ($code === 1644) return (string)$e->errorInfo[2];                 // our SIGNAL messages
    if ($code === 1451) return 'Cannot delete: this record is still used by other records.';
    if ($code === 1062) return 'That value already exists.';
    if ($code === 4025 || $code === 3819) return 'Data rule violated (e.g. a closed action needs a completion date).';
    error_log($e->getMessage());
    return 'A database error occurred. Please try again.';
}

const RESULTS  = ['Pass', 'Fail', 'Not Applicable'];
const STATUSES = ['Open', 'In Progress', 'Closed'];

function str_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s); }

/** Validation problem meant to be shown to the user (kept separate from PDOException, which extends RuntimeException). */
class UserError extends Exception {}

/** Run a stored procedure / query that returns rows (CALL ...), and free the cursor. */
function call_rows(PDO $pdo, string $sql, array $params = []): array {
    $st = $pdo->prepare($sql); $st->execute($params);
    $rows = $st->fetchAll(); $st->closeCursor();
    return $rows;
}
