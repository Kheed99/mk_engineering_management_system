<?php
// Turns an ACCEPTED quotation into an order + invoice, using the quoted prices. POST only, staff/admin only.
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff/inquiries.php');
}
csrf_check();
$quoteId = whole_number($_POST['quotation_id'] ?? '');

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM Quotations WHERE quotation_id = ? FOR UPDATE");
    $stmt->execute([$quoteId]);
    $q = $stmt->fetch();
    if (!$q) {
        throw new RuntimeException('Quotation not found.');
    }
    if ($q['status'] !== 'accepted') {
        throw new RuntimeException('Only an accepted quotation can be converted to an order.');
    }
    $dup = $pdo->prepare("SELECT order_id FROM Orders WHERE quotation_id = ?");
    $dup->execute([$quoteId]);
    if ($existing = $dup->fetchColumn()) {
        $pdo->rollBack();
        redirect('staff/order_invoice.php?id=' . (int) $existing);   // already converted: never create a second order
    }

    $stmt = $pdo->prepare("SELECT * FROM QuotationItems WHERE quotation_id = ?");
    $stmt->execute([$quoteId]);
    $items = $stmt->fetchAll();
    if (!$items) {
        throw new RuntimeException('This quotation has no items.');
    }

    $pdo->prepare("INSERT INTO Orders (client_id, order_date, total_amount, quotation_id) VALUES (?, CURDATE(), 0, ?)")
        ->execute([$q['client_id'], $quoteId]);
    $orderId = (int) $pdo->lastInsertId();

    $total = 0.0;
    foreach ($items as $it) {
        if ($it['product_id']) {
            // Lock the product row so two staff cannot sell the last item at the same moment.
            $p = $pdo->prepare("SELECT name, quantity_in_stock FROM Products WHERE product_id = ? FOR UPDATE");
            $p->execute([$it['product_id']]);
            $product = $p->fetch();
            if (!$product) {
                throw new RuntimeException('A product on this quotation no longer exists.');
            }
            if ($product['quantity_in_stock'] < $it['quantity']) {
                throw new RuntimeException('Not enough stock for ' . $product['name'] . ' (only ' . $product['quantity_in_stock'] . ' left).');
            }
            $pdo->prepare("INSERT INTO OrderProducts (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)")
                ->execute([$orderId, $it['product_id'], $it['quantity'], $it['unit_price']]);
            $pdo->prepare("UPDATE Products SET quantity_in_stock = quantity_in_stock - ? WHERE product_id = ?")
                ->execute([$it['quantity'], $it['product_id']]);
        } else {
            $pdo->prepare("INSERT INTO OrderServices (order_id, service_id, quantity, rate) VALUES (?, ?, ?, ?)")
                ->execute([$orderId, $it['service_id'], $it['quantity'], $it['unit_price']]);
        }
        $total += $it['quantity'] * $it['unit_price'];
    }

    $pdo->prepare("UPDATE Orders SET total_amount = ? WHERE order_id = ?")->execute([$total, $orderId]);
    $pdo->prepare("UPDATE Inquiries SET status = 'closed' WHERE inquiry_id = ?")->execute([$q['inquiry_id']]);

    $pdo->commit();
    flash('Order created from the quotation. The invoice is ready.');
    redirect('staff/order_invoice.php?id=' . $orderId);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();   // undo everything: no half-saved order, no stock changes
    }
    flash($e instanceof RuntimeException ? $e->getMessage() : 'The order could not be created. Please try again.', 'danger');
    redirect('quotation.php?id=' . $quoteId);
}
