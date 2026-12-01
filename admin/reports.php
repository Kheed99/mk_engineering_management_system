<?php
require __DIR__ . '/../includes/init.php';
require_role(['admin']);   // revenue figures are admin-only

$pageTitle = 'Reports';
$activeNav = 'reports';

// 1. Revenue per month (last 12 months that have orders)
$revenue = $pdo->query(
    "SELECT DATE_FORMAT(order_date, '%Y-%m') AS month, COUNT(*) AS orders, SUM(total_amount) AS revenue
     FROM Orders
     GROUP BY DATE_FORMAT(order_date, '%Y-%m')
     ORDER BY month DESC
     LIMIT 12"
)->fetchAll();

// 2. Top-selling products (JOIN + GROUP BY)
$topProducts = $pdo->query(
    "SELECT p.name, SUM(op.quantity) AS units_sold, SUM(op.quantity * op.unit_price) AS revenue
     FROM OrderProducts op
     JOIN Products p ON op.product_id = p.product_id
     GROUP BY p.product_id, p.name
     ORDER BY units_sold DESC
     LIMIT 5"
)->fetchAll();

// 3. Most-requested services
$topServices = $pdo->query(
    "SELECT s.name, SUM(os.quantity) AS times_ordered, SUM(os.quantity * os.rate) AS revenue
     FROM OrderServices os
     JOIN Services s ON os.service_id = s.service_id
     GROUP BY s.service_id, s.name
     ORDER BY times_ordered DESC
     LIMIT 5"
)->fetchAll();

// 4. Low stock
$lowStock = $pdo->query(
    "SELECT name, quantity_in_stock, reorder_level
     FROM Products
     WHERE quantity_in_stock < reorder_level
     ORDER BY quantity_in_stock ASC"
)->fetchAll();

// 5. Inquiries by status
$inquiryStatus = $pdo->query(
    "SELECT status, COUNT(*) AS total FROM Inquiries GROUP BY status ORDER BY FIELD(status, 'pending', 'contacted', 'closed')"
)->fetchAll();

// Data for the charts (months are shown oldest to newest, left to right)
$revenueAsc = array_reverse($revenue);
$chartData = [
    'months'   => array_column($revenueAsc, 'month'),
    'revenue'  => array_map('floatval', array_column($revenueAsc, 'revenue')),
    'products' => array_column($topProducts, 'name'),
    'units'    => array_map('intval', array_column($topProducts, 'units_sold')),
    'status'   => array_map('ucfirst', array_column($inquiryStatus, 'status')),
    'counts'   => array_map('intval', array_column($inquiryStatus, 'total')),
];

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title">
    <h3>Reports</h3>
    <button class="btn btn-outline-primary no-print" onclick="window.print()">Print</button>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h5>Revenue by month</h5>
            <?php if ($revenue): ?>
                <div class="chart-box"><canvas id="chartRevenue"></canvas></div>
            <?php else: ?><p class="text-muted mb-0">No orders yet.</p><?php endif; ?>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h5>Top-selling products (units)</h5>
            <?php if ($topProducts): ?>
                <div class="chart-box"><canvas id="chartProducts"></canvas></div>
            <?php else: ?><p class="text-muted mb-0">No product sales yet.</p><?php endif; ?>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h5>Inquiries by status</h5>
            <?php if ($inquiryStatus): ?>
                <div class="chart-box"><canvas id="chartInquiries"></canvas></div>
            <?php else: ?><p class="text-muted mb-0">No inquiries yet.</p><?php endif; ?>
        </div></div>
    </div>
</div>

