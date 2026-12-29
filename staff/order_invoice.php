<?php
// Printable invoice. Staff can open any invoice; a customer only their own.
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin', 'customer']);
$isStaff = in_array(current_role(), ['staff', 'admin'], true);

$pageTitle = 'Invoice';
$activeNav = $isStaff ? 'orders' : 'account';

$orderId = whole_number($_GET['id'] ?? '');

$stmt = $pdo->prepare(
    "SELECT o.*, c.name AS client_name, c.phone, c.email, c.address
     FROM Orders o JOIN Clients c ON o.client_id = c.client_id
     WHERE o.order_id = ?"
);
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order && !$isStaff) {
    flash('Invoice not found.', 'danger');
    redirect('customer/dashboard.php');
}
if (!$order) {
    flash('Order not found.', 'danger');
    redirect('staff/orders.php');
}
if (!$isStaff) {
    // A customer can only open an invoice that belongs to their own inquiry.
    $own = $pdo->prepare(
        "SELECT 1 FROM Orders o
         JOIN Quotations q ON o.quotation_id = q.quotation_id
         JOIN Inquiries i ON q.inquiry_id = i.inquiry_id
         WHERE o.order_id = ? AND i.user_id = ?"
    );
    $own->execute([$orderId, $_SESSION['user_id']]);
    if (!$own->fetchColumn()) {
        flash('Invoice not found.', 'danger');
        redirect('customer/dashboard.php');
    }
}

$stmt = $pdo->prepare(
    "SELECT p.name, op.quantity, op.unit_price
     FROM OrderProducts op JOIN Products p ON op.product_id = p.product_id
     WHERE op.order_id = ?"
);
$stmt->execute([$orderId]);
$orderProducts = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT s.name, s.unit, os.quantity, os.rate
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
                <tr><td><?= e($os['name']) ?></td><td>Service</td><td class="text-end"><?= e(qty_with_unit($os['quantity'], $os['unit'])) ?></td>
                    <td class="text-end"><?= e(money($os['rate'])) ?></td>
                    <td class="text-end"><?= e(money($os['quantity'] * $os['rate'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h5 class="text-end">Total: <?= e(money($order['total_amount'])) ?></h5>

    <div class="mt-3 no-print">
        <button class="btn btn-navy" onclick="window.print()">Print invoice</button>
        <?php if ($isStaff): ?>
            <a href="create_order.php" class="btn btn-primary">New order</a>
            <a href="orders.php" class="btn btn-outline-primary">All orders</a>
        <?php else: ?>
            <a href="<?= e(url('customer/dashboard.php')) ?>" class="btn btn-outline-primary">Back to my account</a>
        <?php endif; ?>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
