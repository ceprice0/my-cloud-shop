<?php

require_once __DIR__ . '/auth.php';

$user = require_signed_in();
$connection = db_connect();
$statement = sqlsrv_query(
    $connection,
    'SELECT o.OrderId, o.OrderStatus, o.PaymentMethod, o.PaymentStatus, o.TotalAmount, o.CreatedAt,
            i.ProductName, i.Quantity, i.UnitPrice
     FROM Orders o
     INNER JOIN OrderItems i ON i.OrderId = o.OrderId
     WHERE o.UserId = ?
     ORDER BY o.CreatedAt DESC, o.OrderId DESC',
    array($user['id'])
);
if ($statement === false) {
    error_log('Order history query failed: ' . json_encode(sqlsrv_errors() ?: array()));
    sqlsrv_close($connection);
    throw new RuntimeException('Order tracking is temporarily unavailable.');
}

$orders = array();
while ($row = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC)) {
    $id = (int) $row['OrderId'];
    if (!isset($orders[$id])) {
        $created = $row['CreatedAt'] instanceof DateTimeInterface ? $row['CreatedAt']->format('Y-m-d H:i:s') : (string) $row['CreatedAt'];
        $orders[$id] = array(
            'status' => (string) $row['OrderStatus'],
            'payment_method' => (string) $row['PaymentMethod'],
            'payment_status' => (string) $row['PaymentStatus'],
            'total' => (float) $row['TotalAmount'],
            'created' => $created,
            'items' => array()
        );
    }
    $orders[$id]['items'][] = array(
        'name' => (string) $row['ProductName'],
        'quantity' => (int) $row['Quantity'],
        'price' => (float) $row['UnitPrice']
    );
}
sqlsrv_close($connection);

$placedOrder = filter_var($_GET['placed'] ?? null, FILTER_VALIDATE_INT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="30">
<title>Order tracking | Price Prestige Motors</title>
<link rel="stylesheet" href="styles.css">
<style>
.order-card{background:var(--surface);border:1px solid var(--line);margin:24px 0;padding:24px}
.order-head{align-items:center;display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between}
.order-items{border-top:1px solid var(--line);list-style:none;margin:18px 0 0;padding:12px 0 0}
.order-items li{display:flex;justify-content:space-between;padding:6px 0}
.status{color:var(--teal);font-weight:700}
</style>
</head>
<body>
<nav class="site-nav"><a class="brand" href="index.php">PRICE PRESTIGE MOTORS</a><div class="nav-links"><a href="products.php">Inventory</a><a href="cart.php">Cart</a><a href="account.php">My account</a></div></nav>
<main class="page-shell">
<span class="eyebrow">Your orders</span>
<h1>Order tracking</h1>
<p class="lede">Order statuses are refreshed every 30 seconds from the live store database. Payment references are simulated and no funds are transferred.</p>
<?php if ($placedOrder): ?><div class="message" role="status">Your demo order #<?php echo (int) $placedOrder; ?> was placed successfully.</div><?php endif; ?>
<?php if (!$orders): ?>
    <p class="message">You have no orders yet. <a href="products.php">Browse inventory</a>.</p>
<?php else: ?>
    <?php foreach ($orders as $id => $order): ?>
        <article class="order-card">
            <div class="order-head">
                <strong>Order #<?php echo (int) $id; ?></strong>
                <span class="status"><?php echo e($order['status']); ?></span>
                <span><?php echo e($order['created']); ?></span>
            </div>
            <ul class="order-items">
                <?php foreach ($order['items'] as $item): ?>
                    <li><span><?php echo e($item['name']); ?> &times; <?php echo (int) $item['quantity']; ?></span><span>&pound;<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span></li>
                <?php endforeach; ?>
            </ul>
            <p>Payment: <?php echo e(str_replace('demo_', 'simulated ', $order['payment_method'])); ?> (<?php echo e($order['payment_status']); ?>)</p>
            <p><strong>Total: &pound;<?php echo number_format($order['total'], 2); ?></strong></p>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
</main>
</body>
</html>
