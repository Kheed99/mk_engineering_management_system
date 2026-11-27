<?php
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

// Deleting changes data, so it only works from a form submission (POST) with a valid token.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = whole_number($_POST['id'] ?? '');

    try {
        $stmt = $pdo->prepare("DELETE FROM Products WHERE product_id = ?");
        $stmt->execute([$id]);
        flash('Product deleted.');
    } catch (PDOException $e) {
        // Foreign key violation: the product already appears in orders or inquiries.
        flash('This product appears in past orders or inquiries, so it cannot be deleted.', 'warning');
    }
}
redirect('admin/products/list.php');
