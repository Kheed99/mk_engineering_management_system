<?php
// Admin: delete a product (POST only).
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = whole_number($_POST['id'] ?? '');

    try {
        $stmt = $pdo->prepare("DELETE FROM Products WHERE product_id = ?");
        $stmt->execute([$id]);
        flash('Product deleted.');
    } catch (PDOException $e) {
        flash('This product appears in past orders or inquiries, so it cannot be deleted.', 'warning');
    }
}
redirect('admin/products/list.php');
