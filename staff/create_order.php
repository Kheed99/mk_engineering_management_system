<?php
// Staff: record an order for products and/or services.
require __DIR__ . '/../includes/init.php';
require_role(['staff', 'admin']);

$pageTitle = 'New Order';
$activeNav = 'new-order';

$error = '';
$clientId   = whole_number($_GET['client_id'] ?? '');
$inquiryId  = whole_number($_GET['inquiry_id'] ?? '');
$preProducts = [];
$preServices = [];

if ($inquiryId) {
    $stmt = $pdo->prepare("SELECT client_id FROM Inquiries WHERE inquiry_id = ?");
    $stmt->execute([$inquiryId]);
    if ($inq = $stmt->fetch()) {
        $clientId = (int) $inq['client_id'];
        $stmt = $pdo->prepare("SELECT product_id, service_id, quantity FROM InquiryItems WHERE inquiry_id = ?");
        $stmt->execute([$inquiryId]);
        foreach ($stmt->fetchAll() as $it) {
            if ($it['product_id'] !== null) {
                $preProducts[(int) $it['product_id']] = (int) $it['quantity'];
            } else {
                $preServices[(int) $it['service_id']] = (float) $it['quantity'];
            }
        }
    } else {
        $inquiryId = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $clientId     = whole_number($_POST['client_id'] ?? '');
    $inquiryId    = whole_number($_POST['inquiry_id'] ?? '');
    $productIds   = $_POST['product_id'] ?? [];
    $productQtys  = $_POST['product_qty'] ?? [];
    $serviceIds   = $_POST['service_id'] ?? [];
    $serviceQtys  = $_POST['service_qty'] ?? [];

    try {
        if (!$clientId) {
            throw new RuntimeException('Please select a customer.');
        }
        $exists = $pdo->prepare("SELECT 1 FROM Clients WHERE client_id = ?");
        $exists->execute([$clientId]);
        if (!$exists->fetchColumn()) {
            throw new RuntimeException('That customer does not exist.');
        }

        // The order, its items and the stock changes are saved together or not at all.
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO Orders (client_id, order_date, total_amount) VALUES (?, CURDATE(), 0)");
        $stmt->execute([$clientId]);
        $orderId = (int) $pdo->lastInsertId();

        $total = 0.0;
        $items = 0;

        foreach ($productIds as $i => $pid) {
            $qty = whole_number($productQtys[$i] ?? '');
            if ($pid === '' || !$qty) {
                continue;
            }
            // FOR UPDATE locks the row so two orders cannot sell the same last items.
            $stmt = $pdo->prepare("SELECT name, unit_price, quantity_in_stock FROM Products WHERE product_id = ? FOR UPDATE");
            $stmt->execute([$pid]);
            $product = $stmt->fetch();
            if (!$product) {
                throw new RuntimeException('One of the selected products no longer exists.');
            }
            if ($product['quantity_in_stock'] < $qty) {
                throw new RuntimeException('Not enough stock for ' . $product['name']
                    . ' (only ' . $product['quantity_in_stock'] . ' left).');
            }

            $stmt = $pdo->prepare("INSERT INTO OrderProducts (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$orderId, $pid, $qty, $product['unit_price']]);

            $stmt = $pdo->prepare("UPDATE Products SET quantity_in_stock = quantity_in_stock - ? WHERE product_id = ?");
            $stmt->execute([$qty, $pid]);

            $total += $qty * $product['unit_price'];
            $items++;
        }

        foreach ($serviceIds as $i => $sid) {
            $raw = trim((string) ($serviceQtys[$i] ?? ''));
            if ($sid === '' || $raw === '' || (is_numeric($raw) && (float) $raw === 0.0)) {
                continue;
            }
            $stmt = $pdo->prepare("SELECT rate, unit FROM Services WHERE service_id = ?");
            $stmt->execute([$sid]);
            $service = $stmt->fetch();
            if (!$service) {
                throw new RuntimeException('One of the selected services no longer exists.');
            }
            // Per kW / m² services take a decimal size; other services a whole number.
            $qty = $service['unit'] ? decimal_qty($raw) : whole_number($raw);
            if (!$qty) {
                throw new RuntimeException('Enter a valid quantity for each service (whole numbers, or a size above 0 for kW and m² services).');
            }

            $stmt = $pdo->prepare("INSERT INTO OrderServices (order_id, service_id, quantity, rate) VALUES (?, ?, ?, ?)");
            $stmt->execute([$orderId, $sid, $qty, $service['rate']]);

            $total += round($qty * $service['rate'], 2);
            $items++;
        }

        if ($items === 0) {
            throw new RuntimeException('Add at least one product or service with a quantity.');
        }

        $stmt = $pdo->prepare("UPDATE Orders SET total_amount = ? WHERE order_id = ?");
        $stmt->execute([$total, $orderId]);

        if ($inquiryId) {
            $stmt = $pdo->prepare("UPDATE Inquiries SET status = 'closed' WHERE inquiry_id = ? AND client_id = ?");
            $stmt->execute([$inquiryId, $clientId]);
        }

        $pdo->commit();
        redirect('staff/order_invoice.php?id=' . $orderId);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'The order could not be saved. Please try again.';
    }
}

$clients  = $pdo->query("SELECT client_id, name, phone FROM Clients ORDER BY name")->fetchAll();
$products = $pdo->query("SELECT product_id, name, unit_price, quantity_in_stock FROM Products ORDER BY name")->fetchAll();
$services = $pdo->query("SELECT service_id, name, rate, unit FROM Services ORDER BY name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><h3>New order</h3></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<form method="post" class="card card-body p-4">
    <?= csrf_field() ?>
    <input type="hidden" name="inquiry_id" value="<?= (int) $inquiryId ?>">

    <div class="row mb-3">
        <div class="col-md-5">
            <label class="form-label">Customer</label>
            <select name="client_id" class="form-select" required>
                <option value="">-- Select customer --</option>
                <?php foreach ($clients as $c): ?>
                    <option value="<?= (int) $c['client_id'] ?>" <?= (int) $clientId === (int) $c['client_id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?><?= $c['phone'] ? ' (' . e($c['phone']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">Not listed? <a href="customers.php">Add the customer first</a>.</div>
        </div>
    </div>

    <?php
    $productRows = [];
    foreach ($preProducts as $id => $q) { $productRows[] = [$id, $q]; }
    while (count($productRows) < 3) { $productRows[] = [0, '']; }
    $serviceRows = [];
    foreach ($preServices as $id => $q) { $serviceRows[] = [$id, $q]; }
    while (count($serviceRows) < 2) { $serviceRows[] = [0, '']; }
    ?>
    <h5 class="mt-2">Products</h5>
    <?php foreach ($productRows as [$selId, $qty]): ?>
        <div class="row g-2 mb-2">
            <div class="col-md-6">
                <select name="product_id[]" class="form-select">
                    <option value="">-- none --</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['product_id'] ?>" <?= (int) $selId === (int) $p['product_id'] ? 'selected' : '' ?>>
                            <?= e($p['name']) ?> (<?= e(money($p['unit_price'])) ?>, stock: <?= (int) $p['quantity_in_stock'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" name="product_qty[]" class="form-control" placeholder="Qty" min="1" value="<?= e($qty) ?>">
            </div>
        </div>
    <?php endforeach; ?>

    <h5 class="mt-4">Services</h5>
    <?php foreach ($serviceRows as [$selId, $qty]): ?>
        <div class="row g-2 mb-2">
            <div class="col-md-6">
                <select name="service_id[]" class="form-select">
                    <option value="">-- none --</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?= (int) $s['service_id'] ?>" <?= (int) $selId === (int) $s['service_id'] ? 'selected' : '' ?>>
                            <?= e($s['name']) ?> (<?= e(rate_text($s)) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" name="service_qty[]" class="form-control" placeholder="Qty or size" min="0.01" step="0.01" value="<?= e($qty === '' ? '' : qty_text($qty)) ?>">
            </div>
        </div>
    <?php endforeach; ?>

    <div class="mt-4">
        <button class="btn btn-primary">Save order &amp; generate invoice</button>
        <a href="orders.php" class="btn btn-outline-primary">Cancel</a>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
