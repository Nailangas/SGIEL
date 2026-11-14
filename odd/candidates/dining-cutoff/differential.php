<?php
declare(strict_types=1);
$probe = <<<'PROBE'
require $argv[1];
foreach (['12', '24'] as $hours) {
    $input = ['vacante_horas'=>'120', 'disponibilidad_horas'=>$hours, 'manana_inicio'=>'08:00', 'manana_fin'=>'12:00', 'tarde_inicio'=>'13:00', 'tarde_fin'=>'17:00', 'faltas_limite'=>'3', 'tarifa_hora'=>'12.5'];
    echo json_encode(ParametroSistema::validate($input), JSON_THROW_ON_ERROR), "\n";
}
PROBE;
$paths = [__DIR__ . '/base/models/ParametroSistema.php', __DIR__ . '/models/ParametroSistema.php'];
$results = [];
foreach ($paths as $path) {
    $process = proc_open([PHP_BINARY, '-r', $probe, $path], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $results[] = [$out, $err, proc_close($process)];
}
if ($results[0] !== $results[1] || $results[0][2] !== 0) { fwrite(STDERR, "Differential mismatch\n" . json_encode($results)); exit(1); }
echo "PASS HEAD vs candidate: common validation 12/24, stdout stderr exit\n";
