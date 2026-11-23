<?php
declare(strict_types=1);

/** SQLite/MySQL domain persistence; production migration and MailTransport wiring remain separate.
 * send(recipient, code): void must throw on failure, like MailTransport::send.
 * Only that supplied callback receives the raw six-digit code; no body/exception is returned.
 * clock(): int returns Unix seconds. Production defaults to time(), tests inject a fake.
 */
final class PasswordRecovery
{
    private const NOTICE = 'Si los datos coinciden con una cuenta activa, recibirá un código en su correo';
    private const INVALID = 'El código ingresado es inválido o ha expirado';
    private Closure $clock;
    private Closure $send;
    private bool $mysql;
    private Closure $generate;

    /** generate(): int is a deterministic test seam; production uses unbiased random_int. */
    public function __construct(private PDO $db, ?callable $clock, callable $send, ?callable $generate = null)
    {
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $this->mysql = $driver === 'mysql';
        if (!in_array($driver, ['sqlite', 'mysql'], true)) {
            throw new LogicException('Recovery persistence is not available for this driver.');
        }
        $this->clock = $clock === null ? static fn(): int => time() : Closure::fromCallable($clock);
        $this->send = Closure::fromCallable($send);
        $this->generate = $generate === null ? static fn(): int => random_int(0, 999999) : Closure::fromCallable($generate);
    }

    private function query(string $sql, array $params = []): PDOStatement
    {
        $q = $this->db->prepare($sql);
        $q->execute($params);
        return $q;
    }

    private function begin(): void
    {
        // MySQL rereads eligibility after locks, not an earlier repeatable-read snapshot.
        if ($this->mysql) $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->db->beginTransaction();
        if (!$this->mysql) $this->db->exec('UPDATE usuario SET activo = activo WHERE 1 = 0');
    }

    private function rollback(): void
    {
        if ($this->db->inTransaction()) $this->db->rollBack();
    }

    private function dni(string $dni): string
    {
        // No normalizeDni helper exists in the current contracts; Dni is authoritative.
        return Dni::valid($dni) ? Dni::validate($dni) : '';
    }

