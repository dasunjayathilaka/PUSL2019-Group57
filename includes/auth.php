<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** Logged-in user array from the session, or null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function current_user_id(): int
{
    return (int) ($_SESSION['user']['user_id'] ?? 0);
}

/** Where each role lands after logging in. */
function role_home(string $role): string
{
    return BASE_URL . '/' . $role . '/index.php';
}

/** Blocks the page unless the user is logged in with one of the given roles. */
function require_role(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect(BASE_URL . '/login.php');
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        flash('error', 'You do not have permission to open that page.');
        redirect(role_home($user['role']));
    }
    return $user;
}

/** Verifies credentials, stores the user in the session and returns an error or null. */
function attempt_login(string $email, string $password): ?string
{
    $user = db_one('SELECT user_id, email, password_hash, role, account_status FROM users WHERE email = ?', [$email]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return 'Incorrect email or password.';
    }
    if ($user['account_status'] !== 'active') {
        return 'Your account is ' . $user['account_status'] . '. Please contact support.';
    }

    session_regenerate_id(true);            // prevents session fixation
    $_SESSION['user'] = [
        'user_id' => (int) $user['user_id'],
        'email'   => $user['email'],
        'role'    => $user['role'],
        'name'    => display_name_for((int) $user['user_id'], $user['role']),
    ];
    db_exec('UPDATE users SET last_login = NOW() WHERE user_id = ?', [$user['user_id']]);
    return null;
}

/** Looks up the friendly name stored in the sub-class table. */
function display_name_for(int $userId, string $role): string
{
    switch ($role) {
        case 'freelancer': $sql = 'SELECT full_name FROM freelancers WHERE freelancer_id = ?'; break;
        case 'client':     $sql = 'SELECT display_name FROM clients WHERE client_id = ?'; break;
        default:           $sql = 'SELECT full_name FROM staff WHERE staff_id = ?';
    }
    return (string) (db_value($sql, [$userId]) ?? 'User');
}

/* ---------------- CSRF protection ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Call at the top of every POST handler. */
function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}
