<?php
// Homepage.
require __DIR__ . '/includes/init.php';

$pageTitle = 'Home';
$activeNav = 'home';
$fullWidth = true;

$productCount = (int) $pdo->query("SELECT COUNT(*) FROM Products")->fetchColumn();
$serviceCount = (int) $pdo->query("SELECT COUNT(*) FROM Services")->fetchColumn();

include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container">
        <h1>Electrical products and <span class="accent">engineering services</span>, under one roof.</h1>
        <p class="lead mt-3 mb-0">
            MK Engineering supplies electrical equipment and delivers installation, fault diagnosis and
            cabling services. Browse what we offer and send us an inquiry. An account is optional.
        </p>
    </div>
</section>

<div class="container hero-actions">
    <?php render_flash(); ?>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card action-card">
                <div class="card-body p-4">
                    <h4>Browse our products and services</h4>
                    <p class="text-muted">
                        <?= $productCount ?> products and <?= $serviceCount ?> services currently on offer.
                        Found something you need? Send an inquiry and our team will get back to you.
                    </p>
                    <a href="<?= e(url('browse.php')) ?>" class="btn btn-primary">Browse products &amp; services</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card action-card navy">
                <div class="card-body p-4">
                    <?php if (current_role()): ?>
                        <h4>Welcome back</h4>
                        <p class="text-muted">You are signed in as <?= e($_SESSION['name'] ?? '') ?><?= current_role() === 'customer' ? '' : ' (' . e(current_role()) . ')' ?>.</p>
                        <a href="<?= e(url(dashboard_path())) ?>" class="btn btn-navy">Go to my <?= current_role() === 'customer' ? 'account' : 'dashboard' ?></a>
                    <?php else: ?>
                        <h4>Log in or register</h4>
                        <p class="text-muted">
                            Customers can register (optional) to track inquiries and see quotations and invoices online.
                            Staff and admin sign in here too.
                        </p>
                        <a href="<?= e(url('login.php')) ?>" class="btn btn-navy">Log in</a>
                        <a href="<?= e(url('register.php')) ?>" class="btn btn-outline-primary">Register</a>
                        <a href="<?= e(url('track.php')) ?>" class="btn btn-link">Track an inquiry</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <h5 class="mt-5 mb-3">How an inquiry works</h5>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <span class="step-num mb-2">1</span>
                <h6 class="mb-1">Browse</h6>
                <p class="text-muted small mb-0">Look through our electrical products and engineering services.</p>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <span class="step-num mb-2">2</span>
                <h6 class="mb-1">Send an inquiry</h6>
                <p class="text-muted small mb-0">Leave your name and an email or WhatsApp number. An account is optional and no payment is needed.</p>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <span class="step-num mb-2">3</span>
                <h6 class="mb-1">We contact you</h6>
                <p class="text-muted small mb-0">We send you a quotation. If you accept, we arrange your order or service visit and invoice you.</p>
            </div></div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
