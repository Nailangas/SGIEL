<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/models/WhatsAppContact.php';

$cases = [
    ['+54 9 11 2345-6789', 'https://wa.me/5491123456789'],
    ['011 15 2345-6789', 'https://wa.me/5491123456789'],
    ['+44 20 7946 0018', 'https://wa.me/442079460018'],
    ['123', null],
    ['', null],
    ['<script>alert(1)</script>', null],
    ['javascript:alert(1)', null],
    ['+54 9 11 2345-6789 ext. 123', null],
];
foreach ($cases as [$input, $expected]) {
    if (WhatsAppContact::url($input) !== $expected) {
        fwrite(STDERR, "FAIL: phone normalization case\n");
        exit(1);
    }
}
if (WhatsAppContact::normalize('0981 123456', 'PY') !== '+595981123456') {
    fwrite(STDERR, "FAIL: selected country normalization\n");
    exit(1);
}
echo 'PASS: ' . count($cases) . " phone cases; no network or database access.\n";
