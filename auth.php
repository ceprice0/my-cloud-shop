<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Azure App Service terminates TLS at its front end, so PHP only sees the original scheme via X-Forwarded-Proto.
function request_is_https(array $server): bool
{
    if (!empty($server['HTTPS']) && strtolower((string) $server['HTTPS']) !== 'off') {
        return true;
    }
    return strtolower((string) ($server['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function start_user_session(bool $remember = false): void
{
    $isHttps = request_is_https($_SERVER);
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        // Allow-list of the only external hosts the pages use; inline scripts/styles remain until moved to files.
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data: https:; connect-src 'self'; form-action 'self'; "
            . "object-src 'none'; base-uri 'self'; frame-ancestors 'none'");
        header('Cross-Origin-Opener-Policy: same-origin');
        header_remove('X-Powered-By');
        if ($isHttps) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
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
        return;
    }

    $lifetime = $remember ? 60 * 60 * 24 * 30 : 0;
    session_set_cookie_params(array(
        'lifetime' => $lifetime,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ));
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function signed_in_user(): ?array
{
    start_user_session();

    if (!isset($_SESSION['user'])) {
        return null;
    }

    return $_SESSION['user'];
}

function require_signed_in(): array
{
    $user = signed_in_user();

    if ($user === null) {
        header('Location: signin.php');
        exit();
    }

    return $user;
}

function csrf_token(): string
{
    start_user_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token): void
{
    start_user_session();

    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        exit('The form expired. Please go back, refresh the page, and try again.');
    }
}

function require_admin(): array
{
    $user = require_signed_in();
    $connection = db_connect();
    $statement = sqlsrv_query($connection, 'SELECT role FROM shopusers WHERE id = ?', array($user['id']));

    if ($statement === false) {
        error_log('Admin role lookup failed: ' . json_encode(sqlsrv_errors() ?: array()));
        sqlsrv_close($connection);
        throw new RuntimeException('Unable to verify administrator access.');
    }

    $row = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);
    sqlsrv_close($connection);

    if (!$row || strtolower((string) $row['role']) !== 'admin') {
        http_response_code(403);
        exit('Administrator access is required.');
    }

    return $user;
}

function finish_user_login(array $account, bool $remember = false): bool
{
    start_user_session($remember);
    session_regenerate_id(true);
    unset($_SESSION['mfa_failed_attempts']);
    $user = array(
        'id' => (int) $account['id'],
        'name' => (string) $account['name'],
        'email' => (string) $account['email']
    );

    if (!empty($account['mfa_enabled'])) {
        unset($_SESSION['user']);
        $_SESSION['pending_mfa_user'] = $user;
        $_SESSION['pending_mfa_remember'] = $remember;
        return false;
    }

    $_SESSION['user'] = $user;
    unset($_SESSION['pending_mfa_user'], $_SESSION['pending_mfa_remember']);
    return true;
}

function generate_totp_secret(): string
{
    $bytes = random_bytes(20);
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $buffer = 0;
    $bits = 0;
    $encoded = '';

    for ($i = 0; $i < strlen($bytes); $i++) {
        $buffer = ($buffer << 8) | ord($bytes[$i]);
        $bits += 8;
        while ($bits >= 5) {
            $bits -= 5;
            $encoded .= $alphabet[($buffer >> $bits) & 31];
        }
        $buffer &= (1 << $bits) - 1;
    }

    if ($bits > 0) {
        $encoded .= $alphabet[($buffer << (5 - $bits)) & 31];
    }

    return $encoded;
}

function totp_code_is_valid(string $secret, string $code, ?int $timestamp = null): bool
{
    if (!preg_match('/^[0-9]{6}$/', $code)) {
        return false;
    }

    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $buffer = 0;
    $bits = 0;
    $key = '';
    foreach (str_split(strtoupper(rtrim($secret, '='))) as $character) {
        $value = strpos($alphabet, $character);
        if ($value === false) {
            return false;
        }
        $buffer = ($buffer << 5) | $value;
        $bits += 5;
        if ($bits >= 8) {
            $bits -= 8;
            $key .= chr(($buffer >> $bits) & 255);
            $buffer &= (1 << $bits) - 1;
        }
    }

    if (strlen($key) !== 20) {
        return false;
    }

    $timestamp = $timestamp ?? time();
    $counter = intdiv($timestamp, 30);
    for ($offset = -1; $offset <= 1; $offset++) {
        $current = $counter + $offset;
        $message = pack('N2', intdiv($current, 4294967296), $current % 4294967296);
        $hash = hash_hmac('sha1', $message, $key, true);
        $position = ord($hash[19]) & 15;
        $binary = ((ord($hash[$position]) & 127) << 24)
            | ((ord($hash[$position + 1]) & 255) << 16)
            | ((ord($hash[$position + 2]) & 255) << 8)
            | (ord($hash[$position + 3]) & 255);
        if (hash_equals(sprintf('%06d', $binary % 1000000), $code)) {
            return true;
        }
    }

    return false;
}