<h5 class="mt-4 mb-3">Details</h5>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h5>Revenue by month</h5>
            <table class="table table-striped mb-0">
                <thead><tr><th>Month</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr></thead>
                <tbody>
                <?php foreach ($revenue as $r): ?>
                    <tr><td><?= e($r['month']) ?></td><td class="text-end"><?= (int) $r['orders'] ?></td>
                        <td class="text-end"><?= e(money($r['revenue'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$revenue): ?><tr><td colspan="3" class="text-muted">No orders yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h5>Low-stock products</h5>
            <table class="table table-striped mb-0">
                <thead><tr><th>Product</th><th class="text-end">In stock</th><th class="text-end">Reorder level</th></tr></thead>
                <tbody>
                <?php foreach ($lowStock as $p): ?>
                    <tr><td><?= e($p['name']) ?></td>
                        <td class="text-end"><span class="badge badge-low"><?= (int) $p['quantity_in_stock'] ?></span></td>
                        <td class="text-end"><?= (int) $p['reorder_level'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$lowStock): ?><tr><td colspan="3" class="text-muted">Nothing is below its reorder level.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h5>Top-selling products</h5>
            <table class="table table-striped mb-0">
                <thead><tr><th>Product</th><th class="text-end">Units sold</th><th class="text-end">Revenue</th></tr></thead>
                <tbody>
                <?php foreach ($topProducts as $p): ?>
                    <tr><td><?= e($p['name']) ?></td><td class="text-end"><?= (int) $p['units_sold'] ?></td>
                        <td class="text-end"><?= e(money($p['revenue'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$topProducts): ?><tr><td colspan="3" class="text-muted">No product sales yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h5>Most-requested services</h5>
            <table class="table table-striped mb-0">
                <thead><tr><th>Service</th><th class="text-end">Times ordered</th><th class="text-end">Revenue</th></tr></thead>
                <tbody>
                <?php foreach ($topServices as $s): ?>
                    <tr><td><?= e($s['name']) ?></td><td class="text-end"><?= (int) $s['times_ordered'] ?></td>
                        <td class="text-end"><?= e(money($s['revenue'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$topServices): ?><tr><td colspan="3" class="text-muted">No service sales yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>

    <div class="col-lg-6">
        <div class="card"><div class="card-body">
            <h5>Inquiries by status</h5>
            <table class="table table-striped mb-0">
                <thead><tr><th>Status</th><th class="text-end">Inquiries</th></tr></thead>
                <tbody>
                <?php foreach ($inquiryStatus as $i): ?>
                    <tr><td><?= e(ucfirst($i['status'])) ?></td><td class="text-end"><?= (int) $i['total'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$inquiryStatus): ?><tr><td colspan="2" class="text-muted">No inquiries yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>
</div>
<script src="<?= e(vendor_url('chart.umd.js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js')) ?>"></script>
<script>
// Charts use the same navy / orange palette as the rest of the system.
var D = <?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var NAVY = '#1F4E79', ORANGE = '#E5793A', GREY = '#9aa5b1';

if (typeof Chart === 'undefined') {
    // Chart library could not load (no internet and no local copy): hide the chart boxes, tables below still work.
    document.querySelectorAll('.chart-box').forEach(function (box) {
        box.innerHTML = '<p class="text-muted mb-0">Charts need the Chart.js library. See the setup guide (offline mode).</p>';
    });
} else {
    var revenue = document.getElementById('chartRevenue');
    if (revenue) {
        new Chart(revenue, {
            type: 'bar',
            data: { labels: D.months, datasets: [{ label: 'Revenue (K)', data: D.revenue, backgroundColor: NAVY, borderRadius: 4 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    }
    var products = document.getElementById('chartProducts');
    if (products) {
        new Chart(products, {
            type: 'bar',
            data: { labels: D.products, datasets: [{ label: 'Units sold', data: D.units, backgroundColor: ORANGE, borderRadius: 4 }] },
            options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } },
                       scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
    var inquiries = document.getElementById('chartInquiries');
    if (inquiries) {
        var colours = { Pending: ORANGE, Contacted: NAVY, Closed: GREY };
        new Chart(inquiries, {
            type: 'doughnut',
            data: { labels: D.status, datasets: [{ data: D.counts, backgroundColor: D.status.map(function (s) { return colours[s]; }) }] },
            options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
