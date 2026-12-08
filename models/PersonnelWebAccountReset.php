<?php
declare(strict_types=1);

final class PersonnelWebAccountReset
{
    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT p.id_voluntario, p.nombre, p.apellido, p.funcion_operativa, p.activo, u.id_usuario, u.username, u.activo AS usuario_activo FROM personal_voluntario p LEFT JOIN usuario u ON u.id_usuario = p.id_usuario WHERE p.id_voluntario = ?');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function reset(int $id, int $actor, string $hash, ?string $email = null, ?string $temporary = null): int
    {
        $this->db->beginTransaction();
        try {
            $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if (!in_array($driver, ['mysql', 'sqlite'], true)) throw new LogicException('Unsupported database driver.');
            $lock = $driver === 'mysql' ? ' FOR UPDATE' : '';
            // Account -> personnel lock order; hold actor authority until reset + audit commit.
            // SQLite reserves the writer before reading; this is not MySQL concurrency evidence.
            if ($driver === 'sqlite') $this->db->exec('UPDATE usuario SET activo = activo WHERE 1 = 0');
            $account = $this->db->prepare('SELECT activo FROM usuario WHERE id_usuario = ?' . $lock);
            $account->execute([$actor]);
            $active = $account->fetchColumn();
            $personnel = $this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? ORDER BY id_voluntario' . $lock);
            $personnel->execute([$actor]);
            $personnel->fetchAll(PDO::FETCH_COLUMN);
            require_once __DIR__ . '/AdminAccessPolicy.php';
            if ($active === false || (int)$active !== 1 || !(new AdminAccessPolicy($this->db))->actorCanAdmin($actor)) throw new DomainException();
            $target = $this->db->prepare('SELECT id_voluntario,id_usuario,nombre,apellido,funcion_operativa,activo FROM personal_voluntario WHERE id_voluntario = ?' . $lock);
            $target->execute([$id]);
            $person = $target->fetch(PDO::FETCH_ASSOC);
            require_once __DIR__ . '/PersonnelWebCredentials.php';
            if (!$person || (int)$person['activo'] !== 1 || !PersonnelWebCredentials::eligible($person['funcion_operativa'])) throw new DomainException();
            $row = $this->find($id);
            if (!$row['id_usuario']) {
                if ($email === null || $temporary === null || !password_verify($temporary, $hash)) throw new DomainException();
                $credentials = PersonnelWebCredentials::validate(['username'=>'','email'=>$email,'password'=>$temporary], $person);
                try {
                    $row['id_usuario'] = PersonnelWebCredentials::create($this->db, $person['funcion_operativa'], $credentials);
                } catch (PDOException $e) {
                    $msg = $e->getMessage();
                    if ((($e->errorInfo[1] ?? null) === 1062 && str_contains($msg, 'email')) || str_contains($msg, 'UNIQUE constraint failed: usuario.email')) {
                        throw new InvalidArgumentException('La base de datos aún tiene índice único en usuario.email. Ejecutá: ALTER TABLE usuario DROP INDEX email, ADD INDEX email (email);');
                    }
                    throw $e;
                }
                $link = $this->db->prepare('UPDATE personal_voluntario SET id_usuario = ? WHERE id_voluntario = ? AND id_usuario IS NULL AND activo = 1');
                $link->execute([$row['id_usuario'], $id]);
                if ($link->rowCount() !== 1) throw new DomainException();
            } else {
                if ((int)$row['usuario_activo'] !== 1) throw new DomainException();
                $update = $this->db->prepare('UPDATE usuario SET password_hash = ?, debe_cambiar_password = 1 WHERE id_usuario = ? AND activo = 1 AND EXISTS (SELECT 1 FROM personal_voluntario WHERE id_voluntario = ? AND id_usuario = usuario.id_usuario AND activo = 1)');
                $update->execute([$hash, $row['id_usuario'], $id]);
                if ($update->rowCount() !== 1) throw new DomainException();
            }
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$actor, 'Restablecer cuenta web', 'usuario', $row['id_usuario'], 'Credencial temporal emitida; cambio obligatorio.', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
            return (int)$row['id_usuario'];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
