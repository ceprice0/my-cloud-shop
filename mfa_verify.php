<?php

require_once __DIR__ . '/auth.php';

start_user_session();
$pendingUser = $_SESSION['pending_mfa_user'] ?? null;
if (!$pendingUser) {
    header('Location: signin.php');
    exit();
}

$error = null;
$failedAttempts = array_values(array_filter(
    $_SESSION['mfa_failed_attempts'] ?? array(),
    function ($attemptTime) { return (int) $attemptTime > time() - 300; }
));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? null);
    if (count($failedAttempts) >= 5) {
        http_response_code(429);
        $error = 'Too many incorrect codes. Restart sign in in five minutes.';
    } else {
        $connection = db_connect();
        $statement = sqlsrv_query($connection, 'SELECT mfa_enabled, mfa_secret FROM shopusers WHERE id = ?', array($pendingUser['id']));
        if ($statement === false) {
            error_log('MFA login verification query failed: ' . json_encode(sqlsrv_errors() ?: array()));
            sqlsrv_close($connection);
            throw new RuntimeException('Sign in is temporarily unavailable.');
        }
        $account = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);
        sqlsrv_close($connection);

        if (!$account || empty($account['mfa_enabled']) || !totp_code_is_valid((string) $account['mfa_secret'], (string) ($_POST['code'] ?? ''))) {
            $failedAttempts[] = time();
            $_SESSION['mfa_failed_attempts'] = $failedAttempts;
            $error = 'The authenticator code is incorrect. Try again.';
        } else {
            $remember = !empty($_SESSION['pending_mfa_remember']);
            session_regenerate_id(true);
            $_SESSION['user'] = $pendingUser;
            unset($_SESSION['pending_mfa_user'], $_SESSION['pending_mfa_remember'], $_SESSION['mfa_failed_attempts']);
            if ($remember && isset($_COOKIE[session_name()])) {
                $params = session_get_cookie_params();
                setcookie(session_name(), session_id(), array(
                    'expires' => time() + 60 * 60 * 24 * 30,
                    'path' => $params['path'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax'
                ));
            }
            header('Location: index.php');
            exit();
        }
    }
}

$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify sign in | Price Prestige Motors</title><link rel="stylesheet" href="styles.css">
<style>.verify-card{background:var(--surface);margin:70px auto;max-width:480px;padding:36px}.verify-card input{margin:16px 0}.error{background:#fbe9e7;color:#9b2c25;padding:12px}</style>
</head>
<body><main class="page-shell narrow-shell"><section class="verify-card">
<span class="eyebrow">Second step</span><h1>Verify your sign in</h1>
<p>Enter the six-digit code from your authenticator app.</p>
<?php if ($error): ?><p class="error" role="alert"><?php echo e($error); ?></p><?php endif; ?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
    <label for="code">Authenticator code</label>
    <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
    <button class="btn" type="submit">Verify</button>
</form>
</section></main></body>
</html>
