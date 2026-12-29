<?php
// Customer account page: own inquiries, quotations and invoices.
require __DIR__ . '/../includes/init.php';
require_role(['customer']);

$pageTitle = 'My Account';
$activeNav = 'account';
$userId = (int) $_SESSION['user_id'];

// Only inquiries made from this account (i.user_id) are shown.
$stmt = $pdo->prepare(
    "SELECT i.inquiry_id, i.date_requested, i.status,
            q.quotation_id, q.status AS q_status, q.valid_until, q.total_amount,
            o.order_id
     FROM Inquiries i
     LEFT JOIN Quotations q ON q.inquiry_id = i.inquiry_id
     LEFT JOIN Orders o ON o.quotation_id = q.quotation_id
     WHERE i.user_id = ?
     ORDER BY i.inquiry_id DESC"
);
$stmt->execute([$userId]);
$inquiries = $stmt->fetchAll();

$itemsByInquiry = [];
if ($inquiries) {
    $ids = array_column($inquiries, 'inquiry_id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $itemStmt = $pdo->prepare(
        "SELECT ii.inquiry_id, ii.quantity, s.unit, COALESCE(p.name, s.name) AS item_name
         FROM InquiryItems ii
         LEFT JOIN Products p ON ii.product_id = p.product_id
         LEFT JOIN Services s ON ii.service_id = s.service_id
         WHERE ii.inquiry_id IN ($marks)"
    );
    $itemStmt->execute($ids);
    foreach ($itemStmt->fetchAll() as $row) {
        $itemsByInquiry[$row['inquiry_id']][] = $row;
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title">
    <h3>My account</h3>
    <a href="<?= e(url('inquiry.php')) ?>" class="btn btn-primary">+ New inquiry</a>
</div>
<p class="text-muted">Hello <?= e($_SESSION['name'] ?? '') ?>. Here are your inquiries, the quotations we sent you, and your invoices.</p>

<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th>Reference</th><th>Date</th><th>Items</th><th>Progress</th><th>Quotation</th><th>Invoice</th></tr></thead>
            <tbody>
            <?php foreach ($inquiries as $i): ?>
                <tr>
                    <td class="text-nowrap fw-semibold"><?= e(ref_code('INQ', (int) $i['inquiry_id'])) ?></td>
                    <td class="text-nowrap"><?= e($i['date_requested']) ?></td>
                    <td>
                        <?php foreach ($itemsByInquiry[$i['inquiry_id']] ?? [] as $it): ?>
                            <div><?= e(qty_with_unit($it['quantity'], $it['unit'])) ?> &times; <?= e($it['item_name']) ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td><?= e(inquiry_status_label($i['status'])) ?></td>
                    <td>
                        <?php if ($i['quotation_id']): ?>
                            <?= quotation_badge(quotation_state(['status' => $i['q_status'], 'valid_until' => $i['valid_until']])) ?><br>
                            <a href="<?= e(url('quotation.php?id=' . (int) $i['quotation_id'])) ?>">View <?= e(ref_code('QUO', (int) $i['quotation_id'])) ?> (<?= e(money($i['total_amount'])) ?>)</a>
                        <?php else: ?>
                            <span class="text-muted small">Being prepared</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($i['order_id']): ?>
                            <a href="<?= e(url('staff/order_invoice.php?id=' . (int) $i['order_id'])) ?>">Invoice #<?= (int) $i['order_id'] ?></a>
                        <?php else: ?>
                            <span class="text-muted small">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$inquiries): ?>
                <tr><td colspan="6" class="text-muted">No inquiries yet. <a href="<?= e(url('browse.php')) ?>">Browse our products and services</a> to send one.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
