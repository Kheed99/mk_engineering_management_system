<?php
// Lets a guest check an inquiry using its reference and the contact details given.
require __DIR__ . '/includes/init.php';

$pageTitle = 'Track an Inquiry';
$activeNav = 'track';

$ref = $contact = '';
$result = null;
$error = '';
$MAX_TRIES = 10;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ref     = trim($_POST['ref'] ?? '');
    $contact = trim($_POST['contact'] ?? '');

    if (($_SESSION['track_fails'] ?? 0) >= $MAX_TRIES) {
        $error = 'Too many unsuccessful attempts. Please close the browser and try again later, or contact us.';
    } else {
        $id = parse_ref($ref, 'INQ');
        $found = null;
        if ($id && $contact !== '') {
            $stmt = $pdo->prepare(
                "SELECT i.inquiry_id, i.date_requested, i.status, c.email, c.phone, c.whatsapp
                 FROM Inquiries i JOIN Clients c ON i.client_id = c.client_id
                 WHERE i.inquiry_id = ?"
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            // The reference alone is not enough: the email or number must match what the customer gave.
            if ($row && (
                ($row['email'] && strcasecmp($row['email'], $contact) === 0)
                || same_number($row['whatsapp'], $contact)
                || same_number($row['phone'], $contact)
            )) {
                $found = $row;
            }
        }
        if ($found) {
            $_SESSION['track_fails'] = 0;
            $items = $pdo->prepare(
                "SELECT ii.quantity, s.unit, COALESCE(p.name, s.name) AS item_name
                 FROM InquiryItems ii
                 LEFT JOIN Products p ON ii.product_id = p.product_id
                 LEFT JOIN Services s ON ii.service_id = s.service_id
                 WHERE ii.inquiry_id = ?"
            );
            $items->execute([$found['inquiry_id']]);
            $quote = $pdo->prepare("SELECT quotation_id, status, valid_until, total_amount FROM Quotations WHERE inquiry_id = ?");
            $quote->execute([$found['inquiry_id']]);
            $result = ['inq' => $found, 'items' => $items->fetchAll(), 'quote' => $quote->fetch()];
        } else {
            $_SESSION['track_fails'] = ($_SESSION['track_fails'] ?? 0) + 1;
            $error = 'We could not find an inquiry with those details. Check the reference and use the same email or WhatsApp number you gave us.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <h3 class="mb-3">Track an inquiry</h3>
        <p class="text-muted">Enter the reference you were given (like <strong>INQ-0007</strong>) and the email or WhatsApp number you used.
            Registered customers can see everything in <a href="<?= e(url('login.php')) ?>">My Account</a>.</p>

        <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>

        <form method="post" class="card card-body p-4 mb-4" novalidate>
            <?= csrf_field() ?>
            <div class="row">
                <div class="col-md-5 mb-3">
                    <label class="form-label" for="ref">Reference</label>
                    <input type="text" class="form-control" id="ref" name="ref" maxlength="20" placeholder="INQ-0007" value="<?= e($ref) ?>" required>
                </div>
                <div class="col-md-7 mb-3">
                    <label class="form-label" for="contact">Email or WhatsApp number</label>
                    <input type="text" class="form-control" id="contact" name="contact" maxlength="100" value="<?= e($contact) ?>" required>
                </div>
            </div>
            <div><button class="btn btn-primary">Check status</button></div>
        </form>

        <?php if ($result): $r = $result['inq']; $q = $result['quote']; ?>
            <div class="card"><div class="card-body p-4">
                <h5 class="mb-1"><?= e(ref_code('INQ', (int) $r['inquiry_id'])) ?></h5>
                <div class="text-muted small mb-3">Sent on <?= e($r['date_requested']) ?></div>
                <p class="mb-2"><strong>Progress:</strong> <?= e(inquiry_status_label($r['status'])) ?></p>
                <p class="mb-1"><strong>Items:</strong></p>
                <ul>
                    <?php foreach ($result['items'] as $it): ?>
                        <li><?= e(qty_with_unit($it['quantity'], $it['unit'])) ?> &times; <?= e($it['item_name']) ?></li>
                    <?php endforeach; ?>
                </ul>
                <p class="mb-0"><strong>Quotation:</strong>
                    <?php if ($q): ?>
                        <?= quotation_badge(quotation_state($q)) ?>
                        <?= e(ref_code('QUO', (int) $q['quotation_id'])) ?>, total <?= e(money($q['total_amount'])) ?>, valid until <?= e($q['valid_until']) ?>.
                        <?php if ($q['status'] === 'sent'): ?><div class="small text-muted mt-1">To accept it, reply to the message we sent you or contact us.</div><?php endif; ?>
                    <?php else: ?>
                        <span class="text-muted">still being prepared</span>
                    <?php endif; ?>
                </p>
            </div></div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
