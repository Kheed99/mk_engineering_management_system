<?php
// Startup file included by every page: session, database and helper functions.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

/** Escape a value for safe output in HTML (prevents XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Use the local copy of a library in assets/vendor when present, otherwise the CDN link. */
function vendor_url(string $file, string $cdn): string
{
    return is_file(__DIR__ . '/../assets/vendor/' . $file) ? url('assets/vendor/' . $file) : $cdn;
}

/** Build a full path from BASE_URL. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Redirect to a page inside the project and stop the script. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Format an amount as Kwacha. */
function money($amount): string
{
    return 'K' . number_format((float) $amount, 2);
}

/** Role of the logged-in user (admin, staff or customer), or null for a visitor. */
function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

/** Allow the page only for the given roles; anyone else is sent to the login page. */
function require_role(array $roles): void
{
    if (!in_array(current_role(), $roles, true)) {
        redirect('login.php');
    }
}

/** Home page for the current role. */
function dashboard_path(): string
{
    switch (current_role()) {
        case 'admin':    return 'admin/dashboard.php';
        case 'customer': return 'customer/dashboard.php';
        default:         return 'staff/dashboard.php';
    }
}


/** Reference shown to customers, e.g. INQ-0007 or QUO-0003. */
function ref_code(string $prefix, int $id): string
{
    return sprintf('%s-%04d', $prefix, $id);
}

/** Read a reference such as "INQ-0007", "inq 7" or "7" and return the number. */
function parse_ref(string $text, string $prefix = 'INQ'): ?int
{
    if (preg_match('/^\s*(?:' . preg_quote($prefix, '/') . '[\s-]*)?(\d{1,9})\s*$/i', $text, $m)) {
        return (int) $m[1];
    }
    return null;
}

/** Digits only; a local Zambian number (0977...) becomes 260977... for WhatsApp links. */
function whatsapp_digits(?string $number): string
{
    $d = preg_replace('/\D+/', '', (string) $number);
    if (strlen($d) === 10 && $d[0] === '0') {
        $d = '260' . substr($d, 1);
    }
    return $d;
}

/** True when two phone numbers are the same even if typed differently. */
function same_number(?string $a, ?string $b): bool
{
    $x = whatsapp_digits($a);
    $y = whatsapp_digits($b);
    return $x !== '' && $x === $y;
}

/** Customer-friendly wording for an inquiry status. */
function inquiry_status_label(string $status): string
{
    return ['pending' => 'Received', 'contacted' => 'In progress', 'closed' => 'Completed'][$status] ?? $status;
}

/** A quotation still marked "sent" after its valid-until date is treated as expired. */
function quotation_state(array $q): string
{
    if ($q['status'] === 'sent' && $q['valid_until'] < date('Y-m-d')) {
        return 'expired';
    }
    return $q['status'];
}

/** Coloured status label for a quotation. */
function quotation_badge(string $state): string
{
    $map = ['sent' => ['text-bg-primary', 'Awaiting your reply'], 'accepted' => ['text-bg-success', 'Accepted'],
            'declined' => ['text-bg-secondary', 'Declined'], 'expired' => ['text-bg-warning', 'Expired']];
    [$class, $label] = $map[$state] ?? ['text-bg-light', $state];
    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
}


/** Per-session token that proves a form was submitted from this site. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Hidden form field holding the CSRF token. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Reject a POST request that does not carry the right CSRF token. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        die('Invalid or expired form. Go back, refresh the page and try again.');
    }
}


/** Store a one-time message to show on the next page. */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

/** Show and clear the stored one-time messages. */
function render_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$type, $message]) {
        echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">'
            . e($message)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
}

/** Read a non-negative whole number from form input, or null if invalid. */
function whole_number($value): ?int
{
    $n = filter_var($value, FILTER_VALIDATE_INT);
    return ($n === false || $n < 0) ? null : $n;
}

/** Read a non-negative amount from form input, or null if invalid. */
function money_amount($value): ?float
{
    if (!is_numeric($value) || (float) $value < 0) {
        return null;
    }
    return round((float) $value, 2);
}

/** Read a positive amount with up to 2 decimals (for kW or m²), or null if invalid. */
function decimal_qty($value, float $max = 100000): ?float
{
    $value = trim((string) $value);
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value)) {
        return null;
    }
    $n = (float) $value;
    return ($n > 0 && $n <= $max) ? $n : null;
}

/** Quantity without useless zeros: 5.00 -> "5", 5.50 -> "5.5". */
function qty_text($qty): string
{
    return rtrim(rtrim(number_format((float) $qty, 2, '.', ''), '0'), '.');
}

/** Quantity with its unit when the service has one: "5.5 kW", or just "2". */
function qty_with_unit($qty, ?string $unit): string
{
    return qty_text($qty) . ($unit ? ' ' . $unit : '');
}

/** What the customer is asked to enter for a unit: kW -> "Inverter size", m² -> "Building area". */
function unit_hint(?string $unit): string
{
    return ['kW' => 'Inverter size', 'm²' => 'Building area'][(string) $unit] ?? 'Quantity';
}

/** Price shown for a service: "K1,200 per kW" for unit services, "From K500" for fixed-price jobs. */
function rate_text(array $service): string
{
    return empty($service['unit'])
        ? 'From ' . money($service['rate'])
        : money($service['rate']) . ' per ' . $service['unit'];
}

/** URL of a photo in assets/pictures (or a sub-folder such as "services"), or null when there is none. The stored name may omit the extension. */
function catalogue_image_url(?string $file, string $folder = ''): ?string
{
    $file = basename(trim((string) $file));
    if ($file === '') {
        return null;
    }
    $sub = $folder === '' ? '' : trim($folder, '/') . '/';
    $dir = __DIR__ . '/../assets/pictures/' . $sub;
    $candidates = [$file];
    foreach (['jpg', 'jpeg', 'png', 'webp', 'jfif', 'gif', 'avif'] as $ext) {
        $candidates[] = $file . '.' . $ext;
    }
    foreach ($candidates as $name) {
        if (is_file($dir . $name)) {
            return url('assets/pictures/' . $sub . rawurlencode($name));
        }
    }
    return null;
}

/** Product photo URL, or null when the product has none. */
function product_image_url(?string $file): ?string
{
    return catalogue_image_url($file);
}

/** Service photo URL (assets/pictures/services), or null when the service has none. */
function service_image_url(?string $file): ?string
{
    return catalogue_image_url($file, 'services');
}

/** Validate and save an uploaded photo into assets/pictures (or a sub-folder). Returns the stored file name, or null if no file was chosen. */
function save_uploaded_image(array $file, string $baseName, string $folder = ''): ?string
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
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('The photo must be a JPG, PNG or WebP image.');
    }
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($baseName)), '-') ?: 'item';
    $name = $slug . '-' . bin2hex(random_bytes(3)) . '.' . $types[$info[2]];
    $dir  = __DIR__ . '/../assets/pictures/' . ($folder === '' ? '' : trim($folder, '/') . '/');
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('The pictures folder could not be created.');
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        throw new RuntimeException('The photo could not be saved.');
    }
    return $name;
}

