<?php
require __DIR__ . '/../../includes/init.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = whole_number($_POST['id'] ?? '');

    // Only staff rows can be removed here, so an admin account can never be deleted by mistake.
    $stmt = $pdo->prepare("DELETE FROM Users WHERE user_id = ? AND role = 'staff'");
    $stmt->execute([$id]);
    flash($stmt->rowCount() ? 'Staff account deleted.' : 'Nothing was deleted.', $stmt->rowCount() ? 'success' : 'warning');
}
redirect('admin/staff/list.php');
