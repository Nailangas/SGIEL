<?php
declare(strict_types=1);
// One-run diagnostic only; never connects to an existing service.
const BIN = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin';
const BASE = '22a1043d7281983843132ffa452fbb9f5a25d3c1:database/schema.sql';
const BLOB = '3e596158f33ccd5e3615d0313f88589cc24b47d2';
const MANIFEST = [
    '001_system_settings.sql' => 'a20dda4457c4565dd8aa9b5a72479f595fb8e41d17d9c8cb0e463778f59a2724',
    '002_personnel_pin_hash.sql' => 'cb26f05bff0c8f3b7b65aad25518bf88521eda97935b866751308cff40f554d2',
    '003_aviso_inasistencia.sql' => '08bae690bc9afe2a511d3cdfd306c1bc62c248a5178379350e34dc477331db11',
    '004_observacion_pedagogica.sql' => 'de34f4fb5c1341b210c283e7e981f282f4a752162301f92c3a1cf81847d31d62',
    '005_dispositivo_fichaje.sql' => 'a6426b4299e7dbcbe03cb6288a791a497e60fc58a4ec1383241ef8324da8947f',
    '006_usuario_password_change.sql' => '8a7be4a17ba3c3ce1c18d790f0a2b3978546ef15b78f7c56301bced6840ce61e',
    '007_vacante_72hs.sql' => 'd4119791b7335e0c99d6536ddbc708cbfe5679191611f752e1f42a16253f5da5',
    '008_alerta_seguro_dias.sql' => '1087a979515e418baffe9c12d281a1d8af43267fa7cf691696a95430d8349502',
    '009_comedor_corte_turno.sql' => '571058a9fa50d899da9e2eb9747eb02f23aebf9826b5a644abfa11574a193701',
    '010_kiosco_token_dias.sql' => 'ae759c4f176a9b7f3278b866c9d2a8fbd0b7abd89c91be5d6e62712f32f93ca0',
    '011_ia_parametros.sql' => '34c7fb81d1c8c173f21cce6a1bb84cd4570abf988e6a6d6ca00ad63253fc13b6',
    '012_paginacion_filas.sql' => '1a4125f75ddd65c03520668bb3b57f468800311c7dd5d307c3c103c2dd8c2765',
    '013_cardiograma_profesional.sql' => 'd069b9f8153b8a30fffcbc1f82754a276d35982f1ab70e00d38b31e8f988d4bd',
    '014_alergia_contract.sql' => '0da2614defa9d07afd89160006edca5be9fa575690bc6981b27d100bb72ec110',
    '015_vacuna_contract.sql' => 'a0c793704b120a4c8090ffe8fe9418f2ad594135001bfdd54d05474ffb0fddf3',
    '016_vaccine_pending_alert.sql' => 'a922783d500bb4d2228e9de28428f9dac37dd8aa68acae58727b5e6c43ae8ee4',
    '017_repair_legacy_enum_encoding.sql' => '805544a8c52a3d1490ffe72638922c8f16361d4cbc411c393928958118e0c258',
    '018_matricula_motivo_baja.sql' => 'ae85bb0aa41544d3f4db3910433e971cc2151241c61bcdcbfff932bd06450f6c',
    '019_asistencia_custodia_historica.sql' => 'ba209d1a0daebb684e4c55c96f17a4d3af3e49aeafbadf3e49b4680ef6aba0af',
    '020_poliza_seguro_versiones.sql' => '616e87351d5fd711523959269f47d180054b49820b38bcc967b8487b3fa2fad0',
    '021_asignacion_custodia_versiones.sql' => 'a38552100cab03fd61278499897b23df9c8751d4e23e363ad53ea97e3c366106',
    '022_liquidacion_jornadas.sql' => '3a1dc5cc596d83388f4228e074c4734e5d40182b1b3d5a1c5ed0d78181af094b',
    '023_memoria_descarte.sql' => '299daf6ff9b5e50d8e22149333f161a1eb8e9c8960e4e6e80881b083bd9fe84b',
    '024_alerta_apto_vencido.sql' => 'ffba5b10e4c332c36f2b48926263caea448a0a6de63342e2973fffc398f4e134',
    '025_alerta_omision_asistencia.sql' => 'a28fedffb7ebe1d484c959a5fcd12b16d2b216ff4812b32e36a06a3ce6357b39',
    '026_password_recovery.sql' => '88da7c19d15a46955d1519aed0acc2f9420d5e2d729336712bdf95d6f2096578',
    '027_alerta_jornada_regularizacion.sql' => '89ff4c5d2fc7c143750bc2696381866f30415da3dfeba2d7e5b754be646d52bf',
    '028_fichas_tecnicas_campos_extendidos.sql' => '2050ad28d221eb553d7c579abd672a93ec333f9300194f19a4b3726804548c72',
    '029_trg_log_auditoria_no_delete.sql' => 'cc9770a166a96646a0c319ba9ef6249ee5dfd175ac2b33cc4aa8553797c7ae09',
    '030_calibracion_catedra_y_limpieza.sql' => '86665f5eda0dadd2fc648aee0d5f0ab4bf4638eceeb71cc5035970923ed6714f',
    '031_sync_historial_auditoria.sql' => 'd91c92ce2adb7d554170a525acecdb200ac9a0235d9c86a2b7a227582fa128b7',
    '032_annual_report_reopenings.sql' => 'dd40c8b659aba570dad30d21f8c4d179d8a1269a3ca1bf17eb77e9f1e3376935',
    '033_infant_departures.sql' => '669e48d339b28465b602589838e4a8892f072c6725065e400f233622fb28f9d9',
    '034_memoria_secretario_nivel1.sql' => 'd2dc479cc81ef7bbb4b7f23714fb9625e2aa24f1fed413fc3caa99232d9bcd48',
    '035_ia_modelo_default_ollama.sql' => '18528fba45f791b922c79233268683fddd8791112c22c9296af7dcb6b7072eee',
    '036_allow_duplicate_usuario_email.sql' => 'b9a83113a1a3bc5c85a562a9d3b1389a7929810d8b10883725a529cb2035ca85',
    '037_fichaje_temporal_y_asignacion_habitual.sql' => 'c6a38a9ab5416c971fad8ce54a27e0f97f82153d611c5872a9ac7e58ff743c8d',
    '038_espacio_descripcion.sql' => 'cff88c755e47c955b2930bf2b0340e7e3b17fc5b94135c71d83b582629bb4e24',
    '039_liquidacion_ajuste.sql' => '2b180cc27727410c1a645477a892725c3742a0f5b879e4fe45454bc4c009b06f',
    '040_espacio_horarios.sql' => 'a0b350064ef1d62cd818c1b87d7b1695b16fbf98a1cbd9ea6eb4c0b103a21b66',
    '041_protected_evidence_attachments.sql' => '7489b42d3306789643d03169ca59e85a35ce4a0122d677f416b2c29f154571e0',
    '042_report_evidence.sql' => '82ec04b6f8054c750f1551b3002b5d6084d973dc5394f95bb76825de09fe8d50',
    '043_report_attachments.sql' => 'c10b923df87ef1ad841211c774588adf799ad7f43ef55b3e4b1a30febbb2c714',
    '044_report_attachment_selection.sql' => '0e15f0f12ad5274f0572e68e2eccc9d9a0cfcc3a225e1f8ed08ae38e5be59e3e',
    '045_insurance_incidents.sql' => '1ca1ceb20ed2e06b1ce8feaa61106d5419ea7d8887aa5a0b895b69014a326dc8',
    '046_report_incident_selection.sql' => 'bdcc880e32416331a9c2a4ca7675ca6672dbf491e87e8d187ae55c86493f7941',
    '047_schema_migrations_ledger.sql' => '43268421404e97d216142e33db38b7bec1d9800d81a1bc7d12b82a3009f6e7b6',
    '048_audit_indexes_and_integrity.sql' => 'fa0d08c2a23d6cbb7b3cc78210d110cc13270371342027541fda972f4e69615f',
];
if (array_slice($argv, 1) !== ['--isolated-only']) { fwrite(STDERR, "Usage: php tests/mysql-migration-chain-diagnostic.php --isolated-only\n"); exit(1); }
$root = null; $server = null; $phase = 'preflight'; $exit = 1; $progress = [];
function runProcess(array $cmd, ?string $input, string $out, string $err, array $env, int $seconds): int {
    $p = proc_open($cmd, [0 => $input === null ? ['pipe','r'] : ['file',$input,'r'], 1 => ['file',$out,'w'], 2 => ['file',$err,'w']], $pipes, dirname(__DIR__), $env, ['bypass_shell'=>true]);
    if (!is_resource($p)) throw new RuntimeException('spawn_failed');
    if ($input === null) fclose($pipes[0]);
    $code = -1;
    try {
        $deadline = microtime(true) + $seconds;
        do { $s = proc_get_status($p); if (!$s['running']) { $code = $s['exitcode']; break; } usleep(50000); } while (microtime(true) < $deadline);
        if ($s['running']) throw new RuntimeException('process_timeout');
    } finally { if (proc_get_status($p)['running']) proc_terminate($p); proc_close($p); }
    return $code;
}
function identity($server, int $pid, PDO $db, string $root, int $port, int $serverId): void {
    $s = proc_get_status($server); $pidFile = $root.'/owned.pid';
    if (!$s['running'] || $s['pid'] !== $pid || is_link($pidFile) || !is_file($pidFile) || trim((string)file_get_contents($pidFile)) !== (string)$pid) throw new RuntimeException('process_identity');
    $id = $db->query('SELECT @@datadir AS dir, @@port AS port, VERSION() AS version, @@pid_file AS pid, @@server_id AS server')->fetch(PDO::FETCH_ASSOC);
    $norm = static fn($v) => strtolower(rtrim(str_replace('\\','/',(string)$v),'/'));
    if ($norm($id['dir']) !== $norm($root.'/data') || $norm($id['pid']) !== $norm($pidFile) || (int)$id['port'] !== $port || $id['version'] !== '8.4.3' || (int)$id['server'] !== $serverId) throw new RuntimeException('server_identity');
}
try {
    if (PHP_OS_FAMILY !== 'Windows' || !extension_loaded('pdo_mysql') || !is_file(BIN.'/mysqld.exe') || is_link(BIN.'/mysqld.exe') || !is_file(BIN.'/mysql.exe') || is_link(BIN.'/mysql.exe')) throw new RuntimeException('prerequisite');
    $env = []; foreach (['SystemRoot','WINDIR'] as $key) { $v = getenv($key); if (!is_string($v) || !preg_match('~^[A-Za-z]:[\\\\/]~',$v)) throw new RuntimeException('environment'); $env[$key] = $v; }
    $repo = dirname(__DIR__); $paths = glob($repo.'/database/migrations/*.sql') ?: []; sort($paths, SORT_STRING);
    if (array_map('basename',$paths) !== array_keys(MANIFEST)) throw new RuntimeException('manifest_names');
    $sql = []; foreach (MANIFEST as $name => $hash) { $p = $repo.'/database/migrations/'.$name; if (is_link($p) || !is_file($p)) throw new RuntimeException('manifest_file'); $bytes = file_get_contents($p); if (!is_string($bytes) || !hash_equals($hash,hash('sha256',$bytes))) throw new RuntimeException('manifest_hash_'.$name); $sql[$name] = $bytes; }
    $temp = realpath(sys_get_temp_dir()); if ($temp === false || is_link($temp)) throw new RuntimeException('temp');
    $root = str_replace('\\','/',$temp).'/migration-chain-'.bin2hex(random_bytes(16)); if (!mkdir($root,0700) || !mkdir($root.'/data',0700) || !mkdir($root.'/tmp',0700)) throw new RuntimeException('temp_create');
    echo "ARTIFACT_ROOT $root\n";
    $phase = 'baseline';
    if (runProcess(['git','show',BASE],null,$root.'/baseline.sql',$root.'/git.stderr',$env,20) !== 0) throw new RuntimeException('git_show');
    $baseline = file_get_contents($root.'/baseline.sql'); if (!is_string($baseline) || !hash_equals(BLOB,sha1('blob '.strlen($baseline)."\0".$baseline))) throw new RuntimeException('baseline_blob');
    foreach ($sql as $name => $bytes) if (file_put_contents($root.'/'.$name,$bytes) !== strlen($bytes)) throw new RuntimeException('snapshot_write');
    $base = [BIN.'/mysqld.exe','--no-defaults','--basedir='.dirname(BIN),'--datadir='.$root.'/data','--tmpdir='.$root.'/tmp'];
    $phase = 'initialize'; if (runProcess([...$base,'--initialize-insecure'],null,$root.'/init.stdout',$root.'/init.stderr',$env,30) !== 0) throw new RuntimeException('initialize');
    $sock = stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$sock) throw new RuntimeException('port'); $addr = stream_socket_get_name($sock,false); $port = (int)substr($addr,strrpos($addr,':')+1); fclose($sock); if ($port < 1024 || $port === 3306) throw new RuntimeException('port');
    $serverId = random_int(100000,2000000000); $phase = 'server';
    $server = proc_open([...$base,'--no-monitor','--bind-address=127.0.0.1','--port='.$port,'--mysqlx=OFF','--server-id='.$serverId,'--pid-file='.$root.'/owned.pid','--log-error='.$root.'/server.log'],[0=>['pipe','r'],1=>['file',$root.'/server.stdout','w'],2=>['file',$root.'/server.stderr','w']],$pipes,dirname(BIN),$env,['bypass_shell'=>true]);
    if (!is_resource($server)) throw new RuntimeException('server_spawn'); fclose($pipes[0]); $pid = proc_get_status($server)['pid']; $db = null; $deadline = microtime(true)+30;
    do { $s = proc_get_status($server); if (!$s['running'] || $s['pid'] !== $pid) throw new RuntimeException('server_exited'); if (is_file($root.'/owned.pid') && !is_link($root.'/owned.pid') && trim((string)file_get_contents($root.'/owned.pid')) === (string)$pid) { try { $db = new PDO('mysql:host=127.0.0.1;port='.$port.';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>1]); break; } catch (PDOException) {} } usleep(50000); } while (microtime(true)<$deadline);
    if (!$db) throw new RuntimeException('server_timeout'); identity($server,$pid,$db,$root,$port,$serverId);
    $cli = [BIN.'/mysql.exe','--no-defaults','--no-login-paths','--protocol=TCP','--host=127.0.0.1','--port='.$port,'--user=root'];
    file_put_contents($root.'/create.sql',"CREATE DATABASE seed_fixture CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;\n");
    $steps = ['create.sql','baseline.sql',...array_keys(MANIFEST)];
    foreach ($steps as $name) {
        $phase = $name; identity($server,$pid,$db,$root,$port,$serverId);
        $cmd = $name === 'create.sql' ? $cli : [...$cli,'seed_fixture'];
        $code = runProcess($cmd,$root.'/'.$name,$root.'/'.$name.'.stdout',$root.'/'.$name.'.stderr',$env,120);
        $progress[] = ['file'=>$name,'exit'=>$code]; file_put_contents($root.'/progress.json',json_encode($progress,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
        echo "$name exit=$code\n"; if ($code !== 0) throw new RuntimeException('sql_failed_'.$name);
    }
    $exit = 0;
} catch (Throwable $e) { fwrite(STDERR,"FAILED phase=$phase ".$e->getMessage()."\n"); }
finally {
    if (is_resource($server)) { $s = proc_get_status($server); if ($s['running']) proc_terminate($server); proc_close($server); echo "OWNED_SERVER_HANDLE_CLOSED\n"; }
    if ($root !== null) echo "ARTIFACTS_RETAINED $root\n";
}
exit($exit);
