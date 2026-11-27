<?php

require_once __DIR__ . '/auth.php';

$user = require_signed_in();
start_user_session();
$connection = db_connect();
$statement = sqlsrv_query($connection, 'SELECT mfa_enabled, mfa_secret FROM shopusers WHERE id = ?', array($user['id']));
if ($statement === false) {
    error_log('MFA settings query failed: ' . json_encode(sqlsrv_errors() ?: array()));
    sqlsrv_close($connection);
    throw new RuntimeException('MFA settings are temporarily unavailable.');
}
$account = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);
sqlsrv_close($connection);
if (!$account) {
    http_response_code(404);
    exit('Account not found.');
}

$error = null;
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? null);
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'begin' && empty($account['mfa_enabled'])) {
        $_SESSION['mfa_setup_secret'] = generate_totp_secret();
        $_SESSION['mfa_setup_created'] = time();
    } elseif ($action === 'enable' && empty($account['mfa_enabled'])) {
        $secret = (string) ($_SESSION['mfa_setup_secret'] ?? '');
        $created = (int) ($_SESSION['mfa_setup_created'] ?? 0);
        if (!$secret || $created < time() - 600 || !totp_code_is_valid($secret, (string) ($_POST['code'] ?? ''))) {
            $error = 'The code is invalid or setup expired. Start setup again and retry.';
        } else {
            $connection = db_connect();
            $statement = sqlsrv_query($connection, 'UPDATE shopusers SET mfa_secret = ?, mfa_enabled = 1 WHERE id = ?', array($secret, $user['id']));
            if ($statement === false || sqlsrv_rows_affected($statement) !== 1) {
                error_log('MFA enable failed: ' . json_encode(sqlsrv_errors() ?: array()));
                sqlsrv_close($connection);
                throw new RuntimeException('MFA could not be enabled.');
            }
            sqlsrv_close($connection);
            unset($_SESSION['mfa_setup_secret'], $_SESSION['mfa_setup_created']);
            $account['mfa_enabled'] = true;
            $message = 'Multi-factor authentication is enabled.';
        }
    } elseif ($action === 'disable' && !empty($account['mfa_enabled'])) {
        $connection = db_connect();
        $statement = sqlsrv_query($connection, 'SELECT password, mfa_secret FROM shopusers WHERE id = ?', array($user['id']));
        if ($statement === false) {
            error_log('MFA disable verification query failed: ' . json_encode(sqlsrv_errors() ?: array()));
            sqlsrv_close($connection);
            throw new RuntimeException('MFA could not be disabled.');
        }
        $verification = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);
        sqlsrv_close($connection);
        $passwordValid = $verification && password_verify((string) ($_POST['password'] ?? ''), (string) $verification['password']);
        $codeValid = $verification && totp_code_is_valid((string) $verification['mfa_secret'], (string) ($_POST['code'] ?? ''));
        if (!$passwordValid || !$codeValid) {
            $error = 'Enter your current password and a valid authenticator code.';
        } else {
            $connection = db_connect();
            $statement = sqlsrv_query($connection, 'UPDATE shopusers SET mfa_secret = NULL, mfa_enabled = 0 WHERE id = ?', array($user['id']));
            if ($statement === false) {
                error_log('MFA disable update failed: ' . json_encode(sqlsrv_errors() ?: array()));
                sqlsrv_close($connection);
                throw new RuntimeException('MFA could not be disabled.');
            }
            sqlsrv_close($connection);
            $account['mfa_enabled'] = false;
            $message = 'Multi-factor authentication is disabled.';
        }
    } else {
        $error = 'Invalid MFA action.';
    }
}

$csrfToken = csrf_token();
$setupSecret = (string) ($_SESSION['mfa_setup_secret'] ?? '');
$setupCreated = (int) ($_SESSION['mfa_setup_created'] ?? 0);
if ($setupCreated < time() - 600) {
    unset($_SESSION['mfa_setup_secret'], $_SESSION['mfa_setup_created']);
    $setupSecret = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Multi-factor authentication | Price Prestige Motors</title>
<link rel="stylesheet" href="styles.css">
<style>
.auth-card{background:var(--surface);margin:45px auto;max-width:620px;padding:32px}.auth-card form{margin:18px 0}.auth-card input{margin:8px 0}.secret{background:var(--paper);font-family:monospace;font-size:1.2rem;overflow-wrap:anywhere;padding:14px}.notice{background:#fff7e6;margin:18px 0;padding:14px}.error{background:#fbe9e7;color:#9b2c25;padding:12px}
</style>
</head>
<body>
<main class="page-shell narrow-shell"><section class="auth-card">
<span class="eyebrow">Account security</span><h1>Authenticator app</h1>
<?php if ($message): ?><p class="message" role="status"><?php echo e($message); ?></p><?php endif; ?>
<?php if ($error): ?><p class="error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
<?php if (!empty($account['mfa_enabled'])): ?>
    <p>Multi-factor authentication is currently enabled.</p>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="action" value="disable">
        <label for="password">Current password</label><input id="password" name="password" type="password" autocomplete="current-password" required>
        <label for="code">Current authenticator code</label><input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
        <button class="btn" type="submit">Disable MFA</button>
    </form>
<?php elseif (!$setupSecret): ?>
    <p>Use an authenticator app that supports time-based one-time passwords (TOTP). Setup secrets expire after ten minutes.</p>
    <form method="post"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="action" value="begin"><button class="btn" type="submit">Begin setup</button></form>
<?php else: ?>
    <div class="notice">Add this secret manually to your authenticator app as a time-based code for <?php echo e($user['email']); ?>. Keep it private.</div>
    <p class="secret"><?php echo e($setupSecret); ?></p>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="action" value="enable">
        <label for="code">Enter the current six-digit code</label><input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
        <button class="btn" type="submit">Verify and enable MFA</button>
    </form>
<?php endif; ?>
<p><a href="account.php">&larr; Back to account</a></p>
</section></main>
</body>
</html>
