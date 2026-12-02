<?php
declare(strict_types=1);
ob_start();
require __DIR__ . '/../services/MailTransport.php';
require __DIR__ . '/../services/KioskMailTransportFactory.php';
$checks = 0; $failures = 0;
function checkRouting(bool $ok, string $name): void { global $checks, $failures; ++$checks; if (!$ok) ++$failures; echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n"; }
$local = ['enabled'=>true, 'local'=>true, 'host'=>'127.0.0.1', 'port'=>1025, 'encryption'=>'none', 'username'=>'', 'password'=>'', 'from_address'=>'sender@example.test', 'from_name'=>'SGIEL'];
$prod = ['enabled'=>true, 'local'=>false, 'host'=>'smtp.example.test', 'port'=>587, 'encryption'=>'starttls', 'username'=>'sender@example.test', 'password'=>'fixture', 'from_address'=>'sender@example.test', 'from_name'=>'SGIEL'];
$sent = [];
$adapter = static function (array $config) use (&$sent): object {
    return new class($sent) {
        public const ENCRYPTION_STARTTLS='tls', ENCRYPTION_SMTPS='ssl';
        public mixed $Host, $Port, $SMTPAuth, $SMTPAutoTLS, $Username, $Password, $SMTPSecure, $Timeout, $SMTPDebug, $CharSet, $Subject, $Body, $AltBody;
        private array $sent;
        public function __construct(array &$sent) { $this->sent =& $sent; }
        public function isSMTP(): void {} public function getSMTPInstance(): object { return (object)['Timelimit'=>0]; }
        public function setFrom(string $a,string $b): bool { return true; } public function addAddress(string $a): bool { return true; }
        public function isHTML(bool $b): void {} public function send(): bool { $this->sent[] = [$this->Host,$this->Port,$this->SMTPAuth,$this->SMTPSecure]; return true; }
    };
};
$_SERVER['REMOTE_ADDR']='127.0.0.1'; $_SERVER['SERVER_ADDR']='127.0.0.1'; $_SERVER['HTTP_HOST']='localhost';
try {
    $factory = new KioskMailTransportFactory($prod, $local, $adapter);
    foreach (['one@example.local', 'one@example.LOCAL'] as $email) $factory->forRecipient($email)->sendKioskVerificationCode($email, '123456');
    foreach (['one@evil-local.test', 'one@example.local.test', 'one@example.localhost'] as $email) $factory->forRecipient($email)->sendKioskVerificationCode($email, '123456');
    checkRouting($sent === [['127.0.0.1',1025,false,''],['127.0.0.1',1025,false,''],['smtp.example.test',587,true,'tls'],['smtp.example.test',587,true,'tls'],['smtp.example.test',587,true,'tls']], 'recipient domain selects local only at exact suffix boundary');
    $before = $sent;
    try { (new KioskMailTransportFactory([], $local, $adapter))->forRecipient('one@example.test'); checkRouting(false, 'missing production fails closed'); } catch (DomainException $e) { checkRouting($e->getMessage()==='No hay un servidor SMTP de salida configurado para enviar el PIN a correos reales.' && $sent===$before, 'missing production fails closed'); }
    try { $factory->forRecipient('invalid'); checkRouting(false, 'malformed rejected'); } catch (InvalidArgumentException $e) { checkRouting($sent===$before, 'malformed rejected'); }
    $_SERVER['HTTP_HOST']='example.ngrok.app';
    try { $factory->forRecipient('one@example.local')->sendKioskVerificationCode('one@example.local','123456'); checkRouting(false, 'ngrok local rejected'); } catch (Throwable $e) { checkRouting($sent===$before, 'ngrok local rejected'); }
    $factory->forRecipient('one@example.test')->sendKioskVerificationCode('one@example.test','123456');
    checkRouting(end($sent)===['smtp.example.test',587,true,'tls'], 'host does not select external routing');
} catch (Throwable $e) { fwrite(STDERR, 'ERROR '.get_class($e).': '.$e->getMessage()."\n"); ++$failures; }
// Runtime precedence is tested in a separate PHP process with a synthetic file tree.
$dir = sys_get_temp_dir() . '/sgiel-routing-' . bin2hex(random_bytes(8));
mkdir($dir); mkdir($dir . '/services'); mkdir($dir . '/config');
try {
    copy(__DIR__ . '/../services/KioskMailTransportFactory.php', $dir . '/services/KioskMailTransportFactory.php');
    copy(__DIR__ . '/../services/MailConfiguration.php', $dir . '/services/MailConfiguration.php');
    file_put_contents($dir . '/config/mail.php', '<?php return ' . var_export($prod, true) . ';');
    $runner = <<<'PHP'
<?php
require_once $argv[1] . '/config/bootstrap.php';
putenv('SGIEL_MAIL_CONFIG_FILE=' . $argv[2] . '/config/mail.php');
$property = new ReflectionProperty(MailTransport::class, 'config');
putenv('SGIEL_MAIL_HOST'); putenv('SGIEL_MAIL_ENABLED');
$file = $property->getValue(KioskMailTransportFactory::fromRuntime()->forRecipient('one@example.test'));
putenv('SGIEL_MAIL_ENABLED=1'); putenv('SGIEL_MAIL_HOST=env.example.test'); putenv('SGIEL_MAIL_LOCAL=0');
putenv('SGIEL_MAIL_USERNAME=synthetic'); putenv('SGIEL_MAIL_PASSWORD=synthetic'); putenv('SGIEL_MAIL_FROM_ADDRESS=synthetic@example.test');
$env = $property->getValue(KioskMailTransportFactory::fromRuntime()->forRecipient('one@example.test'));
require_once $argv[1] . '/config/bootstrap.php';
$recovery = $property->getValue(mailTransport());
echo json_encode([$file['host'] === 'smtp.example.test', $env['host'] === 'env.example.test', $env === $recovery]);
PHP;
    file_put_contents($dir . '/runner.php', $runner);
    $process = proc_open([PHP_BINARY, $dir . '/runner.php', dirname(__DIR__), $dir], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
    fclose($pipes[0]); $output = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit = proc_close($process);
    if ($exit !== 0 || $error !== '') { $diagnostic = $output . $error; if (preg_match('/Cannot redeclare ([A-Za-z_][A-Za-z_0-9]*)/', $diagnostic, $match)) fwrite(STDERR, 'fixture duplicate function: ' . $match[1] . "\n"); }
    checkRouting($exit === 0 && $error === '' && $output === '[true,true,true]', 'runtime file, environment precedence and recovery production parity');
} finally {
    foreach (['runner.php','services/KioskMailTransportFactory.php','services/MailConfiguration.php','config/mail.php'] as $file) if (is_file($dir . '/' . $file)) unlink($dir . '/' . $file);
    rmdir($dir . '/services'); rmdir($dir . '/config'); rmdir($dir);
}

// Real controller, isolated SQLite, disabled synthetic environment; no mail adapter can run.
require_once __DIR__ . '/../models/KioskAttendance.php';
require_once __DIR__ . '/../models/KioskTerminal.php';
require_once __DIR__ . '/../models/DirectorPolicy.php';
require_once __DIR__ . '/../controllers/KioskController.php';
function redirectTo(string $path): never { throw new RuntimeException('REDIRECT:' . $path); }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, email TEXT); CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, dni TEXT, nombre TEXT, apellido TEXT, funcion_operativa TEXT, pin_fichaje TEXT, activo INTEGER); CREATE TABLE dispositivo_fichaje (id_dispositivo INTEGER PRIMARY KEY, id_usuario INTEGER, token_hash TEXT, creado_en TEXT, vence_en INTEGER, revocado_en INTEGER); CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY); CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY); INSERT INTO rol VALUES (1, 'Auxiliar de Sala'); INSERT INTO usuario VALUES (1, 1, 1, 'one@example.test'); INSERT INTO personal_voluntario VALUES (1, 1, '12345678', 'Ana', 'Uno', '', '', 1)");
$raw = str_repeat('e', 64);
$db->prepare('INSERT INTO dispositivo_fichaje VALUES (1, 1, ?, ?, ?, NULL)')->execute([hash('sha256', $raw), '', time() + 86400]);
$_COOKIE['SGIEL_KIOSK'] = $raw; $_SERVER['HTTP_HOST'] = 'localhost'; $_SERVER['HTTP_ACCEPT'] = ''; $_SESSION = []; $_POST = ['dni'=>'12345678'];
putenv('SGIEL_MAIL_ENABLED=0'); putenv('SGIEL_MAIL_HOST=');
$model = new KioskAttendance($db); $controller = new KioskController($model, new KioskTerminal($db), new DirectorPolicy($db));
$before = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
http_response_code(200); ob_start(); $redirect = '';
try { $controller->requestEmailCode(); } catch (RuntimeException $e) { $redirect = $e->getMessage(); }
$output = ob_get_clean();
$after = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
checkRouting($redirect === 'REDIRECT:/fichaje?modo=codigo' && $output === '' && http_response_code() === 200 && ($_SESSION['kiosk_error'] ?? '') === 'No hay un servidor SMTP de salida configurado para enviar el PIN a correos reales.' && $before === $after && (int)$db->query('SELECT COUNT(*) FROM jornada')->fetchColumn() === 0 && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === 0, 'controller rejects missing production before token issuance');
putenv('SGIEL_MAIL_ENABLED'); putenv('SGIEL_MAIL_HOST');
echo "CHECKS $checks FAILURES $failures\n"; exit($failures ? 1 : 0);
