<?php
// Shared page header + navigation. Set these before including it:
//   $pageTitle  (string)   $activeNav (string)   $fullWidth (bool, optional)
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$role      = current_role();

function nav_item(string $key, string $path, string $label): void
{
    global $activeNav;
    $active = $activeNav === $key ? ' active' : '';
    echo '<li class="nav-item"><a class="nav-link' . $active . '" href="' . e(url($path)) . '">' . e($label) . '</a></li>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — MK Engineering</title>
    <link href="<?= e(vendor_url('bootstrap.min.css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/theme.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-mk">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('index.php')) ?>"><span class="brand-mark">MK</span>Engineering</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <?php if ($role === 'admin'): ?>
                    <?php nav_item('dashboard', 'admin/dashboard.php', 'Dashboard'); ?>
                    <?php nav_item('products', 'admin/products/list.php', 'Products'); ?>
                    <?php nav_item('services', 'admin/services/list.php', 'Services'); ?>
                    <?php nav_item('orders', 'staff/orders.php', 'Orders'); ?>
                    <?php nav_item('inquiries', 'staff/inquiries.php', 'Inquiries'); ?>
                    <?php nav_item('customers', 'staff/customers.php', 'Customers'); ?>
                    <?php nav_item('staff', 'admin/staff/list.php', 'Staff'); ?>
                    <?php nav_item('reports', 'admin/reports.php', 'Reports'); ?>
                <?php elseif ($role === 'staff'): ?>
                    <?php nav_item('dashboard', 'staff/dashboard.php', 'Dashboard'); ?>
                    <?php nav_item('new-order', 'staff/create_order.php', 'New Order'); ?>
                    <?php nav_item('orders', 'staff/orders.php', 'Orders'); ?>
                    <?php nav_item('inquiries', 'staff/inquiries.php', 'Inquiries'); ?>
                    <?php nav_item('customers', 'staff/customers.php', 'Customers'); ?>
                <?php elseif ($role === 'customer'): ?>
                    <?php nav_item('account', 'customer/dashboard.php', 'My Account'); ?>
                    <?php nav_item('browse', 'browse.php', 'Products & Services'); ?>
                    <?php nav_item('inquiry', 'inquiry.php', 'Make an Inquiry'); ?>
                <?php else: ?>
                    <?php nav_item('home', 'index.php', 'Home'); ?>
                    <?php nav_item('browse', 'browse.php', 'Products & Services'); ?>
                    <?php nav_item('inquiry', 'inquiry.php', 'Make an Inquiry'); ?>
                    <?php nav_item('track', 'track.php', 'Track an Inquiry'); ?>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($role): ?>
                    <span class="text-white-50 small"><?= e($_SESSION['name'] ?? '') ?><?= $role === 'customer' ? '' : ' (' . e($role) . ')' ?></span>
                    <a href="<?= e(url('logout.php')) ?>" class="btn btn-sm btn-outline-light">Logout</a>
                <?php else: ?>
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-sm btn-outline-light">Register</a>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-sm btn-primary">Log in</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="<?= empty($fullWidth) ? 'container py-4' : '' ?>">
<?php if (empty($fullWidth)) { render_flash(); } ?>
