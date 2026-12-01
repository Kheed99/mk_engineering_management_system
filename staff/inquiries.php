<?php
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin']);

$pageTitle = 'Inquiries';
$activeNav = 'inquiries';

// Update an inquiry's status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['pending', 'contacted', 'closed'], true)) {
        $stmt = $pdo->prepare("UPDATE Inquiries SET status = ? WHERE inquiry_id = ?");
        $stmt->execute([$status, whole_number($_POST['inquiry_id'] ?? '')]);
        flash('Inquiry status updated.');
    }
    redirect('staff/inquiries.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$filter = $_GET['status'] ?? '';
$sql = "SELECT i.inquiry_id, i.client_id, i.message, i.date_requested, i.status,
               c.name AS client_name, c.phone, c.email
        FROM Inquiries i
        JOIN Clients c ON i.client_id = c.client_id";
$params = [];
if (in_array($filter, ['pending', 'contacted', 'closed'], true)) {
    $sql .= " WHERE i.status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY FIELD(i.status, 'pending', 'contacted', 'closed'), i.date_requested DESC, i.inquiry_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

// Items for the inquiries on this page, fetched in one query and grouped by inquiry_id.
$itemsByInquiry = [];
if ($inquiries) {
    $ids = array_column($inquiries, 'inquiry_id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $itemStmt = $pdo->prepare(
        "SELECT ii.inquiry_id, ii.quantity,
                COALESCE(p.name, s.name) AS item_name,
                IF(ii.product_id IS NOT NULL, 'Product', 'Service') AS item_type
         FROM InquiryItems ii
         LEFT JOIN Products p ON ii.product_id = p.product_id
         LEFT JOIN Services s ON ii.service_id = s.service_id
         WHERE ii.inquiry_id IN ($marks)
         ORDER BY item_type, item_name"
    );
    $itemStmt->execute($ids);
    foreach ($itemStmt->fetchAll() as $row) {
        $itemsByInquiry[$row['inquiry_id']][] = $row;
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title">
    <h3>Customer inquiries</h3>
    <div class="btn-group">
        <?php foreach (['' => 'All', 'pending' => 'Pending', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $key => $label): ?>
            <a href="?status=<?= e($key) ?>" class="btn btn-sm <?= $filter === $key ? 'btn-navy' : 'btn-outline-primary' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead>
                <tr><th>Customer</th><th>Contact</th><th>Interested in</th><th>Message</th><th>Date</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($inquiries as $i): ?>
                <tr>
                    <td><?= e($i['client_name']) ?></td>
                    <td><?= e($i['phone']) ?><?php if ($i['email']): ?><br><small class="text-muted"><?= e($i['email']) ?></small><?php endif; ?></td>
                    <td>
                        <?php foreach ($itemsByInquiry[$i['inquiry_id']] ?? [] as $it): ?>
                            <div><?= (int) $it['quantity'] ?> &times; <?= e($it['item_name']) ?> <small class="text-muted">(<?= e($it['item_type']) ?>)</small></div>
                        <?php endforeach; ?>
                    </td>
                    <td class="small"><?= e($i['message']) ?></td>
                    <td class="text-nowrap"><?= e($i['date_requested']) ?></td>
                    <td>
                        <form method="post" class="d-flex gap-1 m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="inquiry_id" value="<?= (int) $i['inquiry_id'] ?>">
                            <select name="status" class="form-select form-select-sm">
                                <?php foreach (['pending', 'contacted', 'closed'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $i['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-primary">Save</button>
                        </form>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($i['status'] !== 'closed'): ?>
                            <a class="btn btn-sm btn-primary"
                               href="<?= e(url('staff/create_order.php?inquiry_id=' . (int) $i['inquiry_id'])) ?>">Convert to order</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$inquiries): ?><tr><td colspan="7" class="text-muted">No inquiries found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
