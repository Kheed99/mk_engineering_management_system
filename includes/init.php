<?php
// Loaded at the top of every page: session, database, and small helper functions.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

/** Escape text for safe output in HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Use a local copy of a front-end library from assets/vendor/ when it exists (works offline),
 * otherwise fall back to the CDN link.
 */
function vendor_url(string $file, string $cdn): string
{
    return is_file(__DIR__ . '/../assets/vendor/' . $file) ? url('assets/vendor/' . $file) : $cdn;
}

/** Build a URL inside the project, e.g. url('admin/dashboard.php'). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function money($amount): string
{
    return 'K' . number_format((float) $amount, 2);
}

/** Role of the logged-in user: 'admin', 'staff', or null for a visitor. */
function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

/** Send visitors without one of the allowed roles back to the login page. */
function require_role(array $roles): void
{
    if (!in_array(current_role(), $roles, true)) {
        redirect('login.php');
    }
}

function dashboard_path(): string
{
    return current_role() === 'admin' ? 'admin/dashboard.php' : 'staff/dashboard.php';
}

/* ---------- CSRF protection for every form that changes data ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        die('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

/* ---------- One-time messages shown after a redirect ---------- */

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function render_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$type, $message]) {
        echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">'
            . e($message)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
}

/** Read a non-negative whole number from a form value, or null if invalid. */
function whole_number($value): ?int
{
    $n = filter_var($value, FILTER_VALIDATE_INT);
    return ($n === false || $n < 0) ? null : $n;
}

/** Read a non-negative money amount from a form value, or null if invalid. */
function money_amount($value): ?float
{
    if (!is_numeric($value) || (float) $value < 0) {
        return null;
    }
    return round((float) $value, 2);
}
