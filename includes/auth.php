<?php
// Include this first on every page.
require_once __DIR__ . '/../config/db.php';

ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

function setting(string $key, string $default = ''): string
{
    $q = db()->prepare('SELECT setting_value FROM shop_settings WHERE setting_key = ?');
    $q->execute([$key]);
    $value = $q->fetchColumn();
    return $value === false ? $default : $value;
}

// Session timeout
if (isset($_SESSION['user_id'])) {
    $limit = 60 * (int) setting('session_timeout_minutes', '30');
    if (time() - ($_SESSION['last_seen'] ?? 0) > $limit) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', 'Your session expired. Please log in again.');
    } else {
        $_SESSION['last_seen'] = time();
    }
}

// Makes text safe to print, so nobody can inject code into the page.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $page): void
{
    header('Location: ' . $page);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

// Each role has its own dashboard. Until a teammate's page exists, show the home page.
function dashboard_page(string $role): string
{
    $page = "$role/dashboard.php";
    return is_file(__DIR__ . "/../$page") ? $page : 'index.php';
}

// CSRF token: a secret in each form, so other websites cannot send it for the user.
function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent) || $sent === '') {
        http_response_code(400);
        exit('Invalid request. Go back, refresh the page and try again.');
    }
}

// Usage: require_role('owner'); or require_role('barber', 'owner');
// For pages in a subfolder, pass the path to login in LOGIN_PAGE first.
// Checked on the server: is the person logged in, and is the role allowed?
function require_role(string ...$roles): void
{
    $login = defined('LOGIN_PAGE') ? LOGIN_PAGE : '../login.php';
    if (!isset($_SESSION['user_id'])) {
        flash('warning', 'Please log in first.');
        redirect($login);
    }
    $q = db()->prepare('SELECT r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id
                        WHERE u.user_id = ? AND u.status = "active"');
    $q->execute([$_SESSION['user_id']]);
    if (!in_array($q->fetchColumn(), $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to view this page.');
    }
}
