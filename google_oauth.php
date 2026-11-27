<?php

require_once __DIR__ . '/auth.php';

$clientId = environment_value('GOOGLE_CLIENT_ID');
$clientSecret = environment_value('GOOGLE_CLIENT_SECRET');
$redirectUri = environment_value('GOOGLE_REDIRECT_URI');
if (!$clientId || !$clientSecret || !$redirectUri) {
    http_response_code(503);
    exit('Google sign-in is not configured.');
}

start_user_session();
$state = bin2hex(random_bytes(32));
$verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
$_SESSION['google_oauth_state'] = $state;
$_SESSION['google_oauth_verifier'] = $verifier;
$_SESSION['google_oauth_created'] = time();
$challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
$authorizationUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(array(
    'client_id' => $clientId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'email profile',
    'state' => $state,
    'code_challenge' => $challenge,
    'code_challenge_method' => 'S256',
    'prompt' => 'select_account'
));
header('Location: ' . $authorizationUrl);
exit();
