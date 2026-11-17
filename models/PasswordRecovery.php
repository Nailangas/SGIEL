<?php
declare(strict_types=1);

/** SQLite domain unit; MySQL locking/schema and MailTransport wiring belong to T1a/T2.
 * send(recipient, code): void must throw on failure, like MailTransport::send.
 * Only that supplied callback receives the raw 256-bit code; no body/exception is returned.
 * clock(): int returns Unix seconds. Production defaults to time(), tests inject a fake.
 */
final class PasswordRecovery
{
    private const NOTICE = 'Si los datos coinciden con una cuenta activa, recibirá un código en su correo';
    private const INVALID = 'El código ingresado es inválido o ha expirado';
    private Closure $clock;
    private Closure $send;

    public function __construct(private PDO $db, ?callable $clock, callable $send)
    {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new LogicException('Recovery persistence is not available for this driver.');
        }
        $this->clock = $clock === null ? static fn(): int => time() : Closure::fromCallable($clock);
        $this->send = Closure::fromCallable($send);
    }

    private function query(string $sql, array $params = []): PDOStatement
    {
        $q = $this->db->prepare($sql);
        $q->execute($params);
        return $q;
    }

    private function begin(): void
    {
        // Same SQLite writer-reservation convention as PersonnelWebAccountReset.
        // Account first, then personnel, auxiliary state and quotas; no network under lock.
        $this->db->beginTransaction();
        $this->db->exec('UPDATE usuario SET activo = activo WHERE 1 = 0');
    }

    private function rollback(): void
    {
        if ($this->db->inTransaction()) $this->db->rollBack();
    }

    private function dni(string $dni): string
    {
        // No normalizeDni helper exists in the current contracts; Dni is authoritative.
        $dni = trim($dni);
        return Dni::valid($dni) ? Dni::validate($dni) : '';
    }

    private function account(string $dni, string $email): ?array
    {
        if ($dni === '') return null;
        $id = $this->query('SELECT id_usuario FROM personal_voluntario WHERE dni = ? AND activo = 1', [$dni])->fetchColumn();
        if ($id === false || !$id) return null;
        // Reuse login's canonical role mapping, including its existing aliases.
        $user = (new Usuario($this->db))->byId((int)$id);
        return $user && (int)$user['activo'] === 1 && $user['role'] !== null && $user['email'] === $email ? $user : null;
    }

    /** Uniform notice for every outcome. Sliding-window admitted requests include invalid identities. */
    public function request(#[SensitiveParameter] string $dni, #[SensitiveParameter] string $email, string $ip): string
    {
        if ($this->db->inTransaction()) return self::NOTICE;
        try {
            $normalized = $this->dni($dni);
            // Never key quotas on supplied email: changing it cannot evade the account limit.
            $accountKey = hash('sha256', 'dni:'.($normalized !== '' ? $normalized : trim($dni)));
            $ipKey = hash('sha256', 'ip:'.(filter_var($ip, FILTER_VALIDATE_IP) !== false ? inet_ntop(inet_pton($ip)) : $ip));
            $this->begin();
            $now = ($this->clock)();
            $user = $this->account($normalized, $email);
            // Separate counts are essential: neither the sum nor their intersection is the quota.
            $accountCount = $this->query('SELECT COUNT(*) FROM password_recovery_request WHERE requested_at > ? AND account_key = ?', [$now - 900, $accountKey])->fetchColumn();
            $ipCount = $this->query('SELECT COUNT(*) FROM password_recovery_request WHERE requested_at > ? AND ip_key = ?', [$now - 900, $ipKey])->fetchColumn();
            if ((int)$accountCount >= 3 || (int)$ipCount >= 3) { $this->db->commit(); return self::NOTICE; }
            $this->query('INSERT INTO password_recovery_request(account_key, ip_key, requested_at) VALUES (?,?,?)', [$accountKey, $ipKey, $now]);
            if (!$user) { $this->db->commit(); return self::NOTICE; }
            $id = (int)$user['id_usuario'];
            $this->query('INSERT INTO password_recovery_state(id_usuario) SELECT ? WHERE NOT EXISTS (SELECT 1 FROM password_recovery_state WHERE id_usuario = ?)', [$id,$id]);
            $this->query('UPDATE password_recovery_state SET revision = revision + 1 WHERE id_usuario = ?', [$id]);
            $revision = (int)$this->query('SELECT revision FROM password_recovery_state WHERE id_usuario = ?', [$id])->fetchColumn();
            $this->db->commit();

            // Staged in memory only. SMTP cannot be atomic with a database commit: delivery
            // may succeed but activation lose its CAS. Never promise distributed atomicity.
            $code = bin2hex(random_bytes(32));
            ($this->send)($user['email'], $code);
            $this->begin();
            $current = $this->account($normalized, $email);
            $state = $this->query('SELECT revision FROM password_recovery_state WHERE id_usuario = ?', [$id])->fetchColumn();
            if ($current && (int)$current['id_usuario'] === $id && (int)$state === $revision
                && hash_equals($user['password_hash'], $current['password_hash']) && ($this->clock)() < $now + 900) {
                $this->query('UPDATE usuario SET token_recuperacion = ?, expiracion_token = ? WHERE id_usuario = ?', [hash('sha256',$code), gmdate('Y-m-d H:i:s',$now+900), $id]);
                $this->query('UPDATE password_recovery_state SET password_snapshot = ?, attempts = 0 WHERE id_usuario = ? AND revision = ?', [$user['password_hash'],$id,$revision]);
            }
            $this->db->commit();
        } catch (Throwable) {
            $this->rollback(); // Includes sanitized transport failures; never log provider errors.
        }
        return self::NOTICE;
    }

    /** identity = ['dni'=>string,'email'=>string]; empty result means success, never login. */
    public function consume(#[SensitiveParameter] array $identity, #[SensitiveParameter] string $code,
        #[SensitiveParameter] string $password, #[SensitiveParameter] string $confirmation): string
    {
        if ($password !== $confirmation) return 'Las contraseñas no coinciden';
        if (strlen($password) < 8) return 'Mínimo 8 caracteres';
        if ($this->db->inTransaction()) return self::INVALID;
        try {
            $this->begin();
            $user = $this->account($this->dni($identity['dni'] ?? ''), $identity['email'] ?? '');
            if (!$user) { $this->db->commit(); return self::INVALID; }
            $id = (int)$user['id_usuario'];
            $state = $this->query('SELECT * FROM password_recovery_state WHERE id_usuario = ?', [$id])->fetch(PDO::FETCH_ASSOC);
            $expires = $user['expiracion_token'] === null ? false : strtotime($user['expiracion_token'].' UTC');
            if (!$state || !$user['token_recuperacion'] || $expires === false || ($this->clock)() >= $expires
                || (int)$state['attempts'] >= 5 || !hash_equals($user['password_hash'], $state['password_snapshot'] ?? '')) {
                $this->db->commit(); return self::INVALID;
            }
            if (!hash_equals($user['token_recuperacion'], hash('sha256',$code))) {
                $this->query('UPDATE password_recovery_state SET attempts = attempts + 1 WHERE id_usuario = ?', [$id]);
                if ((int)$state['attempts'] === 4) $this->query('UPDATE usuario SET token_recuperacion = NULL, expiracion_token = NULL WHERE id_usuario = ?', [$id]);
                $this->db->commit(); return self::INVALID;
            }
            // A fresh salt even for the same password preserves hash-bound session revocation.
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $this->query('UPDATE usuario SET password_hash = ?, debe_cambiar_password = 0, token_recuperacion = NULL, expiracion_token = NULL WHERE id_usuario = ?', [$hash,$id]);
            $this->query('UPDATE password_recovery_state SET revision = revision + 1, attempts = 0, password_snapshot = NULL WHERE id_usuario = ?', [$id]);
            (new LogAuditoria($this->db))->record($id, 'Recuperar contraseña');
            $this->db->commit();
            return '';
        } catch (Throwable) {
            $this->rollback();
            return self::INVALID;
        }
    }
}
