<?php

require_once __DIR__ . '/auth.php';

start_user_session();
$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
$verifier = (string) ($_SESSION['google_oauth_verifier'] ?? '');
$created = (int) ($_SESSION['google_oauth_created'] ?? 0);
$state = (string) ($_GET['state'] ?? '');
$code = (string) ($_GET['code'] ?? '');
unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_verifier'], $_SESSION['google_oauth_created']);

if (!$expectedState || !$verifier || $created < time() - 600 || !$state || !hash_equals($expectedState, $state) || !$code) {
    header('Location: signin.php?error=' . urlencode('Google sign-in could not be verified. Please try again.'));
    exit();
}

$clientId = environment_value('GOOGLE_CLIENT_ID');
$clientSecret = environment_value('GOOGLE_CLIENT_SECRET');
$redirectUri = environment_value('GOOGLE_REDIRECT_URI');
if (!$clientId || !$clientSecret || !$redirectUri || !function_exists('curl_init')) {
    error_log('Google OAuth is missing configuration or the cURL extension.');
    header('Location: signin.php?error=' . urlencode('Google sign-in is temporarily unavailable.'));
    exit();
}

try {
    $tokenRequest = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($tokenRequest, array(
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(array(
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
            'code_verifier' => $verifier
        )),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ));
    $tokenBody = curl_exec($tokenRequest);
    $tokenStatus = (int) curl_getinfo($tokenRequest, CURLINFO_HTTP_CODE);
    $tokenError = curl_error($tokenRequest);
    curl_close($tokenRequest);
    if ($tokenBody === false || $tokenStatus !== 200) {
        error_log('Google OAuth token request failed: HTTP ' . $tokenStatus . ' ' . $tokenError);
        throw new RuntimeException('Google sign-in failed.');
    }

    $token = json_decode($tokenBody, true);
    $accessToken = is_array($token) ? (string) ($token['access_token'] ?? '') : '';
    if ($accessToken === '') {
        throw new RuntimeException('Google OAuth response did not contain an access token.');
    }

    $profileRequest = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
    curl_setopt_array($profileRequest, array(
        CURLOPT_HTTPHEADER => array('Authorization: Bearer ' . $accessToken),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ));
    $profileBody = curl_exec($profileRequest);
    $profileStatus = (int) curl_getinfo($profileRequest, CURLINFO_HTTP_CODE);
    $profileError = curl_error($profileRequest);
    curl_close($profileRequest);
    if ($profileBody === false || $profileStatus !== 200) {
        error_log('Google OAuth profile request failed: HTTP ' . $profileStatus . ' ' . $profileError);
        throw new RuntimeException('Google profile could not be loaded.');
    }

    $profile = json_decode($profileBody, true);
    $subject = is_array($profile) ? trim((string) ($profile['sub'] ?? '')) : '';
    $email = is_array($profile) ? strtolower(trim((string) ($profile['email'] ?? ''))) : '';
    $emailVerified = is_array($profile) && !empty($profile['email_verified']);
    $name = is_array($profile) ? trim((string) ($profile['name'] ?? '')) : '';
    if ($subject === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
        throw new RuntimeException('Google did not provide a verified email address.');
    }

    $connection = db_connect();
    $statement = sqlsrv_query($connection, 'SELECT id, name, email, password, mfa_enabled, oauth_google_sub FROM shopusers WHERE oauth_google_sub = ?', array($subject));
    if ($statement === false) {
        error_log('Google account lookup failed: ' . json_encode(sqlsrv_errors() ?: array()));
        throw new RuntimeException('Google account lookup failed.');
    }
    $account = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);

    if (!$account) {
        $statement = sqlsrv_query($connection, 'SELECT id, name, email, password, mfa_enabled, oauth_google_sub FROM shopusers WHERE email = ?', array($email));
        if ($statement === false) {
            error_log('Google email lookup failed: ' . json_encode(sqlsrv_errors() ?: array()));
            throw new RuntimeException('Google account lookup failed.');
        }
        $account = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);

        if ($account && !empty($account['oauth_google_sub']) && !hash_equals((string) $account['oauth_google_sub'], $subject)) {
            throw new RuntimeException('This email is already linked to a different Google account.');
        }

        if ($account) {
            $statement = sqlsrv_query($connection, 'UPDATE shopusers SET oauth_google_sub = ? WHERE id = ? AND oauth_google_sub IS NULL', array($subject, $account['id']));
            if ($statement === false) {
                error_log('Google account linking failed: ' . json_encode(sqlsrv_errors() ?: array()));
                throw new RuntimeException('Google account linking failed.');
            }
        } else {
            if ($name === '') {
                $name = strstr($email, '@', true);
            }
            $passwordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $statement = sqlsrv_query(
                $connection,
                'INSERT INTO shopusers (name, email, password, oauth_google_sub) VALUES (?, ?, ?, ?)',
                array(substr($name, 0, 100), $email, $passwordHash, $subject)
            );
            if ($statement === false) {
                error_log('Google account creation failed: ' . json_encode(sqlsrv_errors() ?: array()));
                throw new RuntimeException('Google account creation failed.');
            }
            $statement = sqlsrv_query($connection, 'SELECT id, name, email, password, mfa_enabled FROM shopusers WHERE oauth_google_sub = ?', array($subject));
            if ($statement === false) {
                error_log('New Google account lookup failed: ' . json_encode(sqlsrv_errors() ?: array()));
                throw new RuntimeException('Google account lookup failed.');
            }
            $account = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC);
        }
    }
    sqlsrv_close($connection);
    $connection = null;

    if (!$account) {
        throw new RuntimeException('Google account could not be loaded.');
    }
    $authenticated = finish_user_login($account);
    header('Location: ' . ($authenticated ? 'index.php' : 'mfa_verify.php'));
    exit();
} catch (Throwable $exception) {
    if (isset($connection) && $connection) {
        sqlsrv_close($connection);
    }
    error_log('Google OAuth callback failed: ' . $exception->getMessage());
    header('Location: signin.php?error=' . urlencode('Google sign-in is temporarily unavailable. Please try again.'));
    exit();
}
