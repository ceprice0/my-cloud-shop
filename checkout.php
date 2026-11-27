<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/vehicle_data.php';

$user = require_signed_in();
start_user_session();
$cart = $_SESSION['cart'] ?? array();
$error = null;
$orderId = null;

if (!$cart) {
    header('Location: cart.php');
    exit();
}

$catalogue = vehicle_catalogue();
$previewMode = vehicle_catalogue_is_preview();
if ($previewMode) {
    $error = 'Checkout is unavailable until live inventory is restored.';
}
$catalogueByProductId = array();
$displayTotal = 0.0;
foreach ($catalogue as $vehicle) {
    $catalogueByProductId[$vehicle['product_id']] = $vehicle;
}
foreach ($cart as $productId => $quantity) {
    if (isset($catalogueByProductId[(int) $productId])) {
        $displayTotal += $catalogueByProductId[(int) $productId]['price'] * (int) $quantity;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$previewMode) {
    verify_csrf_token($_POST['csrf_token'] ?? null);
    $paymentMethod = (string) ($_POST['payment_method'] ?? '');
    if (!in_array($paymentMethod, array('demo_card', 'demo_wallet', 'demo_bank'), true)) {
        $error = 'Choose one of the available virtual payment methods.';
    } else {
        $connection = null;
        $transactionStarted = false;
        try {
            $connection = db_connect();
            if (!sqlsrv_begin_transaction($connection)) {
                error_log('Checkout transaction could not start: ' . json_encode(sqlsrv_errors() ?: array()));
                throw new RuntimeException('Checkout is temporarily unavailable.');
            }
            $transactionStarted = true;

            $products = array();
            $total = 0.0;
            foreach ($cart as $productId => $quantity) {
                $productId = filter_var($productId, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
                if (!$productId || !$quantity || $quantity < 1) {
                    throw new DomainException('Your cart contains an invalid item. Please review it and try again.');
                }

                $statement = sqlsrv_query(
                    $connection,
                    "SELECT ProductId, CONCAT(Make, ' ', Model) AS ProductName, Price, StockQuantity
                     FROM Products WITH (UPDLOCK, ROWLOCK) WHERE ProductId = ? AND IsActive = 1",
                    array($productId)
                );
                if ($statement === false) {
                    error_log('Checkout product lookup failed: ' . json_encode(sqlsrv_errors() ?: array()));
                    throw new RuntimeException('Checkout is temporarily unavailable.');
                }
                $product = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);
                if (!$product || (int) $product['StockQuantity'] < $quantity) {
                    throw new DomainException('A vehicle in your cart is no longer available in the requested quantity. Please review your cart.');
                }

                $product['Quantity'] = $quantity;
                $product['Price'] = (float) $product['Price'];
                $products[] = $product;
                $total += $product['Price'] * $quantity;
            }

            $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(6)));
            $statement = sqlsrv_query(
                $connection,
                "INSERT INTO Orders (UserId, OrderStatus, PaymentMethod, PaymentStatus, PaymentReference, TotalAmount)
                 OUTPUT INSERTED.OrderId
                 VALUES (?, 'Processing', ?, 'SimulatedApproved', ?, ?)",
                array($user['id'], $paymentMethod, $reference, $total)
            );
            if ($statement === false) {
                error_log('Order creation failed: ' . json_encode(sqlsrv_errors() ?: array()));
                throw new RuntimeException('Checkout is temporarily unavailable.');
            }
            $order = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);
            if (!$order) {
                throw new DomainException('Checkout did not return an order reference.');
            }
            $orderId = (int) $order['OrderId'];

            foreach ($products as $product) {
                $statement = sqlsrv_query(
                    $connection,
                    'UPDATE Products SET StockQuantity = StockQuantity - ?, UpdatedAt = SYSUTCDATETIME() WHERE ProductId = ? AND StockQuantity >= ?',
                    array($product['Quantity'], $product['ProductId'], $product['Quantity'])
                );
                if ($statement === false || sqlsrv_rows_affected($statement) !== 1) {
                    error_log('Inventory decrement failed during checkout: ' . json_encode(sqlsrv_errors() ?: array()));
                    throw new DomainException('Inventory changed during checkout. Please review your cart and try again.');
                }

                $statement = sqlsrv_query(
                    $connection,
                    'INSERT INTO OrderItems (OrderId, ProductId, ProductName, Quantity, UnitPrice) VALUES (?, ?, ?, ?, ?)',
                    array($orderId, $product['ProductId'], $product['ProductName'], $product['Quantity'], $product['Price'])
                );
                if ($statement === false) {
                    error_log('Order item creation failed: ' . json_encode(sqlsrv_errors() ?: array()));
                    throw new RuntimeException('Checkout is temporarily unavailable.');
                }
            }

            if (!sqlsrv_commit($connection)) {
                error_log('Checkout commit failed: ' . json_encode(sqlsrv_errors() ?: array()));
                throw new RuntimeException('Checkout is temporarily unavailable.');
            }
            $transactionStarted = false;
            $_SESSION['cart'] = array();
            header('Location: orders.php?placed=' . $orderId);
            exit();
        } catch (Throwable $exception) {
            if ($transactionStarted && $connection) {
                sqlsrv_rollback($connection);
            }
            if ($exception instanceof DomainException) {
                $error = $exception->getMessage();
            } else {
                error_log('Checkout failed: ' . $exception->getMessage());
                $error = 'Checkout could not be completed. Please try again.';
            }
        } finally {
            if ($connection) {
                sqlsrv_close($connection);
            }
        }
    }
}

$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Secure checkout | Price Prestige Motors</title>
<link rel="stylesheet" href="styles.css">
<style>
.checkout-form{margin-top:24px}.checkout-form select{background:#fff;border:1px solid var(--line);font:inherit;padding:14px;width:100%}.notice{background:#fff7e6;border:1px solid #e8cf93;margin:18px 0;padding:16px}.error{background:#fbe9e7;color:#9b2c25;margin:18px 0;padding:14px}
</style>
</head>
<body>
<nav class="site-nav"><a class="brand" href="index.php">PRICE PRESTIGE MOTORS</a><div class="nav-links"><a href="cart.php">Cart</a><a href="orders.php">My orders</a></div></nav>
<main class="page-shell narrow-shell">
<section class="surface">
    <span class="eyebrow">Demo payment</span>
    <h1>Checkout</h1>
    <?php if ($catalogueNotice = vehicle_catalogue_preview_notice()): ?><p role="status"><?php echo e($catalogueNotice); ?></p><?php endif; ?>
    <p>Signed in as <?php echo e($user['email']); ?>. Your current cart total is checked again against live inventory before an order is recorded.</p>
    <div class="notice"><strong>Virtual payment only.</strong> No real payment is taken. Do not enter card numbers or payment credentials.</div>
    <?php if ($error): ?><div class="error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
    <form class="checkout-form" method="post">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <label for="payment_method">Virtual payment method</label>
        <select id="payment_method" name="payment_method" required>
            <option value="">Choose a method</option>
            <option value="demo_card">Simulated card</option>
            <option value="demo_wallet">Simulated digital wallet</option>
            <option value="demo_bank">Simulated bank transfer</option>
        </select>
        <p class="cart-total"><span>Order total</span><strong>&pound;<?php echo number_format($displayTotal, 2); ?></strong></p>
        <button class="btn" type="submit" <?php echo $previewMode ? 'disabled' : ''; ?>>Place demo order</button>
        <a class="btn btn-secondary" href="cart.php">Return to cart</a>
    </form>
</section>
</main>
</body>
</html>
