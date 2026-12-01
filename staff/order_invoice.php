<?php
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin']);

$pageTitle = 'Invoice';
$activeNav = 'orders';

$orderId = whole_number($_GET['id'] ?? '');

$stmt = $pdo->prepare(
    "SELECT o.*, c.name AS client_name, c.phone, c.email, c.address
     FROM Orders o JOIN Clients c ON o.client_id = c.client_id
     WHERE o.order_id = ?"
);
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) {
    flash('Order not found.', 'danger');
    redirect('staff/orders.php');
}

$stmt = $pdo->prepare(
    "SELECT p.name, op.quantity, op.unit_price
     FROM OrderProducts op JOIN Products p ON op.product_id = p.product_id
     WHERE op.order_id = ?"
);
$stmt->execute([$orderId]);
$orderProducts = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT s.name, os.quantity, os.rate
     FROM OrderServices os JOIN Services s ON os.service_id = s.service_id
     WHERE os.order_id = ?"
);
$stmt->execute([$orderId]);
$orderServices = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-body p-4">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h3 class="mb-0">Invoice #<?= (int) $order['order_id'] ?></h3>
            <div class="text-muted">MK Engineering</div>
        </div>
        <div class="text-md-end">
            <strong><?= e($order['client_name']) ?></strong><br>
            <?php if ($order['phone']): ?><?= e($order['phone']) ?><br><?php endif; ?>
            <?php if ($order['email']): ?><?= e($order['email']) ?><br><?php endif; ?>
            <span class="text-muted">Date: <?= e($order['order_date']) ?></span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table mb-3">
            <thead><tr><th>Item</th><th>Type</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($orderProducts as $op): ?>
                <tr><td><?= e($op['name']) ?></td><td>Product</td><td class="text-end"><?= (int) $op['quantity'] ?></td>
                    <td class="text-end"><?= e(money($op['unit_price'])) ?></td>
                    <td class="text-end"><?= e(money($op['quantity'] * $op['unit_price'])) ?></td></tr>
            <?php endforeach; ?>
            <?php foreach ($orderServices as $os): ?>
                <tr><td><?= e($os['name']) ?></td><td>Service</td><td class="text-end"><?= (int) $os['quantity'] ?></td>
                    <td class="text-end"><?= e(money($os['rate'])) ?></td>
                    <td class="text-end"><?= e(money($os['quantity'] * $os['rate'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h5 class="text-end">Total: <?= e(money($order['total_amount'])) ?></h5>

    <div class="mt-3 no-print">
        <button class="btn btn-navy" onclick="window.print()">Print invoice</button>
        <a href="create_order.php" class="btn btn-primary">New order</a>
        <a href="orders.php" class="btn btn-outline-primary">All orders</a>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
