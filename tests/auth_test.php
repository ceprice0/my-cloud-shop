<?php

require_once __DIR__ . '/../auth.php';

$secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
if (!totp_code_is_valid($secret, '287082', 59)) {
    throw new RuntimeException('The RFC TOTP vector was rejected.');
}
if (totp_code_is_valid($secret, '000000', 59)) {
    throw new RuntimeException('An invalid TOTP code was accepted.');
}
if (totp_code_is_valid($secret, '12345', 59)) {
    throw new RuntimeException('A malformed TOTP code was accepted.');
}
if (!preg_match('/^[A-Z2-7]{32}$/', generate_totp_secret())) {
    throw new RuntimeException('The generated TOTP secret has an invalid format.');
}

if (!request_is_https(array('HTTP_X_FORWARDED_PROTO' => 'https'))) {
    throw new RuntimeException('A request forwarded over HTTPS by the App Service front end was treated as insecure.');
}
if (!request_is_https(array('HTTPS' => 'on'))) {
    throw new RuntimeException('A direct HTTPS request was treated as insecure.');
}
if (request_is_https(array('HTTPS' => 'off', 'HTTP_X_FORWARDED_PROTO' => 'http'))) {
    throw new RuntimeException('A plain HTTP request was treated as secure.');
}
if (request_is_https(array())) {
    throw new RuntimeException('A request with no scheme information was treated as secure.');
}

echo "Authentication tests passed.\n";
