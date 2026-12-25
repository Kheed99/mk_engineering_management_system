<?php
// Admin dashboard: key figures and shortcuts.
require __DIR__ . '/../includes/init.php';
require_role(['admin']);

$pageTitle = 'Admin Dashboard';
$activeNav = 'dashboard';

$todayRevenue     = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM Orders WHERE order_date = CURDATE()")->fetchColumn();
$lowStockCount    = $pdo->query("SELECT COUNT(*) FROM Products WHERE quantity_in_stock < reorder_level")->fetchColumn();
$pendingInquiries = $pdo->query("SELECT COUNT(*) FROM Inquiries WHERE status = 'pending'")->fetchColumn();
$staffCount       = $pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'staff'")->fetchColumn();

$recentOrders = $pdo->query(
    "SELECT o.order_id, o.order_date, o.total_amount, c.name AS client_name
     FROM Orders o JOIN Clients c ON o.client_id = c.client_id
     ORDER BY o.order_id DESC LIMIT 5"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><h3>Admin Dashboard</h3></div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="card-body">
        <div class="label">Today's revenue</div><div class="value"><?= e(money($todayRevenue)) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card <?= $lowStockCount ? 'warn' : '' ?>"><div class="card-body">
        <div class="label">Low-stock items</div><div class="value"><?= (int) $lowStockCount ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card <?= $pendingInquiries ? 'warn' : '' ?>"><div class="card-body">
        <div class="label">Pending inquiries</div><div class="value"><?= (int) $pendingInquiries ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><div class="card-body">
        <div class="label">Staff accounts</div><div class="value"><?= (int) $staffCount ?></div>
    </div></div></div>
</div>

<div class="row g-3 mb-4">
    <?php
    $tiles = [
        ['Products',         'Manage stock items and prices.',            'admin/products/list.php'],
        ['Services',         'Manage services and rates.',                'admin/services/list.php'],
        ['Staff accounts',   'Create and manage staff logins.',           'admin/staff/list.php'],
        ['Reports',          'Revenue, top sellers, low stock.',          'admin/reports.php'],
        ['Inquiries',        'Follow up on customer inquiries.',          'staff/inquiries.php'],
        ['New order',        'Record a sale and generate an invoice.',    'staff/create_order.php'],
    ];
    foreach ($tiles as [$title, $text, $path]): ?>
        <div class="col-md-6 col-lg-4">
            <a href="<?= e(url($path)) ?>" class="text-decoration-none">
                <div class="card tile"><div class="card-body">
                    <h5><?= e($title) ?></h5>
                    <p class="text-muted mb-0"><?= e($text) ?></p>
                </div></div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-body">
        <h5>Recent orders</h5>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td>#<?= (int) $o['order_id'] ?></td>
                        <td><?= e($o['client_name']) ?></td>
                        <td><?= e($o['order_date']) ?></td>
                        <td class="text-end"><?= e(money($o['total_amount'])) ?></td>
                        <td class="text-end"><a href="<?= e(url('staff/order_invoice.php?id=' . (int) $o['order_id'])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentOrders): ?><tr><td colspan="5" class="text-muted">No orders yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
