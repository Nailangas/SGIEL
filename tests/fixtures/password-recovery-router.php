<?php
// Offline HTTP fixture: only this router supplies synthetic persistence and mail.
declare(strict_types=1);
$root = getenv('RECOVERY_HTTP_ROOT') ?: dirname(__DIR__, 2);
if (getenv('RECOVERY_HTTP_ROOT')) {
    // Isolated sibling dispatcher: real classes/helpers, no vendor or private configuration.
    foreach (['models/Dni.php','models/Usuario.php','models/LogAuditoria.php','models/DirectorPolicy.php','models/PersonnelPinReset.php','models/PersonnelWebAccountReset.php','middleware/AuthMiddleware.php','controllers/AuthController.php','controllers/PersonnelPinResetController.php','controllers/PersonnelWebAccountResetController.php','config/Database.php'] as $file) require_once $root.'/'.$file;
    // Let each real index load its own helper bootstrap (old index uses require).
} else require_once $root.'/config/bootstrap.php';
$db = new PDO('sqlite:'.getenv('RECOVERY_HTTP_DIR').'/db.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
(new ReflectionProperty(Database::class, 'instancia'))->setValue(null, $db);
$passwordRecoveryFactory = static function () use ($db): PasswordRecoveryController {
    $dir = getenv('RECOVERY_HTTP_DIR');
    $local = getenv('RECOVERY_LOCAL_TEST') === '1';
    $config = $local
        ? ['enabled'=>true,'local'=>true,'host'=>'127.0.0.1','port'=>1025,'encryption'=>'none','username'=>'','password'=>'','from_address'=>'sender@example.test','from_name'=>'Test']
        : ['enabled'=>true,'host'=>'smtp.example.test','port'=>587,'encryption'=>'starttls','username'=>'sender@example.test','password'=>'synthetic','from_address'=>'sender@example.test','from_name'=>'Test'];
    $mail = new MailTransport($config, static fn() => new class($dir, $local) {
        public const ENCRYPTION_STARTTLS = 'tls';
        public $Host, $Port, $SMTPAuth, $SMTPAutoTLS, $Username, $Password, $SMTPSecure, $Timeout, $SMTPDebug, $CharSet, $Subject, $Body;
        private object $smtp;
        public function __construct(private string $dir, private bool $local) { $this->smtp = (object)['Timelimit'=>0]; }
        public function isSMTP(): void {}
        public function getSMTPInstance(): object { return $this->smtp; }
        public function setFrom(...$args): bool { return true; }
        public function addAddress(...$args): bool { return true; }
        public function isHTML(bool $html): void {}
        public function send(): bool { if ($this->local || is_file($this->dir.'/fail')) throw new RuntimeException('PRIVATE provider'); file_put_contents($this->dir.'/mail', $this->Body); return true; }
    }, $local ? $dir.(is_file($dir.'/fail') ? '/fail/mail_outbox' : '/mail_outbox') : null);
    return new PasswordRecoveryController(static fn(): PasswordRecovery => new PasswordRecovery($db,
        static fn(): int => (int)file_get_contents($dir.'/clock'),
        static function(string $recipient, string $code) use ($mail, $db, $dir): void {
            $mail->send($recipient, 'Recuperar contraseña — SGIEL', "Código de verificación (15 minutos):\n".$code);
            if (is_file($dir.'/cas')) $db->exec('UPDATE password_recovery_state SET revision = revision + 1');
        }), static fn(): bool => $mail->localEnabled());
};
$_SERVER['SCRIPT_NAME'] = str_starts_with($_SERVER['REQUEST_URI'], '/campus/') ? '/campus/index.php' : '/index.php';
require $root.'/index.php';
