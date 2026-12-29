<?php
// Staff: create or revise the quotation for an inquiry.
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin']);

$pageTitle = 'Quotation';
$activeNav = 'inquiries';

$inquiryId = whole_number($_GET['inquiry_id'] ?? $_POST['inquiry_id'] ?? '');
$stmt = $pdo->prepare(
    "SELECT i.inquiry_id, i.client_id, i.message, i.status, c.name AS client_name, c.email, c.whatsapp, c.phone
     FROM Inquiries i JOIN Clients c ON i.client_id = c.client_id WHERE i.inquiry_id = ?"
);
$stmt->execute([$inquiryId]);
$inq = $stmt->fetch();
if (!$inq) {
    flash('Inquiry not found.', 'danger');
    redirect('staff/inquiries.php');
}

$stmt = $pdo->prepare("SELECT * FROM Quotations WHERE inquiry_id = ?");
$stmt->execute([$inquiryId]);
$quote = $stmt->fetch() ?: null;
if ($quote && $quote['status'] === 'accepted') {
    flash('This quotation was accepted, so it can no longer be changed.', 'warning');
    redirect('quotation.php?id=' . (int) $quote['quotation_id']);
}

if ($quote) {
    $stmt = $pdo->prepare(
        "SELECT qi.product_id, qi.service_id, qi.quantity, qi.unit_price, s.unit, COALESCE(p.name, s.name) AS name
         FROM QuotationItems qi
         LEFT JOIN Products p ON qi.product_id = p.product_id
         LEFT JOIN Services s ON qi.service_id = s.service_id
         WHERE qi.quotation_id = ? ORDER BY qi.quotation_item_id"
    );
    $stmt->execute([$quote['quotation_id']]);
} else {
    $stmt = $pdo->prepare(
        "SELECT ii.product_id, ii.service_id, ii.quantity, s.unit,
                COALESCE(p.unit_price, s.rate) AS unit_price, COALESCE(p.name, s.name) AS name
         FROM InquiryItems ii
         LEFT JOIN Products p ON ii.product_id = p.product_id
         LEFT JOIN Services s ON ii.service_id = s.service_id
         WHERE ii.inquiry_id = ? ORDER BY ii.inquiry_item_id"
    );
    $stmt->execute([$inquiryId]);
}
$lines = $stmt->fetchAll();
$validDays = 14;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $validDays = whole_number($_POST['valid_days'] ?? '');
    $keys   = $_POST['line_key'] ?? [];
    $qtys   = $_POST['qty'] ?? [];
    $prices = $_POST['price'] ?? [];

    try {
        if (!$validDays || $validDays > 365) {
            throw new RuntimeException('Validity must be between 1 and 365 days.');
        }
        $clean = [];
        $total = 0.0;
        foreach ($keys as $n => $key) {
            $price = money_amount($prices[$n] ?? '');
            if (!preg_match('/^([ps])-(\d+)$/', (string) $key, $m)) {
                continue;
            }
            // A service priced per kW or m² takes a decimal size; everything else a whole number.
            $unit = null;
            if ($m[1] === 's') {
                $u = $pdo->prepare("SELECT unit FROM Services WHERE service_id = ?");
                $u->execute([$m[2]]);
                $unit = $u->fetchColumn() ?: null;
            }
            $raw = trim((string) ($qtys[$n] ?? ''));
            if ($unit && (float) $raw === 0.0 && is_numeric($raw)) {
                $qty = 0;
            } else {
                $qty = $unit ? decimal_qty($raw) : whole_number($raw);
            }
            if ($qty === 0) {
                continue;
            }
            if ($qty === null || $qty > 100000 || $price === null) {
                throw new RuntimeException('Quantities and prices must be valid numbers that are not negative. Whole numbers are needed except for kW and m² services.');
            }
            $table = $m[1] === 'p' ? 'Products' : 'Services';
            $col   = $m[1] === 'p' ? 'product_id' : 'service_id';
            $check = $pdo->prepare("SELECT 1 FROM $table WHERE $col = ?");
            $check->execute([$m[2]]);
            if (!$check->fetchColumn()) {
                throw new RuntimeException('One of the items no longer exists.');
            }
            $clean[] = [$m[1] === 'p' ? (int) $m[2] : null, $m[1] === 's' ? (int) $m[2] : null, $qty, $price];
            $total += round($qty * $price, 2);
        }
        if (!$clean) {
            throw new RuntimeException('A quotation needs at least one line with a quantity of 1 or more.');
        }

        // Save the quotation and its lines together.
        $pdo->beginTransaction();
        $validUntil = date('Y-m-d', strtotime('+' . $validDays . ' days'));
        if ($quote) {
            $pdo->prepare("DELETE FROM QuotationItems WHERE quotation_id = ?")->execute([$quote['quotation_id']]);
            $pdo->prepare("UPDATE Quotations SET quote_date = CURDATE(), valid_until = ?, total_amount = ?, status = 'sent', created_by = ?
                           WHERE quotation_id = ?")
                ->execute([$validUntil, $total, $_SESSION['user_id'], $quote['quotation_id']]);
            $quoteId = (int) $quote['quotation_id'];
        } else {
            $pdo->prepare("INSERT INTO Quotations (inquiry_id, client_id, created_by, quote_date, valid_until, total_amount)
                           VALUES (?, ?, ?, CURDATE(), ?, ?)")
                ->execute([$inquiryId, $inq['client_id'], $_SESSION['user_id'], $validUntil, $total]);
            $quoteId = (int) $pdo->lastInsertId();
        }
        $ins = $pdo->prepare("INSERT INTO QuotationItems (quotation_id, product_id, service_id, quantity, unit_price) VALUES (?, ?, ?, ?, ?)");
        foreach ($clean as [$pid, $sid, $qty, $price]) {
            $ins->execute([$quoteId, $pid, $sid, $qty, $price]);
        }
        $pdo->prepare("UPDATE Inquiries SET status = 'contacted' WHERE inquiry_id = ? AND status = 'pending'")->execute([$inquiryId]);
        $pdo->commit();

        flash('Quotation saved. Use the buttons below to send it to the customer.');
        redirect('quotation.php?id=' . $quoteId);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'The quotation could not be saved. Please try again.';
        foreach ($lines as $n => $l) {
            $lines[$n]['quantity']   = $qtys[$n] ?? $l['quantity'];
            $lines[$n]['unit_price'] = $prices[$n] ?? $l['unit_price'];
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title">
    <h3><?= $quote ? 'Revise' : 'Create' ?> quotation for <?= e(ref_code('INQ', (int) $inq['inquiry_id'])) ?></h3>
    <a href="inquiries.php" class="btn btn-outline-primary">Back to inquiries</a>
</div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="card card-body mb-3">
    <strong><?= e($inq['client_name']) ?></strong>
    <div class="small text-muted">
        <?= e(implode('  |  ', array_filter([$inq['email'], $inq['whatsapp'] ? 'WhatsApp ' . $inq['whatsapp'] : '', $inq['phone']]))) ?>
    </div>
    <?php if ($inq['message']): ?><div class="mt-2 small"><em>"<?= e($inq['message']) ?>"</em></div><?php endif; ?>
</div>

<form method="post" class="card card-body p-4">
    <?= csrf_field() ?>
    <input type="hidden" name="inquiry_id" value="<?= (int) $inq['inquiry_id'] ?>">
    <p class="text-muted small">Prices start at the catalogue price. Change a price to give a discount, or set the quantity to 0 to remove a line. For kW and m² services the quantity is the size entered by the customer.</p>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Item</th><th>Type</th><th style="width:170px;">Qty / size</th><th style="width:150px;">Unit price (K)</th></tr></thead>
            <tbody>
            <?php foreach ($lines as $l): $key = $l['product_id'] ? 'p-' . $l['product_id'] : 's-' . $l['service_id']; ?>
                <tr>
                    <td><?= e($l['name']) ?><input type="hidden" name="line_key[]" value="<?= e($key) ?>"></td>
                    <td><?= $l['product_id'] ? 'Product' : 'Service' ?><?= !empty($l['unit']) ? ' <span class="text-muted small">(per ' . e($l['unit']) . ')</span>' : '' ?></td>
                    <td><div class="input-group"><input type="number" name="qty[]" class="form-control" min="0" step="<?= !empty($l['unit']) ? '0.01' : '1' ?>" value="<?= e(qty_text($l['quantity'])) ?>"><?php if (!empty($l['unit'])): ?><span class="input-group-text"><?= e($l['unit']) ?></span><?php endif; ?></div></td>
                    <td><input type="number" name="price[]" class="form-control" min="0" step="0.01" value="<?= e($l['unit_price']) ?>"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="row mb-3">
        <div class="col-md-3">
            <label class="form-label" for="valid_days">Valid for (days)</label>
            <input type="number" id="valid_days" name="valid_days" class="form-control" min="1" max="365" value="<?= e($validDays) ?>" required>
        </div>
    </div>
    <div><button class="btn btn-primary">Save quotation</button> <a href="inquiries.php" class="btn btn-outline-primary">Cancel</a></div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
