<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/vehicle_data.php';

start_user_session();
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

$vehicles = vehicle_catalogue();
$notice = $_SESSION['cart_notice'] ?? null;
unset($_SESSION['cart_notice']);
$vehiclesByProductId = array();
foreach ($vehicles as $vehicle) {
    $vehiclesByProductId[$vehicle['product_id']] = $vehicle;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? null);
    $action = (string) ($_POST['action'] ?? '');
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$productId || !in_array($action, array('remove', 'update'), true)) {
        http_response_code(400);
        exit('Invalid cart request.');
    }

    if ($action === 'remove') {
        unset($_SESSION['cart'][$productId]);
    } else {
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity < 1 || !isset($vehiclesByProductId[$productId]) || $quantity > $vehiclesByProductId[$productId]['stock']) {
            http_response_code(400);
            exit('Choose a quantity available in stock.');
        }
        $_SESSION['cart'][$productId] = $quantity;
    }

    header('Location: cart.php');
    exit();
}

$lines = array();
$total = 0.0;
foreach ($_SESSION['cart'] as $productId => $quantity) {
    $productId = (int) $productId;
    if (!isset($vehiclesByProductId[$productId])) {
        $lines[] = array('product_id' => $productId, 'quantity' => (int) $quantity, 'vehicle' => null);
        continue;
    }

    $vehicle = $vehiclesByProductId[$productId];
    $lineTotal = $vehicle['price'] * (int) $quantity;
    $total += $lineTotal;
    $lines[] = array(
        'product_id' => $productId,
        'quantity' => (int) $quantity,
        'vehicle' => $vehicle,
        'line_total' => $lineTotal
    );
}
$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your cart | Price Prestige Motors</title>
<link rel="stylesheet" href="styles.css">
<style>
.cart-item{align-items:center;border-bottom:1px solid var(--line);display:grid;gap:18px;grid-template-columns:110px 1fr auto;padding:18px 0}
.cart-item img{height:80px;object-fit:cover;width:110px}.cart-item p{color:var(--muted);margin:4px 0}
.cart-controls{align-items:center;display:flex;gap:12px}.cart-controls input{max-width:90px}.cart-controls button,.cart-controls a{background:transparent;border:0;color:var(--teal);cursor:pointer;font:inherit;text-decoration:underline}
.unavailable{color:#a12920!important}.cart-total{margin:24px 0}.cart-actions{display:flex;flex-wrap:wrap;gap:12px}
@media(max-width:600px){.cart-item{grid-template-columns:72px 1fr}.cart-item img{height:62px;width:72px}.cart-controls{grid-column:2}}
</style>
</head>
<body>
<nav class="site-nav">
    <a class="brand" href="index.php">PRICE PRESTIGE MOTORS</a>
    <div class="nav-links"><a href="products.php">Inventory</a><a href="orders.php">My orders</a><a href="account.php">My account</a></div>
</nav>
<main class="page-shell narrow-shell">
<section class="surface">
    <span class="eyebrow">Your selection</span>
    <h1>Your cart</h1>
    <?php if ($catalogueNotice = vehicle_catalogue_preview_notice()): ?><p role="status"><?php echo e($catalogueNotice); ?></p><?php endif; ?>
    <p>Review your vehicle selection before the simulated checkout.</p>
    <?php if ($notice): ?><p class="message" role="status"><?php echo e($notice); ?></p><?php endif; ?>
    <div class="cart-lines">
    <?php if (!$lines): ?>
        <p class="message">Your cart is empty. <a href="products.php">Browse inventory</a>.</p>
    <?php else: ?>
        <?php foreach ($lines as $line): ?>
            <article class="cart-item">
                <?php if ($line['vehicle']): ?>
                    <img src="<?php echo e($line['vehicle']['photo']); ?>" alt="">
                    <div><strong><?php echo e($line['vehicle']['make'] . ' ' . $line['vehicle']['model']); ?></strong><p>&pound;<?php echo number_format($line['vehicle']['price'], 2); ?> each</p><p><?php echo $line['vehicle']['stock']; ?> available</p></div>
                    <form class="cart-controls" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="product_id" value="<?php echo (int) $line['product_id']; ?>">
                        <label for="quantity-<?php echo (int) $line['product_id']; ?>">Qty</label>
                        <input id="quantity-<?php echo (int) $line['product_id']; ?>" type="number" name="quantity" min="1" max="<?php echo $line['vehicle']['stock']; ?>" value="<?php echo (int) $line['quantity']; ?>" required>
                        <button name="action" value="update" type="submit">Update</button>
                        <button name="action" value="remove" type="submit">Remove</button>
                    </form>
                <?php else: ?>
                    <div></div><div><strong>Product no longer available</strong><p class="unavailable">Remove this item to continue.</p></div>
                    <form method="post"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="product_id" value="<?php echo (int) $line['product_id']; ?>"><button class="remove-btn" name="action" value="remove" type="submit">Remove</button></form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>
    <div class="cart-total"><span>Total</span><strong>&pound;<?php echo number_format($total, 2); ?></strong></div>
    <div class="cart-actions">
        <?php if ($lines && count($lines) === count(array_filter($lines, function ($line) { return $line['vehicle'] !== null && $line['vehicle']['stock'] >= $line['quantity']; }))): ?>
            <a href="checkout.php" class="btn">Proceed to checkout</a>
        <?php endif; ?>
        <a href="products.php" class="btn btn-secondary">Continue shopping</a>
    </div>
</section>
</main>
</body>
</html>
