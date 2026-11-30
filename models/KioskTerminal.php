<?php
declare(strict_types=1);

final class KioskTerminal
{
    public const COOKIE = 'SGIEL_KIOSK';
    public function __construct(private PDO $db) {}

    public function transportAllowed(): bool
    {
        if ($this->secure()) return true;
        $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
        $remote = $_SERVER['REMOTE_ADDR'] ?? '';
        return in_array($remote, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
            && preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\]|sgiel\.test)(?::[0-9]{1,5})?$/D', $host) === 1;
    }

    private function secure(): bool
    {
        if (function_exists('isHttpsRequest')) {
            return isHttpsRequest();
        }
        return !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    }

    public function valid(): bool
    {
        $token = $_COOKIE[self::COOKIE] ?? null;
        if (!$this->transportAllowed() || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return false;
        $query = $this->db->prepare('SELECT id_dispositivo FROM dispositivo_fichaje WHERE token_hash = ? AND vence_en > ? AND revocado_en IS NULL');
        $query->execute([hash('sha256', $token), time()]);
        return (bool) $query->fetchColumn();
    }

    public function enable(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $days = (new ParametroSistema($this->db))->current()['kiosco_token_dias'];
        if (!is_numeric($days) || (int)$days < 1 || (int)$days > 365 || (string)(int)$days !== (string)$days) throw new RuntimeException('Invalid kiosk token duration.');
        $expires = time() + (int)$days * 86400;
        $this->db->beginTransaction();
        try {
            $revoke = $this->db->prepare('UPDATE dispositivo_fichaje SET revocado_en = ? WHERE revocado_en IS NULL AND vence_en > ?');
            $now = time();
            $revoke->execute([$now, $now]);
            $query = $this->db->prepare('INSERT INTO dispositivo_fichaje (id_usuario, token_hash, vence_en) VALUES (?, ?, ?)');
            $query->execute([$userId, hash('sha256', $token), $expires]);
            $id = (int) $this->db->lastInsertId();
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$userId, 'Habilitar Terminal', 'dispositivo_fichaje', $id, 'Terminal habilitada.', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        setcookie(self::COOKIE, $token, ['expires' => $expires, 'path' => (BASE_PATH ?: '') . '/', 'secure' => $this->secure(), 'httponly' => true, 'samesite' => 'Strict']);
    }

    /** Recent enabled/revoked kiosk terminals (never exposing token_hash). */
    public function recentTerminals(int $limit = 10): array
    {
        try {
            $limit = max(1, min(50, $limit));
            $sql = "SELECT d.id_dispositivo, d.id_usuario, d.vence_en, d.revocado_en, u.username
                    FROM dispositivo_fichaje d
                    LEFT JOIN usuario u ON u.id_usuario = d.id_usuario
                    ORDER BY d.id_dispositivo DESC
                    LIMIT {$limit}";
            return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            return [];
        }
    }
}
