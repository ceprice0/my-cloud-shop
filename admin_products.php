<?php

require_once __DIR__ . '/auth.php';

require_admin();
start_user_session();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? null);
    $action = (string) ($_POST['action'] ?? '');
    $rawProductId = (string) ($_POST['product_id'] ?? '');
    $productId = $rawProductId === '' ? null : filter_var($rawProductId, FILTER_VALIDATE_INT);
    $connection = null;

    try {
        $connection = db_connect();
        if ($action === 'toggle' && $productId) {
            $statement = sqlsrv_query(
                $connection,
                'UPDATE Products SET IsActive = CASE WHEN IsActive = 1 THEN 0 ELSE 1 END, UpdatedAt = SYSUTCDATETIME() WHERE ProductId = ?',
                array($productId)
            );
            if ($statement === false || sqlsrv_rows_affected($statement) !== 1) {
                throw new RuntimeException('Product visibility could not be updated.');
            }
        } elseif ($action === 'save') {
            if ($rawProductId !== '' && !$productId) {
                throw new DomainException('Choose a valid product to update.');
            }
            $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
            $year = filter_var($_POST['year'] ?? null, FILTER_VALIDATE_INT);
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            $make = trim((string) ($_POST['make'] ?? ''));
            $model = trim((string) ($_POST['model'] ?? ''));
            $type = (string) ($_POST['type'] ?? '');
            $mileage = trim((string) ($_POST['mileage'] ?? ''));
            $engine = trim((string) ($_POST['engine'] ?? ''));
            $tag = trim((string) ($_POST['tag'] ?? ''));
            $photo = trim((string) ($_POST['photo'] ?? ''));
            $types = array('Sports car', 'Luxury SUV', 'Grand tourer');

            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
                || !$year || $year < 1900 || $year > ((int) date('Y') + 1)
                || $price === false || $price <= 0
                || $stock === false || $stock < 0
                || $make === '' || strlen($make) > 80
                || $model === '' || strlen($model) > 120
                || !in_array($type, $types, true)
                || $mileage === '' || strlen($mileage) > 40
                || $engine === '' || strlen($engine) > 80
                || $tag === '' || strlen($tag) > 40
                || !filter_var($photo, FILTER_VALIDATE_URL)
                || strpos($photo, 'https://') !== 0 || strlen($photo) > 500) {
                throw new DomainException('Enter valid product details. Photo URLs must use HTTPS and stock cannot be negative.');
            }

            $values = array($slug, $make . ' ' . $model, $year, $make, $model, $type, $mileage, $engine, $price, $tag, $photo, $stock);
            if ($productId) {
                $values[] = $productId;
                $statement = sqlsrv_query(
                    $connection,
                    'UPDATE Products SET ProductSlug = ?, ProductName = ?, ModelYear = ?, Make = ?, Model = ?, VehicleType = ?, Mileage = ?, Engine = ?, Price = ?, Tag = ?, PhotoUrl = ?, StockQuantity = ?, UpdatedAt = SYSUTCDATETIME() WHERE ProductId = ?',
                    $values
                );
            } else {
                $statement = sqlsrv_query(
                    $connection,
                    'INSERT INTO Products (ProductSlug, ProductName, ModelYear, Make, Model, VehicleType, Mileage, Engine, Price, Tag, PhotoUrl, StockQuantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    $values
                );
            }
            if ($statement === false) {
                error_log('Product save failed: ' . json_encode(sqlsrv_errors() ?: array()));
                throw new RuntimeException('Product could not be saved. Check that the product slug is unique.');
            }
        } else {
            throw new DomainException('Choose a valid product action.');
        }

        $_SESSION['admin_products_message'] = 'Product changes saved.';
        header('Location: admin_products.php');
        exit();
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Product management failed: ' . $exception->getMessage());
        $error = 'Product changes could not be saved. Please try again.';
    } finally {
        if ($connection) {
            sqlsrv_close($connection);
        }
    }
}