    private function account(string $dni, string $email): ?array
    {
        if ($dni === '') return null;
        $id = $this->query('SELECT id_usuario FROM personal_voluntario WHERE dni = ? AND activo = 1', [$dni])->fetchColumn();
        if ($id === false || !$id) return null;
        // All paths: quota(account -> IP, request only) -> user -> personnel -> state.
        // Never acquire quota locks during activation/consume (no reverse edge).
        if ($this->mysql) {
            $this->query('SELECT id_usuario FROM usuario WHERE id_usuario = ? FOR UPDATE', [$id])->fetchColumn();
            $person = $this->query('SELECT id_usuario, dni, activo FROM personal_voluntario WHERE id_usuario = ? ORDER BY id_voluntario FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if (!$person || $person['dni'] !== $dni || (int)$person['activo'] !== 1) return null;
        }
        // Reuse login's canonical role mapping, including its existing aliases.
        $user = (new Usuario($this->db))->byId((int)$id);
        return $user && (int)$user['activo'] === 1 && $user['role'] !== null && ($email === '' || $user['email'] === $email) ? $user : null;
    }

    private function quota(string $scope, string $key): void
    {
        if (!$this->mysql) return; // SQLite has already reserved its single writer.
        // Durable absent-key mutex: no broad IGNORE; unrelated constraints must fail.
        $this->query('INSERT INTO password_recovery_quota(scope, quota_key) VALUES (?,?) ON DUPLICATE KEY UPDATE quota_key = password_recovery_quota.quota_key', [$scope,$key]);
        $this->query('SELECT quota_key FROM password_recovery_quota WHERE scope = ? AND quota_key = ? FOR UPDATE', [$scope,$key])->fetchColumn();
    }

    private function expiry(mixed $value): int|false
    {
        if ($value === null) return false;
        // Accept SQLite INTEGER epoch storage as well as the existing UTC DATETIME.
        if (is_int($value) || (is_string($value) && ctype_digit($value))) return (int)$value;
        if (!is_string($value)) return false;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
        return $date && $date->format('Y-m-d H:i:s') === $value ? $date->getTimestamp() : false;
    }

    /** Compatibility API: historical callers retain the exact uniform notice. */
    public function request(#[SensitiveParameter] string $dni, #[SensitiveParameter] string $email = '', string $ip = ''): string
    {
        $this->requestWithConfirmation($dni, $email, $ip);
        return self::NOTICE;
    }

    /** null = unconfirmed; otherwise ONLY an already-masked registered address.
     * A successful transport return plus committed activation is required; not inbox receipt.
     * Sliding-window admitted requests include invalid identities. No raw email/OTP escapes.
     */
    public function requestWithConfirmation(#[SensitiveParameter] string $dni, #[SensitiveParameter] string $email = '', string $ip = ''): ?string
    {
        if ($this->db->inTransaction()) return null;
        try {
            $normalized = $this->dni($dni);
            // Never key quotas on supplied email: changing it cannot evade the account limit.
            $accountKey = hash('sha256', 'dni:'.($normalized !== '' ? $normalized : trim($dni)));
            $ipKey = hash('sha256', 'ip:'.(filter_var($ip, FILTER_VALIDATE_IP) !== false ? inet_ntop(inet_pton($ip)) : $ip));
            $this->begin();
            $now = ($this->clock)();
            $this->quota('a', $accountKey);
            $this->quota('i', $ipKey);
            $user = $this->account($normalized, $email);
            // Separate counts are essential: neither the sum nor their intersection is the quota.
            $accountCount = $this->query('SELECT COUNT(*) FROM password_recovery_request WHERE requested_at > ? AND account_key = ?', [$now - 900, $accountKey])->fetchColumn();
            $ipCount = $this->query('SELECT COUNT(*) FROM password_recovery_request WHERE requested_at > ? AND ip_key = ?', [$now - 900, $ipKey])->fetchColumn();
            if ((int)$accountCount >= 3 || (int)$ipCount >= 3) { $this->db->commit(); return null; }
            $this->query('INSERT INTO password_recovery_request(account_key, ip_key, requested_at) VALUES (?,?,?)', [$accountKey, $ipKey, $now]);
            if (!$user) { $this->db->commit(); return null; }
            $id = (int)$user['id_usuario'];
            $this->query('INSERT INTO password_recovery_state(id_usuario) SELECT ? WHERE NOT EXISTS (SELECT 1 FROM password_recovery_state WHERE id_usuario = ?)', [$id,$id]);
            $this->query('UPDATE password_recovery_state SET revision = revision + 1 WHERE id_usuario = ?', [$id]);
            $revision = (int)$this->query('SELECT revision FROM password_recovery_state WHERE id_usuario = ?', [$id])->fetchColumn();
            $this->db->commit();

            // Staged in memory only. SMTP cannot be atomic with a database commit: delivery
            // may succeed but activation lose its CAS. Never promise distributed atomicity.
            $number = ($this->generate)();
            if (!is_int($number) || $number < 0 || $number > 999999) throw new LogicException('Invalid recovery generator.');
            $code = sprintf('%06d', $number);
            // Match the transport's ASCII email validation before slicing: no UTF-8 split,
            // missing separator or invalid address can reach a public confirmation.
            if (filter_var($user['email'], FILTER_VALIDATE_EMAIL) === false) throw new LogicException('Invalid recovery recipient.');
            $separator = strrpos($user['email'], '@');
            $masked = substr($user['email'], 0, min(2, $separator)).'***'.substr($user['email'], $separator);
            ($this->send)($user['email'], $code);
            $this->begin();
            $activated = false;
            $current = $this->account($normalized, $email);
            $state = $this->query('SELECT revision FROM password_recovery_state WHERE id_usuario = ?', [$id])->fetchColumn();
            if ($current && (int)$current['id_usuario'] === $id && $current['email'] === $user['email'] && (int)$state === $revision
                && hash_equals($user['password_hash'], $current['password_hash']) && ($this->clock)() < $now + 900) {
                $this->query('UPDATE usuario SET token_recuperacion = ?, expiracion_token = ? WHERE id_usuario = ?', [hash('sha256',$code), gmdate('Y-m-d H:i:s',$now+900), $id]);
                $this->query('UPDATE password_recovery_state SET password_snapshot = ?, attempts = 0 WHERE id_usuario = ? AND revision = ?', [$user['password_hash'],$id,$revision]);
                $activated = true;
            }
            $this->db->commit();
            if ($activated) return $masked;
        } catch (Throwable) {
            $this->rollback(); // Includes sanitized transport failures; never log provider errors.
        }
        return null;
    }

    /** identity = ['dni'=>string,'email'?:string]; empty result means success, never login. */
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
            $expires = $this->expiry($user['expiracion_token']);
            if (!$state || !$user['token_recuperacion'] || $expires === false || ($this->clock)() >= $expires
                || (int)$state['attempts'] >= 5 || !hash_equals($user['password_hash'], $state['password_snapshot'] ?? '')) {
                $this->db->commit(); return self::INVALID;
            }
            if (preg_match('/\A[0-9]{6}\z/', $code) !== 1 || !hash_equals($user['token_recuperacion'], hash('sha256',$code))) {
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
