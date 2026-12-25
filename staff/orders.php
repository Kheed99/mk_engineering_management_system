<?php
// Staff: list of orders.
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin']);

$pageTitle = 'Orders';
$activeNav = 'orders';

$orders = $pdo->query(
    "SELECT o.order_id, o.order_date, o.total_amount, c.name AS client_name
     FROM Orders o JOIN Clients c ON o.client_id = c.client_id
     ORDER BY o.order_id DESC LIMIT 200"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title">
    <h3>Orders</h3>
    <a href="create_order.php" class="btn btn-primary">+ New order</a>
</div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= (int) $o['order_id'] ?></td>
                    <td><?= e($o['client_name']) ?></td>
                    <td><?= e($o['order_date']) ?></td>
                    <td class="text-end"><?= e(money($o['total_amount'])) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary"
                        href="order_invoice.php?id=<?= (int) $o['order_id'] ?>">View invoice</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="5" class="text-muted">No orders yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