$message = $_SESSION['admin_products_message'] ?? null;
unset($_SESSION['admin_products_message']);
$connection = db_connect();
$statement = sqlsrv_query($connection, 'SELECT ProductId, ProductSlug, ModelYear, Make, Model, VehicleType, Mileage, Engine, Price, Tag, PhotoUrl, StockQuantity, IsActive FROM Products ORDER BY ProductId');
if ($statement === false) {
    error_log('Admin product listing failed: ' . json_encode(sqlsrv_errors() ?: array()));
    sqlsrv_close($connection);
    throw new RuntimeException('Products are temporarily unavailable.');
}
$products = array();
while ($row = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC)) {
    $products[] = $row;
}
sqlsrv_close($connection);
$editProductId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
$editProduct = null;
foreach ($products as $product) {
    if ($editProductId && (int) $product['ProductId'] === $editProductId) {
        $editProduct = $product;
        break;
    }
}
$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Product management | Price Prestige Motors</title>
<link rel="stylesheet" href="styles.css">
<style>
.admin-form{background:var(--surface);border:1px solid var(--line);display:grid;gap:14px;grid-template-columns:repeat(2,minmax(0,1fr));margin:28px 0;padding:24px}
.admin-form label{margin:0}.admin-form input,.admin-form select{display:block;margin-top:6px}.admin-form .wide{grid-column:1/-1}
.admin-table{min-width:1000px}.admin-table form{display:inline}.admin-table button{background:transparent;border:0;color:var(--teal);cursor:pointer;font:inherit;text-decoration:underline}
.inactive{color:#a12920}
@media(max-width:650px){.admin-form{grid-template-columns:1fr}.admin-form .wide{grid-column:auto}}
</style>
</head>
<body>
<nav class="site-nav"><a class="brand" href="index.php">PRICE PRESTIGE MOTORS</a><div class="nav-links"><a href="stats.php">Dashboard</a><a href="admin_orders.php">Orders</a><a href="users.php">Customers</a></div></nav>
<main class="page-shell">
<span class="eyebrow">Admin tools</span><h1>Product inventory</h1>
<p class="lede">Create and update catalogue listings, prices and live stock quantities.</p>
<?php if ($message): ?><p class="message" role="status"><?php echo e($message); ?></p><?php endif; ?>
<?php if ($error): ?><p class="message" role="alert"><?php echo e($error); ?></p><?php endif; ?>
<h2><?php echo $editProduct ? 'Edit product' : 'Add product'; ?></h2>
<form class="admin-form" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="product_id" value="<?php echo $editProduct ? (int) $editProduct['ProductId'] : ''; ?>">
    <label>Product slug<input name="slug" value="<?php echo e($editProduct['ProductSlug'] ?? ''); ?>" required maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*"></label>
    <label>Model year<input name="year" type="number" min="1900" max="<?php echo (int) date('Y') + 1; ?>" value="<?php echo e($editProduct['ModelYear'] ?? ''); ?>" required></label>
    <label>Make<input name="make" value="<?php echo e($editProduct['Make'] ?? ''); ?>" maxlength="80" required></label>
    <label>Model<input name="model" value="<?php echo e($editProduct['Model'] ?? ''); ?>" maxlength="120" required></label>
    <label>Vehicle type<select name="type" required><?php foreach (array('Sports car', 'Luxury SUV', 'Grand tourer') as $type): ?><option <?php echo isset($editProduct['VehicleType']) && $editProduct['VehicleType'] === $type ? 'selected' : ''; ?>><?php echo e($type); ?></option><?php endforeach; ?></select></label>
    <label>Mileage<input name="mileage" value="<?php echo e($editProduct['Mileage'] ?? ''); ?>" maxlength="40" required></label>
    <label>Engine<input name="engine" value="<?php echo e($editProduct['Engine'] ?? ''); ?>" maxlength="80" required></label>
    <label>Price (&pound;)<input name="price" type="number" min="0.01" step="0.01" value="<?php echo e($editProduct['Price'] ?? ''); ?>" required></label>
    <label>Tag<input name="tag" value="<?php echo e($editProduct['Tag'] ?? ''); ?>" maxlength="40" required></label>
    <label>Stock quantity<input name="stock" type="number" min="0" value="<?php echo e($editProduct['StockQuantity'] ?? ''); ?>" required></label>
    <label class="wide">Photo URL (HTTPS)<input name="photo" type="url" value="<?php echo e($editProduct['PhotoUrl'] ?? ''); ?>" maxlength="500" required></label>
    <button class="btn wide" type="submit"><?php echo $editProduct ? 'Save changes' : 'Add product'; ?></button>
</form>
<div class="table-wrap"><table class="admin-table">
<thead><tr><th>Vehicle</th><th>Price</th><th>Stock</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php foreach ($products as $product): ?>
<tr>
    <td><?php echo e($product['Make'] . ' ' . $product['Model']); ?><br><small><?php echo e($product['ProductSlug']); ?></small></td>
    <td>&pound;<?php echo number_format((float) $product['Price'], 2); ?></td>
    <td><?php echo (int) $product['StockQuantity']; ?></td>
    <td class="<?php echo $product['IsActive'] ? '' : 'inactive'; ?>"><?php echo $product['IsActive'] ? 'Active' : 'Hidden'; ?></td>
    <td>
        <a href="admin_products.php?edit=<?php echo (int) $product['ProductId']; ?>">Edit</a>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="product_id" value="<?php echo (int) $product['ProductId']; ?>">
            <button type="submit"><?php echo $product['IsActive'] ? 'Hide' : 'Publish'; ?></button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table></div>
</main>
</body>
</html>
