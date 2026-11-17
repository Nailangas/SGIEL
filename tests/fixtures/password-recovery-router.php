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
    $mail = new MailTransport(['enabled'=>true,'host'=>'smtp.example.test','port'=>587,'encryption'=>'starttls','username'=>'sender@example.test','password'=>'synthetic','from_address'=>'sender@example.test','from_name'=>'Test'], static fn() => new class($dir) {
        public const ENCRYPTION_STARTTLS = 'tls';
        public $Host, $Port, $SMTPAuth, $Username, $Password, $SMTPSecure, $Timeout, $SMTPDebug, $CharSet, $Subject, $Body;
        private object $smtp;
        public function __construct(private string $dir) { $this->smtp = (object)['Timelimit'=>0]; }
        public function isSMTP(): void {}
        public function getSMTPInstance(): object { return $this->smtp; }
        public function setFrom(...$args): bool { return true; }
        public function addAddress(...$args): bool { return true; }
        public function isHTML(bool $html): void {}
        public function send(): bool { if (is_file($this->dir.'/fail')) throw new RuntimeException('PRIVATE provider'); file_put_contents($this->dir.'/mail', $this->Body); return true; }
    });
    return passwordRecoveryController($db, $mail, static fn(): int => (int)file_get_contents($dir.'/clock'));
};
$_SERVER['SCRIPT_NAME'] = str_starts_with($_SERVER['REQUEST_URI'], '/campus/') ? '/campus/index.php' : '/index.php';
require $root.'/index.php';
