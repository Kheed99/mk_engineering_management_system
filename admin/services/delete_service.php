<?php
// Admin: delete a service (POST only).
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = whole_number($_POST['id'] ?? '');

    try {
        $stmt = $pdo->prepare("DELETE FROM Services WHERE service_id = ?");
        $stmt->execute([$id]);
        flash('Service deleted.');
    } catch (PDOException $e) {
        flash('This service appears in past orders or inquiries, so it cannot be deleted.', 'warning');
    }
}
redirect('admin/services/list.php');
