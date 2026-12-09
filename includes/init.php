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

/** Role of the logged-in user: 'admin', 'staff', 'customer', or null for a visitor. */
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
    switch (current_role()) {
        case 'admin':    return 'admin/dashboard.php';
        case 'customer': return 'customer/dashboard.php';
        default:         return 'staff/dashboard.php';
    }
}

/* ---------- Reference codes and contact helpers ---------- */

/** Customer-facing reference for an inquiry id: 7 -> "INQ-0007". Quotations use "QUO-0003". */
function ref_code(string $prefix, int $id): string
{
    return sprintf('%s-%04d', $prefix, $id);
}

/** "INQ-0007", "inq 7" or "7" -> 7 (or null). */
function parse_ref(string $text, string $prefix = 'INQ'): ?int
{
    if (preg_match('/^\s*(?:' . preg_quote($prefix, '/') . '[\s-]*)?(\d{1,9})\s*$/i', $text, $m)) {
        return (int) $m[1];
    }
    return null;
}

/** Only the digits of a phone number, with a Zambian local number (0977...) turned into 260977... for WhatsApp links. */
function whatsapp_digits(?string $number): string
{
    $d = preg_replace('/\D+/', '', (string) $number);
    if (strlen($d) === 10 && $d[0] === '0') {
        $d = '260' . substr($d, 1);
    }
    return $d;
}

/** Same number typed differently ("+260 977 123456" vs "0977123456") compares equal. */
function same_number(?string $a, ?string $b): bool
{
    $x = whatsapp_digits($a);
    $y = whatsapp_digits($b);
    return $x !== '' && $x === $y;
}

/** Friendly wording of an inquiry status for customers. */
function inquiry_status_label(string $status): string
{
    return ['pending' => 'Received', 'contacted' => 'In progress', 'closed' => 'Completed'][$status] ?? $status;
}

/** Quotation status as shown to people: a "sent" quotation past its date reads "Expired". */
function quotation_state(array $q): string
{
    if ($q['status'] === 'sent' && $q['valid_until'] < date('Y-m-d')) {
        return 'expired';
    }
    return $q['status'];
}

function quotation_badge(string $state): string
{
    $map = ['sent' => ['text-bg-primary', 'Awaiting your reply'], 'accepted' => ['text-bg-success', 'Accepted'],
            'declined' => ['text-bg-secondary', 'Declined'], 'expired' => ['text-bg-warning', 'Expired']];
    [$class, $label] = $map[$state] ?? ['text-bg-light', $state];
    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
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

/**
 * Product photos live in assets/pictures/. The database stores only the file name.
 * The name may be given with its extension ("MCB.jpg") or without ("MCB"): we look for the file either way.
 * Returns the public URL, or null when the product has no photo (the page then shows a placeholder).
 */
function product_image_url(?string $file): ?string
{
    $file = basename(trim((string) $file));          // basename() blocks "../" tricks
    if ($file === '') {
        return null;
    }
    $dir = __DIR__ . '/../assets/pictures/';
    $candidates = [$file];
    foreach (['jpg', 'jpeg', 'png', 'webp', 'jfif', 'gif', 'avif'] as $ext) {
        $candidates[] = $file . '.' . $ext;
    }
    foreach ($candidates as $name) {
        if (is_file($dir . $name)) {
            return url('assets/pictures/' . rawurlencode($name));
        }
    }
    return null;
}

/**
 * Save an uploaded product photo into assets/pictures/ and return the stored file name.
 * Returns null when no file was chosen. Throws RuntimeException with a friendly message when the file is not acceptable.
 */
function save_uploaded_image(array $file, string $baseName): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The photo could not be uploaded. Try a smaller file.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('The photo must be 2 MB or smaller.');
    }
    $info = @getimagesize($file['tmp_name']);        // reads the real file contents, not just the name
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('The photo must be a JPG, PNG or WebP image.');
    }
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($baseName)), '-') ?: 'item';
    $name = $slug . '-' . bin2hex(random_bytes(3)) . '.' . $types[$info[2]];
    $dir  = __DIR__ . '/../assets/pictures/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('The pictures folder could not be created.');
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        throw new RuntimeException('The photo could not be saved.');
    }
    return $name;
}

