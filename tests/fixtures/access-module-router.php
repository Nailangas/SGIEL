<?php
declare(strict_types=1);
/** Loopback embedding only: real dispatcher/auth, native synthetic DB, no private config. */
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(403); exit; }
$repo = dirname(__DIR__, 2);
require_once $repo.'/config/Database.php';
$identity = json_decode((string)getenv('ACCESS_MYSQL_IDENTITY'), true, 8, JSON_THROW_ON_ERROR);
$port = (int)($identity['port'] ?? 0);
if ($port < 1024 || $port === 3306) throw new RuntimeException('fixture_port');
$db = new PDO('mysql:host=127.0.0.1;port='.$port.';dbname=seed_fixture;charset=utf8mb4', 'root', '',
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
$actual = $db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC);
if ($actual !== $identity || $actual['version'] !== '8.4.3') throw new RuntimeException('fixture_identity');
(new ReflectionProperty(Database::class, 'instancia'))->setValue(null, $db);
// Persistent session semantics without ambient session files or synthetic authenticated sessions.
session_set_save_handler(new class($db) implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
    public function __construct(private PDO $db) {}
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string {
        $q=$this->db->prepare('SELECT payload FROM access_fixture_session WHERE sid=?'); $q->execute([$id]);
        return (string)($q->fetchColumn() ?: '');
    }
    public function write(string $id, string $data): bool {
        $q=$this->db->prepare('INSERT INTO access_fixture_session VALUES (?,?) ON DUPLICATE KEY UPDATE payload=?');
        return $q->execute([$id,$data,$data]);
    }
    public function destroy(string $id): bool { return $this->db->prepare('DELETE FROM access_fixture_session WHERE sid=?')->execute([$id]); }
    public function gc(int $max_lifetime): int|false { return 0; }
    public function validateId(string $id): bool {
        $q=$this->db->prepare('SELECT COUNT(*) FROM access_fixture_session WHERE sid=?'); $q->execute([$id]); return (int)$q->fetchColumn()===1;
    }
    public function updateTimestamp(string $id, string $data): bool { return $this->write($id,$data); }
}, true);
require $repo.'/index.php';
