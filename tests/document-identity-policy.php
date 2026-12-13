<?php
require_once __DIR__ . '/../models/DocumentIdentityPolicy.php';

function check($condition) { if (!$condition) { throw new RuntimeException('Assertion failed'); } }
function rejects($fn, $message) {
    try { $fn(); } catch (InvalidArgumentException $e) { check($e->getMessage() === $message); return; }
    throw new RuntimeException('Expected rejection: ' . $message);
}
$rules = [
    ['issuer'=>'AR', 'type'=>'DNI', 'minlength'=>8, 'maxlength'=>8, 'charset'=>'digits', 'case'=>'preserve'],
    ['issuer'=>'FOREIGN', 'type'=>'ID', 'minlength'=>2, 'maxlength'=>5, 'charset'=>'ascii_alphanumeric', 'case'=>'upper'],
    ['issuer'=>'FOREIGN', 'type'=>'NUM', 'minlength'=>7, 'maxlength'=>9, 'charset'=>'digits', 'case'=>'preserve'],
    ['issuer'=>'A|B', 'type'=>'C', 'minlength'=>1, 'maxlength'=>5, 'charset'=>'ascii_alphanumeric', 'case'=>'preserve'],
    ['issuer'=>'A', 'type'=>'B|C', 'minlength'=>1, 'maxlength'=>5, 'charset'=>'ascii_alphanumeric', 'case'=>'preserve'],
];
$p = new DocumentIdentityPolicy($rules);
$a = $p->identity('AR', 'DNI', '00123456');
check($a['issuer'] === 'AR' && $a['type'] === 'DNI' && $a['number'] === '00123456');
check($a === $p->identity('AR', 'DNI', '00123456'));
check($p->identity('FOREIGN', 'ID', 'a1')['number'] === 'A1');
check($p->identity('FOREIGN', 'ID', 'a1')['key'] === $p->identity('FOREIGN', 'ID', 'A1')['key']);
check($p->identity('FOREIGN', 'ID', 'abc12')['number'] === 'ABC12');
check($p->identity('A|B', 'C', 'a')['number'] === 'a');
check($p->identity('A|B', 'C', 'a')['key'] !== $p->identity('A', 'B|C', 'a')['key']);
check($p->identity('FOREIGN', 'NUM', '1234567')['number'] === '1234567');
check($p->identity('FOREIGN', 'NUM', '123456789')['number'] === '123456789');
check($p->identity('FOREIGN', 'NUM', '12345678')['key'] !== $p->identity('AR', 'DNI', '12345678')['key']);
foreach (['123456', '1234567890', '123 4567', '123.4567', '１２３４５６７'] as $number) {
    rejects(fn() => $p->identity('FOREIGN', 'NUM', $number), 'Invalid document number.');
}
foreach (['a', 'abcdef', 'é1', 'a-1', ' a'] as $number) {
    rejects(fn() => $p->identity('FOREIGN', 'ID', $number), 'Invalid document number.');
}
rejects(fn() => $p->identity('UNKNOWN', 'ID', '12'), 'Unknown document rule.');
rejects(fn() => $p->identity('AR', 'UNKNOWN', '12345678'), 'Unknown document rule.');
rejects(fn() => $p->identity('AR', 'DNI', 12345678), 'Invalid document number.');
foreach ([[], [['issuer'=>'AR']], array_merge($rules, [$rules[0]])] as $invalid) {
    rejects(fn() => new DocumentIdentityPolicy($invalid), 'Invalid document rules.');
}
foreach (['minlength'=>0, 'maxlength'=>256, 'charset'=>'unicode', 'case'=>'lower', 'issuer'=>'', 'type'=>42] as $field=>$value) {
    $invalid = $rules[0]; $invalid[$field] = $value;
    rejects(fn() => new DocumentIdentityPolicy([$invalid]), 'Invalid document rules.');
}
$invalid = $rules[0]; $invalid['minlength'] = 9;
rejects(fn() => new DocumentIdentityPolicy([$invalid]), 'Invalid document rules.');
$invalid = $rules[0]; $invalid['extra'] = true;
rejects(fn() => new DocumentIdentityPolicy([$invalid]), 'Invalid document rules.');
echo "OK document identity policy\n";
