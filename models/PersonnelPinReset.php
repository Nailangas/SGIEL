<?php
declare(strict_types=1);

final class PersonnelPinReset
{
    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        $query = $this->db->prepare(
            'SELECT p.id_voluntario, p.nombre, p.apellido, p.dni, p.activo, u.email
             FROM personal_voluntario p
             LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
             WHERE p.id_voluntario = ?'
        );
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function temporalCodeMinutes(): int
    {
        if (!class_exists('ParametroSistema') && is_file(__DIR__ . '/ParametroSistema.php')) {
            require_once __DIR__ . '/ParametroSistema.php';
        }
        return class_exists('ParametroSistema') ? ParametroSistema::temporalCodeMinutes($this->db) : 10;
    }

    public function createTemporaryCode(int $idVoluntario, int $actor, string $code, string $magicToken, int $expiresAt, string $sourceMode = 'director_backup'): void
    {
        $tableReady = false;
        try {
            $this->db->query('SELECT 1 FROM fichaje_verificacion_token LIMIT 1');
            $tableReady = true;
        } catch (Throwable) {
        }
        if (!$tableReady) {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
            $pk = $mysql ? 'INTEGER PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            try {
                $this->db->exec(
                    "CREATE TABLE IF NOT EXISTS fichaje_verificacion_token (
                        id_token {$pk},
                        id_voluntario INTEGER NOT NULL,
                        otp_hash VARCHAR(64) NOT NULL,
                        magic_token_hash VARCHAR(64) NOT NULL,
                        source_mode VARCHAR(30) NOT NULL DEFAULT 'kiosk_otp',
                        created_by_director INTEGER NULL,
                        expires_at INTEGER NOT NULL,
                        attempts INTEGER NOT NULL DEFAULT 0,
                        used_at INTEGER NULL,
                        created_at INTEGER NOT NULL
                    )"
                );
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1142) {
                    throw new UnexpectedValueException('Falta crear la tabla fichaje_verificacion_token en MySQL (migración 037).');
                }
                throw $e;
            }
        }

        $now = time();
        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_voluntario = ? AND used_at IS NULL')
                ->execute([$now, $idVoluntario]);

            $stmt = $this->db->prepare(
                'INSERT INTO fichaje_verificacion_token (id_voluntario, otp_hash, magic_token_hash, source_mode, created_by_director, expires_at, attempts, used_at, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 0, NULL, ?)'
            );
            $stmt->execute([
                $idVoluntario,
                hash('sha256', $code),
                hash('sha256', $magicToken),
                $sourceMode,
                $actor,
                $expiresAt,
                $now,
            ]);

            $accion = $sourceMode === 'director_resend' ? 'Reenviar Codigo Fichaje' : 'Generar Codigo Temporal Fichaje';
            $detalle = $sourceMode === 'director_resend'
                ? 'Código de fichaje reenviado al correo del colaborador (válido 10 min).'
                : 'Código temporal de respaldo generado por Dirección (válido 10 min).';
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$actor, $accion, 'personal_voluntario', $idVoluntario, $detalle, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function reset(int $id, int $actor, string $pin): void
    {
        $hash = password_hash($pin, PASSWORD_DEFAULT);
        $this->db->beginTransaction();
        try {
            $update = $this->db->prepare('UPDATE personal_voluntario SET pin_fichaje = ? WHERE id_voluntario = ? AND activo = 1');
            $update->execute([$hash, $id]);
            if ($update->rowCount() !== 1) throw new UnexpectedValueException();
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$actor, 'Regenerar PIN', 'personal_voluntario', $id, 'PIN de fichaje actualizado.', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
