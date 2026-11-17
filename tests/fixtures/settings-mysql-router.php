<?php
declare(strict_types=1);
/** Loopback-only embedding fixture. No production test mode or ambient DB config. */
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') {
    http_response_code(403); exit;
}
$repo = dirname(__DIR__, 2);
require_once $repo . '/config/Database.php';
$port = (int)getenv('SETTINGS_FIXTURE_PORT');
if ($port < 1024 || $port === 3306) throw new RuntimeException('Invalid fixture port.');
$db = new PDO('mysql:host=127.0.0.1;port=' . $port . ';dbname=seed_fixture;charset=utf8mb4', 'root', '',
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
$id = $db->query('SELECT @@port AS port, VERSION() AS version, @@server_id AS server')->fetch(PDO::FETCH_ASSOC);
if ((int)$id['port'] !== $port || $id['version'] !== '8.4.3' || (string)$id['server'] !== getenv('SETTINGS_FIXTURE_SERVER')) {
    throw new RuntimeException('Fixture identity mismatch.');
}
// Explicit embedding injection before the real dispatcher; getConexion never reads local.php.
(new ReflectionProperty(Database::class, 'instancia'))->setValue(null, $db);
// In-memory synthetic session storage: no session files, login bypass only inside this fixture.
$actor = ($_SERVER['HTTP_X_FIXTURE_ACTOR'] ?? '') === 'aux' ? 2 : 1;
session_set_save_handler(new class($actor) implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
    public function __construct(private int $actor) {}
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string {
        return 'user_id|' . serialize($this->actor) . 'password_binding|' . serialize(hash('sha256', 'synthetic')) . 'csrf|' . serialize('fixture-csrf');
    }
    public function write(string $id, string $data): bool { return true; }
    public function destroy(string $id): bool { return true; }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function validateId(string $id): bool { return $id === 'synthetic'; }
    public function updateTimestamp(string $id, string $data): bool { return true; }
}, true);
session_id('synthetic');
require $repo . '/index.php';
