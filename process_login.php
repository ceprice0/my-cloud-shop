<?php

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: signin.php');
    exit();
}

verify_csrf_token($_POST['csrf_token'] ?? null);
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    header('Location: signin.php?error=' . urlencode('Enter a valid email address and password.'));
    exit();
}

try {
    $conn = db_connect();
    $stmt = sqlsrv_query($conn, 'SELECT id, name, email, password, mfa_enabled FROM shopusers WHERE email = ?', array($email));

    if ($stmt === false) {
        error_log('Login query failed: ' . json_encode(sqlsrv_errors() ?: array()));
        throw new RuntimeException('Login query failed.');
    }

    $account = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_close($conn);

    if (!$account || !password_verify($password, (string) $account['password'])) {
        header('Location: signin.php?error=' . urlencode('Email or password is incorrect.'));
        exit();
    }

    $authenticated = finish_user_login($account, $remember);
    header('Location: ' . ($authenticated ? 'index.php' : 'mfa_verify.php'));
    exit();
} catch (Throwable $exception) {
    error_log('Login failed: ' . $exception->getMessage());
    header('Location: signin.php?error=' . urlencode('Sign in is temporarily unavailable. Please try again.'));
    exit();
}
