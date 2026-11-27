<?php

require_once __DIR__ . '/auth.php';

require_admin();
start_user_session();
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? null);
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string) ($_POST['status'] ?? '');
    if (!$orderId || !in_array($status, array('Processing', 'Dispatched', 'Delivered', 'Cancelled'), true)) {
        $error = 'Choose a valid order and status.';
    } else {
        $connection = db_connect();
        $statement = sqlsrv_query($connection, 'UPDATE Orders SET OrderStatus = ?, UpdatedAt = SYSUTCDATETIME() WHERE OrderId = ?', array($status, $orderId));
        if ($statement === false || sqlsrv_rows_affected($statement) !== 1) {
            error_log('Order status update failed: ' . json_encode(sqlsrv_errors() ?: array()));
            $error = 'The order status could not be updated.';
        } else {
            $_SESSION['admin_orders_message'] = 'Order status updated.';
            sqlsrv_close($connection);
            header('Location: admin_orders.php');
            exit();
        }
        sqlsrv_close($connection);
    }
}

$message = $_SESSION['admin_orders_message'] ?? null;
unset($_SESSION['admin_orders_message']);
$connection = db_connect();
$statement = sqlsrv_query($connection, 'SELECT OrderId, UserId, OrderStatus, PaymentStatus, TotalAmount, CreatedAt FROM Orders ORDER BY CreatedAt DESC');
if ($statement === false) {
    error_log('Admin order listing failed: ' . json_encode(sqlsrv_errors() ?: array()));
    sqlsrv_close($connection);
    throw new RuntimeException('Orders are temporarily unavailable.');
}
$orders = array();
while ($row = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC)) {
    $orders[] = $row;
}
sqlsrv_close($connection);
$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order management | Price Prestige Motors</title>
<link rel="stylesheet" href="styles.css">
<style>
.status-form{display:flex;gap:8px}.status-form select{background:#fff;border:1px solid var(--line);font:inherit;padding:8px}.status-form button{background:var(--teal);border:0;color:#fff;cursor:pointer;padding:8px}
</style>
</head>
<body>
<nav class="site-nav"><a class="brand" href="index.php">PRICE PRESTIGE MOTORS</a><div class="nav-links"><a href="admin_products.php">Products</a><a href="stats.php">Dashboard</a></div></nav>
<main class="page-shell">
<span class="eyebrow">Admin tools</span><h1>Order management</h1>
<p class="lede">Update fulfillment status for customer order tracking.</p>
<?php if ($message): ?><p class="message" role="status"><?php echo e($message); ?></p><?php endif; ?>
<?php if ($error): ?><p class="message" role="alert"><?php echo e($error); ?></p><?php endif; ?>
<div class="table-wrap"><table>
<thead><tr><th>Order</th><th>Customer</th><th>Created</th><th>Payment</th><th>Total</th><th>Status</th></tr></thead>
<tbody>
<?php if (!$orders): ?><tr><td colspan="6">There are no orders yet.</td></tr><?php endif; ?>
<?php foreach ($orders as $order): ?>
<tr>
    <td>#<?php echo (int) $order['OrderId']; ?></td>
    <td><?php echo (int) $order['UserId']; ?></td>
    <td><?php echo e($order['CreatedAt'] instanceof DateTimeInterface ? $order['CreatedAt']->format('Y-m-d H:i:s') : $order['CreatedAt']); ?></td>
    <td><?php echo e($order['PaymentStatus']); ?></td>
    <td>&pound;<?php echo number_format((float) $order['TotalAmount'], 2); ?></td>
    <td><form class="status-form" method="post">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="order_id" value="<?php echo (int) $order['OrderId']; ?>">
        <select name="status" aria-label="Status for order <?php echo (int) $order['OrderId']; ?>">
        <?php foreach (array('Processing', 'Dispatched', 'Delivered', 'Cancelled') as $status): ?>
            <option value="<?php echo e($status); ?>" <?php echo $order['OrderStatus'] === $status ? 'selected' : ''; ?>><?php echo e($status); ?></option>
        <?php endforeach; ?>
        </select>
        <button type="submit">Save</button>
    </form></td>
</tr>
<?php endforeach; ?>
</tbody>
</table></div>
</main>
</body>
</html>
