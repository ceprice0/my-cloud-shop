<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$totalUsers = 0;
$totalProducts = 0;
$totalOrders = 0;
$error = null;

try {
    require_admin();
    $conn = db_connect();
    $stmt = sqlsrv_query(
        $conn,
        'SELECT
            (SELECT COUNT(*) FROM shopusers) AS totalusers,
            (SELECT COUNT(*) FROM Products WHERE IsActive = 1) AS totalproducts,
            (SELECT COUNT(*) FROM Orders) AS totalorders'
    );

    if ($stmt === false) {
        throw new RuntimeException('Dashboard query failed.');
    }

    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $totalUsers = (int) ($row['totalusers'] ?? 0);
    $totalProducts = (int) ($row['totalproducts'] ?? 0);
    $totalOrders = (int) ($row['totalorders'] ?? 0);
    sqlsrv_close($conn);
} catch (Throwable $exception) {
    error_log('Dashboard unavailable: ' . $exception->getMessage());
    $error = 'Analytics are temporarily unavailable. Please try again later.';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Price Prestige Motors Analytics Dashboard</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    background:linear-gradient(135deg,#0f172a,#1e293b);
    color:white;
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
}

.card{
    background:#1e293b;
    width:650px;
    padding:40px;
    border-radius:15px;
    box-shadow:0 10px 30px rgba(0,0,0,0.3);
    text-align:center;
}

h1{
    margin-bottom:20px;
}

.number{
    font-size:80px;
    color:#38bdf8;
    font-weight:bold;
    margin:20px 0;
}

.metric{
    background:#334155;
    padding:15px;
    border-radius:10px;
    margin:10px 0;
    font-size:18px;
}

.btn{
    display:inline-block;
    margin-top:25px;
    padding:12px 25px;
    background:#2563eb;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-weight:bold;
}

.btn:hover{
    background:#1d4ed8;
}

</style>

<link rel="stylesheet" href="styles.css">

</head>

<body>

<nav class="site-nav">
    <a class="brand" href="index.php">PRICE PRESTIGE MOTORS</a>
    <div class="nav-links">
        <a href="products.php">Shop</a>
        <a href="register.php">Create account</a>
        <a href="cart.php">Cart</a>
        <a href="users.php">Customers</a>
    </div>
</nav>

<main class="page-shell dashboard">
<div class="surface">
    <span class="eyebrow">Admin view</span>
    <h1>Store overview</h1>

    <p>Total Registered Customers</p>

    <?php if ($error): ?>
        <div class="metric" role="alert">
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <div class="number">
        <?php echo $error ? '—' : $totalUsers; ?>
    </div>

    <hr style="margin:25px 0;">

    <div class="metrics">
    <div class="metric">
        <strong>Products available: <?php echo $error ? 'Unavailable' : $totalProducts; ?></strong>
        <span>Current catalogue items</span>
    </div>

    <div class="metric">
        <strong>Orders placed: <?php echo $error ? 'Unavailable' : $totalOrders; ?></strong>
        <span>Live order activity</span>
    </div>

    <div class="metric">
        <strong>Registered customers: <?php echo $error ? 'Unavailable' : $totalUsers; ?></strong>
        <span>Live database count</span>
    </div>

    <div class="metric">
        <strong>Platform</strong>
        <span>Microsoft Azure App Service</span>
    </div>

    <div class="metric">
        <strong>Database</strong>
        <span>Azure SQL Database</span>
    </div>

    <div class="metric">
        <strong>Deployment</strong>
        <span>GitHub Actions CI/CD</span>
    </div>
    </div>

    <a href="admin_products.php" class="btn">Manage products</a>
    <a href="admin_orders.php" class="btn">Manage orders</a>
    <a href="index.php" class="btn">Back home</a>

</div>
</main>

</body>
</html>
``