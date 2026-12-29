<?php
// Quotation page, shared by staff and by the customer it belongs to.
require __DIR__ . '/includes/init.php';
require_role(['staff', 'admin', 'customer']);

$pageTitle = 'Quotation';
$role = current_role();
$isStaff = in_array($role, ['staff', 'admin'], true);
$activeNav = $isStaff ? 'inquiries' : 'account';

$quoteId = whole_number($_GET['id'] ?? $_POST['id'] ?? '');
$stmt = $pdo->prepare(
    "SELECT q.*, i.user_id, c.name AS client_name, c.email, c.whatsapp, c.phone, o.order_id
     FROM Quotations q
     JOIN Inquiries i ON q.inquiry_id = i.inquiry_id
     JOIN Clients c ON q.client_id = c.client_id
     LEFT JOIN Orders o ON o.quotation_id = q.quotation_id
     WHERE q.quotation_id = ?"
);
$stmt->execute([$quoteId]);
$q = $stmt->fetch();

// A customer may only open a quotation from an inquiry made on their own account.
if (!$q || (!$isStaff && (int) $q['user_id'] !== (int) $_SESSION['user_id'])) {
    flash('Quotation not found.', 'danger');
    redirect($isStaff ? 'staff/inquiries.php' : 'customer/dashboard.php');
}

$state = quotation_state($q);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $newStatus = ['accept' => 'accepted', 'decline' => 'declined'][$action] ?? null;

    if ($newStatus && !$q['order_id']) {
        if ($q['status'] === 'accepted') {
            flash('This quotation was already accepted.', 'warning');
        } elseif ($newStatus === 'accepted' && $state === 'expired') {
            flash('This quotation has expired. ' . ($isStaff ? 'Revise it to start a new validity period.' : 'Please contact us for a new one.'), 'warning');
        } else {
            $pdo->prepare("UPDATE Quotations SET status = ? WHERE quotation_id = ?")->execute([$newStatus, $quoteId]);
            flash($newStatus === 'accepted' ? 'Quotation accepted.' : 'Quotation declined.');
        }
    }
    redirect('quotation.php?id=' . $quoteId);
}

$stmt = $pdo->prepare(
    "SELECT qi.quantity, qi.unit_price, s.unit, COALESCE(p.name, s.name) AS name,
            IF(qi.product_id IS NOT NULL, 'Product', 'Service') AS type
     FROM QuotationItems qi
     LEFT JOIN Products p ON qi.product_id = p.product_id
     LEFT JOIN Services s ON qi.service_id = s.service_id
     WHERE qi.quotation_id = ? ORDER BY qi.quotation_item_id"
);
$stmt->execute([$quoteId]);
$items = $stmt->fetchAll();

$qref = ref_code('QUO', (int) $q['quotation_id']);
$iref = ref_code('INQ', (int) $q['inquiry_id']);

$lines = ["Hello {$q['client_name']},", '',
          "Here is your quotation {$qref} from MK Engineering (your inquiry {$iref}):", ''];
foreach ($items as $it) {
    $lines[] = '- ' . qty_with_unit($it['quantity'], $it['unit']) . ' x ' . $it['name'] . ' @ ' . money($it['unit_price']) . ($it['unit'] ? ' per ' . $it['unit'] : '') . ' = ' . money($it['quantity'] * $it['unit_price']);
}
$lines[] = '';
$lines[] = 'Total: ' . money($q['total_amount']);
$lines[] = 'Valid until: ' . $q['valid_until'];
$lines[] = '';
$lines[] = 'Reply to this message to accept, or tell us what you would like changed.';
// Ready-made message for the WhatsApp and email buttons. Staff press Send themselves.
$text = implode("\n", $lines);
$waDigits = whatsapp_digits($q['whatsapp']);
$waLink   = $waDigits !== '' ? 'https://wa.me/' . $waDigits . '?text=' . rawurlencode($text) : '';
$mailLink = $q['email'] ? 'mailto:' . rawurlencode($q['email']) . '?subject=' . rawurlencode("Quotation {$qref} from MK Engineering")
                           . '&body=' . rawurlencode(str_replace("\n", "\r\n", $text)) : '';

