<?php
// Public inquiry form. Guests and logged-in customers can list several products and services.
require __DIR__ . '/includes/init.php';

$pageTitle = 'Make an Inquiry';
$activeNav = 'inquiry';

$errors = [];
$name = $phone = $whatsapp = $email = $message = '';

$isCustomer = current_role() === 'customer';
$userId = null;
if ($isCustomer) {
    $userId = (int) $_SESSION['user_id'];
    $me = $pdo->prepare("SELECT name, email FROM Users WHERE user_id = ?");
    $me->execute([$userId]);
    if ($row = $me->fetch()) {
        $name  = $row['name'];
        $email = (string) $row['email'];
        $known = $pdo->prepare("SELECT phone, whatsapp FROM Clients WHERE email = ?");
        $known->execute([$email]);
        if ($c = $known->fetch()) {
            $phone    = (string) $c['phone'];
            $whatsapp = (string) $c['whatsapp'];
        }
    } else {
        $isCustomer = false;
        $userId = null;
    }
}
const MAX_ROWS = 10;
const MAX_QTY  = 1000;

$productRows = [];
$serviceRows = [];
if (preg_match('/^([ps])-(\d+)$/', $_GET['item'] ?? '', $m)) {
    if ($m[1] === 'p') { $productRows[] = [$m[2], 1]; } else { $serviceRows[] = [$m[2], 1]; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $message  = trim($_POST['message'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    if (!$isCustomer) {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
    }

    $readRows = function (string $idKey, string $qtyKey): array {
        $ids  = is_array($_POST[$idKey] ?? null)  ? $_POST[$idKey]  : [];
        $qtys = is_array($_POST[$qtyKey] ?? null) ? $_POST[$qtyKey] : [];
        $rows = [];
        foreach ($ids as $i => $id) {
            if (!is_scalar($id) || $id === '') {
                continue;
            }
            $qty = $qtys[$i] ?? 1;
            $rows[] = [(string) $id, is_scalar($qty) ? (string) $qty : '1'];
        }
        return array_slice($rows, 0, MAX_ROWS * 2);
    };
    $productRows = $readRows('product_id', 'product_qty');
    $serviceRows = $readRows('service_id', 'service_qty');

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Please enter your name (up to 100 characters).';
    }
    if ($email === '' && $whatsapp === '') {
        $errors[] = 'Please give an email address or a WhatsApp number. We send your quotation and invoice there.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors[] = 'The phone number looks invalid.';
    }
    if ($whatsapp !== '' && (!preg_match('/^[0-9+\-\s()]{9,20}$/', $whatsapp)
            || strlen(whatsapp_digits($whatsapp)) < 9 || strlen(whatsapp_digits($whatsapp)) > 15)) {
        $errors[] = 'The WhatsApp number looks invalid. Use digits only, e.g. 0977123456 or +260977123456.';
    }
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
        $errors[] = 'The email address looks invalid.';
    }
    if (mb_strlen($message) > 500) {
        $errors[] = 'Your message must be 500 characters or fewer.';
    }

    // Check that each item exists and has a valid quantity; the same item chosen twice is merged.
    // Services priced per unit (kW, m²) take a decimal size; everything else takes a whole number.
    $validate = function (array $rows, string $table, string $idCol, string $label) use ($pdo, &$errors): array {
        $clean = [];
        $isService = $table === 'Services';
        $check = $pdo->prepare($isService ? "SELECT unit FROM Services WHERE service_id = ?" : "SELECT 1 FROM $table WHERE $idCol = ?");
        foreach ($rows as [$id, $qty]) {
            if (!ctype_digit($id)) {
                $errors[] = "One of the selected {$label}s is not valid.";
                continue;
            }
            $check->execute([$id]);
            $found = $check->fetch(PDO::FETCH_NUM);
            if (!$found) {
                $errors[] = "One of the selected {$label}s no longer exists.";
                continue;
            }
            $unit = $isService ? $found[0] : null;
            if ($unit) {
                $amount = decimal_qty($qty);
                if ($amount === null) {
                    $errors[] = 'Enter a valid ' . strtolower(unit_hint($unit)) . ' in ' . $unit . ' (a number above 0, up to 2 decimals).';
                    continue;
                }
            } else {
                if (!ctype_digit($qty) || (int) $qty < 1 || (int) $qty > MAX_QTY) {
                    $errors[] = 'Quantities must be whole numbers from 1 to ' . MAX_QTY . '.';
                    continue;
                }
                $amount = (int) $qty;
            }
            $clean[(int) $id] = round(($clean[(int) $id] ?? 0) + $amount, 2);
        }
        return $clean;
    };
    $cleanProducts = $validate($productRows, 'Products', 'product_id', 'product');
    $cleanServices = $validate($serviceRows, 'Services', 'service_id', 'service');

    if (count($cleanProducts) > MAX_ROWS || count($cleanServices) > MAX_ROWS) {
        $errors[] = 'Please list at most ' . MAX_ROWS . ' products and ' . MAX_ROWS . ' services per inquiry.';
    }
    if (!$cleanProducts && !$cleanServices && !$errors) {
        $errors[] = 'Please choose at least one product or service.';
    }
    $errors = array_values(array_unique($errors));

    if (!$errors) {
        try {
            // The customer record, inquiry and items are saved together or not at all.
            $pdo->beginTransaction();

            $clientId = null;
            foreach ([['email', $email], ['whatsapp', $whatsapp], ['phone', $phone]] as [$col, $val]) {
                if (!$clientId && $val !== '') {
                    $find = $pdo->prepare("SELECT client_id FROM Clients WHERE $col = ?");
                    $find->execute([$val]);
                    $clientId = $find->fetchColumn() ?: null;
                }
            }

            if ($clientId) {
                $fill = $pdo->prepare(
                    "UPDATE Clients SET phone = IF(phone IS NULL OR phone = '', ?, phone),
                                        whatsapp = IF(whatsapp IS NULL OR whatsapp = '', ?, whatsapp),
                                        email = IF(email IS NULL OR email = '', ?, email)
                     WHERE client_id = ?"
                );
                $fill->execute([$phone !== '' ? $phone : null, $whatsapp !== '' ? $whatsapp : null,
                                $email !== '' ? $email : null, $clientId]);
            } else {
                $insert = $pdo->prepare("INSERT INTO Clients (name, email, phone, whatsapp) VALUES (?, ?, ?, ?)");
                $insert->execute([$name, $email !== '' ? $email : null, $phone !== '' ? $phone : null,
                                  $whatsapp !== '' ? $whatsapp : null]);
                $clientId = $pdo->lastInsertId();
            }

            $inq = $pdo->prepare("INSERT INTO Inquiries (client_id, user_id, message, date_requested) VALUES (?, ?, ?, CURDATE())");
            $inq->execute([$clientId, $userId, $message !== '' ? $message : null]);
            $inquiryId = (int) $pdo->lastInsertId();

            $item = $pdo->prepare("INSERT INTO InquiryItems (inquiry_id, product_id, service_id, quantity) VALUES (?, ?, ?, ?)");
            foreach ($cleanProducts as $pid => $qty) {
                $item->execute([$inquiryId, $pid, null, $qty]);
            }
            foreach ($cleanServices as $sid => $qty) {
                $item->execute([$inquiryId, null, $sid, $qty]);
            }

            $pdo->commit();
            $_SESSION['last_inquiry'] = $inquiryId;
            redirect('inquiry.php?sent=1');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Sorry, we could not save your inquiry. Please try again.';
        }
    }
}

$products = $pdo->query("SELECT product_id, name FROM Products ORDER BY name")->fetchAll();
$services = $pdo->query("SELECT service_id, name, unit, rate FROM Services ORDER BY name")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<?php if (isset($_GET['sent'])): ?>
    <?php $lastRef = isset($_SESSION['last_inquiry']) ? ref_code('INQ', (int) $_SESSION['last_inquiry']) : null; ?>
    <div class="card mx-auto" style="max-width: 36rem;">
        <div class="card-body p-4 text-center">
            <h4>Thank you, your inquiry has been sent</h4>
            <?php if ($lastRef): ?>
                <p class="mb-1">Your reference is</p>
                <p class="fs-3 fw-bold mb-2" style="color: var(--mk-navy);"><?= e($lastRef) ?></p>
            <?php endif; ?>
            <?php if (current_role() === 'customer'): ?>
                <p class="text-muted">Follow its progress and view your quotation under <a href="<?= e(url('customer/dashboard.php')) ?>">My Account</a>.</p>
            <?php else: ?>
                <p class="text-muted">
                    We will send your quotation to the email or WhatsApp number you gave. Keep the reference: you can check progress on
                    <a href="<?= e(url('track.php')) ?>">Track an inquiry</a>. Want to see everything in one place?
                    <a href="<?= e(url('register.php')) ?>">Create a free account</a>.
                </p>
            <?php endif; ?>
            <a href="<?= e(url('browse.php')) ?>" class="btn btn-primary">Back to products &amp; services</a>
        </div>
    </div>
<?php else: ?>
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <h3 class="mb-3">Make an inquiry</h3>
            <p class="text-muted">
                <?php if ($isCustomer): ?>You are logged in as <?= e($name) ?>, so you can follow this inquiry in <a href="<?= e(url('customer/dashboard.php')) ?>">My Account</a>.
                <?php else: ?>No account is needed. Give an email address or a WhatsApp number so we can send your quotation.
                    Or <a href="<?= e(url('login.php')) ?>">log in</a> / <a href="<?= e(url('register.php')) ?>">register</a> to track it online.<?php endif; ?>
            </p>

            <?php foreach ($errors as $err): ?>
                <div class="alert alert-danger py-2"><?= e($err) ?></div>
            <?php endforeach; ?>

            <form method="post" class="card card-body p-4" novalidate>
                <?= csrf_field() ?>
                <?php
                $blocks = [
                    ['key' => 'product', 'title' => 'Products',  'list' => $products, 'rows' => $productRows, 'idCol' => 'product_id', 'none' => '-- Choose a product --',  'add' => '+ Add another product'],
                    ['key' => 'service', 'title' => 'Services',  'list' => $services, 'rows' => $serviceRows, 'idCol' => 'service_id', 'none' => '-- Choose a service --',  'add' => '+ Add another service'],
                ];
                foreach ($blocks as $blk):
                    $rows = $blk['rows'] ?: [['', 1]];
                    $renderRow = function (string $selId, string $qty) use ($blk) { ?>
                        <div class="item-row mb-3">
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <select name="<?= $blk['key'] ?>_id[]" class="form-select" aria-label="<?= e($blk['title']) ?>">
                                        <option value=""><?= e($blk['none']) ?></option>
                                        <?php foreach ($blk['list'] as $opt): ?>
                                            <option value="<?= (int) $opt[$blk['idCol']] ?>"
                                                <?php if ($blk['key'] === 'service'): ?>
                                                    data-unit="<?= e((string) $opt['unit']) ?>" data-hint="<?= e(unit_hint($opt['unit'])) ?>" data-rate="<?= e($opt['rate']) ?>"
                                                <?php endif; ?>
                                                <?= $selId === (string) $opt[$blk['idCol']] ? 'selected' : '' ?>><?= e($opt['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-8 col-md-5">
                                    <div class="input-group">
                                        <input type="number" name="<?= $blk['key'] ?>_qty[]" class="form-control qty-input" min="1" max="1000" step="1"
                                               value="<?= e($qty) ?>" aria-label="Quantity">
                                        <span class="input-group-text unit-label d-none"></span>
                                    </div>
                                </div>
                                <div class="col-4 col-md-1">
                                    <button type="button" class="btn btn-outline-secondary w-100 remove-row" title="Remove" aria-label="Remove this row">&times;</button>
                                </div>
                            </div>
                            <div class="small text-muted row-note mt-1"></div>
                        </div>
                    <?php }; ?>
                    <fieldset class="mb-4 item-group" data-key="<?= $blk['key'] ?>">
                        <legend class="form-label fs-6 mb-1"><?= e($blk['title']) ?> <span class="text-muted fw-normal">(optional, add as many as you need)</span></legend>
                        <div class="row g-2 small text-muted mb-1 d-none d-md-flex"><div class="col-md-6">Item</div><div class="col-md-5">Quantity (or size, for solar and wiring)</div></div>
                        <div class="rows">
                            <?php foreach ($rows as [$selId, $qty]) { $renderRow((string) $selId, (string) $qty); } ?>
                        </div>
                        <template class="row-template"><?php $renderRow('', '1'); ?></template>
                        <button type="button" class="btn btn-sm btn-outline-primary add-row"><?= e($blk['add']) ?></button>
                    </fieldset>
                <?php endforeach; ?>
                <div class="form-text mb-3 mt-0">Choose at least one product or service. You can mix both.</div>
                <hr>
                <div class="mb-3">
                    <label class="form-label" for="name">Your name</label>
                    <input type="text" class="form-control" id="name" name="name" maxlength="100" value="<?= e($name) ?>" <?= $isCustomer ? 'readonly' : 'required' ?>>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($email) ?>" <?= $isCustomer ? 'readonly' : '' ?>>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="whatsapp">WhatsApp number</label>
                        <input type="text" class="form-control" id="whatsapp" name="whatsapp" maxlength="20" placeholder="e.g. 0977123456" value="<?= e($whatsapp) ?>">
                    </div>
                </div>
                <div class="form-text mb-3 mt-0">Give at least one: an email address or a WhatsApp number. Your quotation and invoice are sent there.</div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Other phone number (optional)</label>
                    <input type="text" class="form-control" id="phone" name="phone" maxlength="20" value="<?= e($phone) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="message">Message (optional)</label>
                    <textarea class="form-control" id="message" name="message" rows="3" maxlength="500"><?= e($message) ?></textarea>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Send inquiry</button>
                    <a href="<?= e(url('browse.php')) ?>" class="btn btn-outline-primary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
<?php if (!isset($_GET['sent'])): ?>
<script>
function money(n) {
    return 'K' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Adjust a row to the chosen item: services priced per kW or m² ask for a size and show an estimate.
function updateRow(row) {
    var select = row.querySelector('select');
    var input = row.querySelector('.qty-input');
    var label = row.querySelector('.unit-label');
    var note = row.querySelector('.row-note');
    var opt = select.options[select.selectedIndex];
    var unit = opt ? opt.getAttribute('data-unit') : '';
    if (unit) {
        input.step = '0.01';
        input.min = '0.01';
        input.max = '100000';
        input.placeholder = opt.getAttribute('data-hint');
        label.textContent = unit;
        label.classList.remove('d-none');
        var size = parseFloat(input.value);
        var rate = parseFloat(opt.getAttribute('data-rate'));
        var text = opt.getAttribute('data-hint') + ' in ' + unit + '. Rate: ' + money(rate) + ' per ' + unit + '.';
        if (size > 0) {
            text += ' Estimated cost: ' + money(size * rate) + ' (the final price is confirmed in your quotation).';
        }
        note.textContent = text;
    } else {
        input.step = '1';
        input.min = '1';
        input.max = '1000';
        input.placeholder = '';
        label.classList.add('d-none');
        note.textContent = '';
    }
}

document.querySelectorAll('.item-group').forEach(function (group) {
    var rows = group.querySelector('.rows');
    var tpl = group.querySelector('.row-template');
    group.querySelectorAll('.item-row').forEach(updateRow);
    group.querySelector('.add-row').addEventListener('click', function () {
        rows.appendChild(tpl.content.cloneNode(true));
        updateRow(rows.lastElementChild);
    });
    group.addEventListener('change', function (ev) {
        var row = ev.target.closest('.item-row');
        if (row && ev.target.tagName === 'SELECT') {
            var input = row.querySelector('.qty-input');
            var opt = ev.target.options[ev.target.selectedIndex];
            if (!opt.getAttribute('data-unit') && input.value.indexOf('.') !== -1) { input.value = 1; }
            updateRow(row);
        }
    });
    group.addEventListener('input', function (ev) {
        var row = ev.target.closest('.item-row');
        if (row) { updateRow(row); }
    });
    group.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.remove-row');
        if (!btn) { return; }
        var row = btn.closest('.item-row');
        if (rows.querySelectorAll('.item-row').length > 1) {
            row.remove();
        } else {
            row.querySelector('select').value = '';
            row.querySelector('.qty-input').value = 1;
            updateRow(row);
        }
    });
});
</script>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
