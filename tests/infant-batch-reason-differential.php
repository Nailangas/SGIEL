<?php
declare(strict_types=1);
// Compare public, pure input validation in separate PHP processes. Pass an archive root.
if (($argv[1] ?? '') === '--worker') {
    require $argv[2] . '/models/InfantBatch.php';
    $cases = unserialize(stream_get_contents(STDIN), ['allowed_classes'=>false]);
    $out = [];
    foreach ($cases as $input) {
        try { $out[] = ['return'=>InfantBatch::input($input)]; }
        catch (Throwable $e) { $out[] = ['exception'=>get_class($e), 'message'=>$e->getMessage()]; }
    }
    echo json_encode($out, JSON_THROW_ON_ERROR);
    exit;
}
if (!isset($argv[1])) {
    $root = sys_get_temp_dir() . '/sgiel-reason-' . bin2hex(random_bytes(8));
    if (!mkdir($root)) throw new RuntimeException('Cannot create archive directory');
    foreach ([[ 'git', '-C', dirname(__DIR__), 'archive', '--format=tar', '-o', $root . '/models.tar', 'HEAD', 'models' ], [ 'tar', '-xf', $root . '/models.tar', '-C', $root ]] as $command) {
        $p=proc_open($command, [['pipe','r'],['pipe','w'],['pipe','w']], $pipes);
        if (!is_resource($p)) throw new RuntimeException('Cannot start archive command');
        fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        $exit=proc_close($p);
        if ($exit!==0 || $out!=='' || $err!=='') throw new RuntimeException('Archive command failed: '.$exit.' '.$out.' '.$err);
    }
    echo 'ARCHIVE '.$root."\n";
    $argv[1] = $root;
    register_shutdown_function(static function () use ($root): void {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $entry) { if ($entry->isDir()) rmdir($entry->getPathname()); else unlink($entry->getPathname()); }
        rmdir($root);
    });
}
$reasons = [null, '', ' ', 'ok', ' á ', str_repeat('x',255), str_repeat('x',256), str_repeat('á',255), str_repeat('á',256), "\xff", "a\0b", "a\nb", "a\x7fb", 1, true, ['x']];
$flags = [null, '1', '0', 1, true, ['1']];
$cases = [];
foreach (['baja','reactivar','trasladar'] as $action) foreach ($flags as $flag) foreach ($reasons as $reason) {
    $input = ['accion'=>$action,'miembros'=>['1:2'],'confirmar'=>'1','id_espacio'=>'3','turno'=>'Manana','ciclo'=>'2026','individual'=>$flag,'motivo'=>$reason];
    $cases[] = $input;
}
$run = static function (string $root) use ($cases): array {
    $p = proc_open([PHP_BINARY,__FILE__,'--worker',$root], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('Could not start worker');
    fwrite($pipes[0],serialize($cases)); fclose($pipes[0]);
    $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($p);
    if ($exit!==0 || $err!=='') throw new RuntimeException('Worker exit '.$exit.' stderr '.$err);
    return json_decode($out,true,512,JSON_THROW_ON_ERROR);
};
$original=$run($argv[1]); $current=$run(dirname(__DIR__));
if (count($original)!==count($cases) || count($current)!==count($cases)) throw new RuntimeException('Incomplete worker results');
$exceptions=0; $differences=0;
foreach ($cases as $i=>$case) {
    if (isset($original[$i]['exception'])) $exceptions++;
    if ($original[$i]!==$current[$i]) { $differences++; echo 'DIFF case '.$i.' '.json_encode([$original[$i],$current[$i]],JSON_UNESCAPED_UNICODE)."\n"; }
}
echo 'CASES '.count($cases).' EXCEPTIONS '.$exceptions.' RETURNS '.(count($cases)-$exceptions).' DIFFERENCES '.$differences."\n";
exit($differences ? 1 : 0);