include __DIR__ . '/includes/header.php';
?>
<div class="card"><div class="card-body p-4">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h3 class="mb-0">Quotation <?= e($qref) ?></h3>
            <div class="text-muted">MK Engineering &middot; for inquiry <?= e($iref) ?></div>
            <div class="mt-2"><?= quotation_badge($state) ?></div>
        </div>
        <div class="text-md-end">
            <strong><?= e($q['client_name']) ?></strong><br>
            <?php if ($q['email']): ?><?= e($q['email']) ?><br><?php endif; ?>
            <?php if ($q['whatsapp']): ?>WhatsApp: <?= e($q['whatsapp']) ?><br><?php endif; ?>
            <span class="text-muted">Date: <?= e($q['quote_date']) ?><br>Valid until: <?= e($q['valid_until']) ?></span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table mb-3">
            <thead><tr><th>Item</th><th>Type</th><th class="text-end">Qty</th><th class="text-end">Unit price</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr><td><?= e($it['name']) ?></td><td><?= e($it['type']) ?></td>
                    <td class="text-end"><?= e(qty_with_unit($it['quantity'], $it['unit'])) ?></td>
                    <td class="text-end"><?= e(money($it['unit_price'])) ?></td>
                    <td class="text-end"><?= e(money($it['quantity'] * $it['unit_price'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <h5 class="text-end">Total: <?= e(money($q['total_amount'])) ?></h5>
    <p class="text-muted small">This quotation is an offer, not an invoice. Nothing is charged until it is accepted and the order is created.</p>

    <div class="mt-3 no-print d-flex flex-wrap gap-2 align-items-center">
        <button class="btn btn-navy" onclick="window.print()">Print</button>

        <?php if ($isStaff): ?>
            <?php if ($waLink): ?><a class="btn btn-success" href="<?= e($waLink) ?>" target="_blank" rel="noopener">Send by WhatsApp</a>
            <?php else: ?><button class="btn btn-success" disabled title="No WhatsApp number on file">Send by WhatsApp</button><?php endif; ?>
            <?php if ($mailLink): ?><a class="btn btn-outline-primary" href="<?= e($mailLink) ?>">Send by email</a>
            <?php else: ?><button class="btn btn-outline-primary" disabled title="No email on file">Send by email</button><?php endif; ?>
            <?php if ($q['status'] !== 'accepted'): ?>
                <a class="btn btn-outline-primary" href="<?= e(url('staff/quotation_form.php?inquiry_id=' . (int) $q['inquiry_id'])) ?>">Revise</a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!$q['order_id'] && $q['status'] !== 'accepted' && ($isStaff || $state === 'sent')): ?>
            <form method="post" class="d-inline">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $q['quotation_id'] ?>">
                <button name="action" value="accept" class="btn btn-primary"
                        onclick="return confirm('<?= $isStaff ? 'Mark this quotation as accepted by the customer?' : 'Accept this quotation?' ?>');">
                    <?= $isStaff ? 'Mark accepted' : 'Accept quotation' ?></button>
            </form>
        <?php endif; ?>
        <?php if (!$q['order_id'] && $q['status'] === 'sent' && ($isStaff || $state === 'sent')): ?>
            <form method="post" class="d-inline">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $q['quotation_id'] ?>">
                <button name="action" value="decline" class="btn btn-outline-danger"
                        onclick="return confirm('Decline this quotation?');"><?= $isStaff ? 'Mark declined' : 'Decline' ?></button>
            </form>
        <?php endif; ?>

        <?php if ($isStaff && $q['status'] === 'accepted' && !$q['order_id']): ?>
            <form method="post" action="<?= e(url('staff/quotation_to_order.php')) ?>" class="d-inline">
                <?= csrf_field() ?><input type="hidden" name="quotation_id" value="<?= (int) $q['quotation_id'] ?>">
                <button class="btn btn-primary" onclick="return confirm('Create the order and invoice? Stock will be deducted.');">Convert to order &amp; invoice</button>
            </form>
        <?php endif; ?>
        <?php if ($q['order_id']): ?>
            <a class="btn btn-primary" href="<?= e(url('staff/order_invoice.php?id=' . (int) $q['order_id'])) ?>">View invoice #<?= (int) $q['order_id'] ?></a>
        <?php endif; ?>
        <a class="btn btn-link" href="<?= e(url($isStaff ? 'staff/inquiries.php' : 'customer/dashboard.php')) ?>">Back</a>
    </div>

    <?php if ($isStaff && !$waLink && !$mailLink): ?>
        <div class="alert alert-warning mt-3 mb-0 py-2 small">This customer has no email or WhatsApp number on file, so the quotation cannot be sent from here.</div>
    <?php endif; ?>
    <?php if (!$isStaff && $state === 'accepted' && !$q['order_id']): ?>
        <div class="alert alert-success mt-3 mb-0 py-2">Thank you. You accepted this quotation, and our team will confirm your order shortly.</div>
    <?php endif; ?>
</div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
