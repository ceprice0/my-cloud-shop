<?php

require_once __DIR__ . '/auth.php';

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: register.php");
    exit();
}

verify_csrf_token($_POST['csrf_token'] ?? null);
$name = trim($_POST["name"] ?? '');
$email = trim($_POST["email"] ?? '');
$password = $_POST["password"] ?? '';

if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || strlen($password) < 8) {
    http_response_code(400);
    exit('Enter a name, valid email address, and password with at least 8 characters.');
}

try {
    $conn = db_connect();
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = sqlsrv_query(
        $conn,
        'INSERT INTO shopusers (name, email, password) VALUES (?, ?, ?)',
        array($name, strtolower($email), $hashedPassword)
    );
    if ($stmt === false) {
        error_log('Registration insert failed: ' . json_encode(sqlsrv_errors() ?: array()));
        throw new RuntimeException('Unable to create the account.');
    }
    sqlsrv_close($conn);
    header("Location: success.php");
    exit();
} catch (Throwable $exception) {
    error_log('Registration failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Account registration is temporarily unavailable. Please try again later.');
}