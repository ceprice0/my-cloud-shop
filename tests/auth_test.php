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

echo "Authentication tests passed.\n";
