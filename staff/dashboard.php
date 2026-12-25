<?php
// Staff dashboard.
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin']);

$pageTitle = 'Staff Dashboard';
$activeNav = 'dashboard';

$ordersToday      = $pdo->query("SELECT COUNT(*) FROM Orders WHERE order_date = CURDATE()")->fetchColumn();
$pendingInquiries = $pdo->query("SELECT COUNT(*) FROM Inquiries WHERE status = 'pending'")->fetchColumn();
$lowStockCount    = $pdo->query("SELECT COUNT(*) FROM Products WHERE quantity_in_stock < reorder_level")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><h3>Staff Dashboard</h3></div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card stat-card"><div class="card-body">
        <div class="label">Orders today</div><div class="value"><?= (int) $ordersToday ?></div>
    </div></div></div>
    <div class="col-md-4"><div class="card stat-card <?= $pendingInquiries ? 'warn' : '' ?>"><div class="card-body">
        <div class="label">Pending inquiries</div><div class="value"><?= (int) $pendingInquiries ?></div>
    </div></div></div>
    <div class="col-md-4"><div class="card stat-card <?= $lowStockCount ? 'warn' : '' ?>"><div class="card-body">
        <div class="label">Low-stock items</div><div class="value"><?= (int) $lowStockCount ?></div>
    </div></div></div>
</div>

<div class="row g-3">
    <?php
    $tiles = [
        ['New order',         'Record a sale of products and/or services and generate an invoice.', 'staff/create_order.php'],
        ['Customer inquiries','View inquiries from the website and update their status.',          'staff/inquiries.php'],
        ['Customers',         'Register a walk-in or phone customer.',                              'staff/customers.php'],
        ['Order history',     'Look up past orders and print invoices.',                            'staff/orders.php'],
    ];
    foreach ($tiles as [$title, $text, $path]): ?>
        <div class="col-md-6 col-lg-3">
            <a href="<?= e(url($path)) ?>" class="text-decoration-none">
                <div class="card tile"><div class="card-body">
                    <h5><?= e($title) ?></h5>
                    <p class="text-muted mb-0"><?= e($text) ?></p>
                </div></div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
