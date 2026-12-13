<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/models/WhatsAppContact.php';

$baseline = 'f6713656fc915a897b58397c34f3c62f086d7b57';
$pipes = [];
$process = proc_open(['git', 'show', $baseline . ':models/WhatsAppContact.php'], [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']], $pipes, dirname(__DIR__));
if (!is_resource($process)) throw new RuntimeException('cannot start git show');
fclose($pipes[0]); $source = stream_get_contents($pipes[1]); fclose($pipes[1]);
$err = stream_get_contents($pipes[2]); fclose($pipes[2]); $exit = proc_close($process);
if ($exit !== 0 || $err !== '') throw new RuntimeException("git show failed: $exit $err");
$source = str_replace('final class WhatsAppContact', 'final class BaselineWhatsAppContact', $source, $count);
if ($count !== 1) throw new RuntimeException('baseline class not found');
// tmpfile is an owned system-temporary file, automatically removed on close.
$temp = tmpfile();
if ($temp === false || fwrite($temp, $source) !== strlen($source)) throw new RuntimeException('cannot write baseline');
require stream_get_meta_data($temp)['uri'];
$cases = ['+54 9 11 2345-6789', '011 15 2345-6789', '+44 20 7946 0018', '123', '', '<script>alert(1)</script>', 'javascript:alert(1)', '+54 9 11 2345-6789 ext. 123', '+595 981 123456', '0981 123456', '+54 9 376 412-3456', '+44 20 7946 0018 ext 4', '000', '+54 9 11 2345-6789 x123'];
foreach ($cases as $input) {
    $old = BaselineWhatsAppContact::url($input);
    $new = WhatsAppContact::url($input);
    if ($old !== $new) { fwrite(STDERR, "FAIL differential " . json_encode([$input, $old, $new]) . "\n"); exit(1); }
}
fclose($temp);
echo 'PASS: ' . count($cases) . " one-argument URL differential cases against fixed baseline $baseline; no database.\n";
