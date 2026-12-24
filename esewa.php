<?php

const ESEWA_PRODUCT_CODE = 'EPAYTEST';
const ESEWA_FORM_URL = 'https://rc-epay.esewa.com.np/api/epay/main/v2/form';
const ESEWA_STATUS_URL = 'https://rc.esewa.com.np/api/epay/transaction/status/';

function esewa_signature(string $message): string
{
    // Public UAT key from the eSewa test credentials page.
    $testKey = '8gBm/:&EnhH.1/q';
    return base64_encode(hash_hmac('sha256', $message, $testKey, true));
}
