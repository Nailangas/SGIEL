<?php
declare(strict_types=1);
require_once __DIR__ . '/Dni.php';
require_once __DIR__ . '/DirectorPolicy.php';
require_once __DIR__ . '/AdminAccessPolicy.php';

final class KioskAttendance
{
    public function __construct(private PDO $db, private ?Closure $clock = null) {}

    private function now(): DateTimeImmutable
    {
        return $this->clock ? ($this->clock)() : new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires'));
    }

    public function recordPunch(string $dni, string $pin): array
    {
        $pin = trim($pin);

        if (!Dni::valid($dni) || !preg_match('/^[0-9]{4}$/D', $pin)) {
            throw new InvalidArgumentException('DNI o PIN con formato inválido.');
        }

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            // 1. Fetch volunteer by DNI with lock
            $q = $this->db->prepare(
                'SELECT id_voluntario, id_usuario, nombre, apellido, pin_fichaje, activo
                 FROM personal_voluntario
                 WHERE dni = ?' . ($mysql ? ' FOR UPDATE' : '')
            );
            $q->execute([$dni]);
            $vol = $q->fetch(PDO::FETCH_ASSOC);

            if (!$vol || !(int)$vol['activo']) {
                throw new DomainException('Colaborador no encontrado o inactivo.');
            }

            if (!password_verify($pin, $vol['pin_fichaje'])) {
                throw new DomainException('Credenciales de fichaje incorrectas.');
            }

            $result = $this->executePunchForVolunteer($vol, $mysql);
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Verifica DNI + PIN sin registrar aún la jornada, devolviendo los datos de identidad y cuenta web asociada. */
    public function verifyIdentityForChallenge(string $dni, string $pin): array
    {
        $pin = trim($pin);
        if (!Dni::valid($dni) || !preg_match('/^[0-9]{4}$/D', $pin)) {
            throw new InvalidArgumentException('DNI o PIN con formato inválido.');
        }
        $q = $this->db->prepare(
            'SELECT p.id_voluntario, p.id_usuario, p.nombre, p.apellido, p.funcion_operativa, p.pin_fichaje, p.activo,
                    u.email, u.activo AS usuario_activo, u.password_hash, u.debe_cambiar_password, r.nombre_rol
             FROM personal_voluntario p
             LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
             LEFT JOIN rol r ON r.id_rol = u.id_rol
             WHERE p.dni = ?'
        );
        $q->execute([$dni]);
        $vol = $q->fetch(PDO::FETCH_ASSOC);
        if (!$vol || !(int)$vol['activo']) {
            throw new DomainException('Colaborador no encontrado o inactivo.');
        }
        if (!password_verify($pin, (string)$vol['pin_fichaje'])) {
            throw new DomainException('Credenciales de fichaje incorrectas.');
        }
        unset($vol['pin_fichaje']);
        return $vol;
    }

    /** Registra ENTRADA o SALIDA tras completar la verificación por correo en ventana acotada. */
    public function recordVerifiedPunch(int $idVoluntario): array
    {
        if ($idVoluntario <= 0) {
            throw new InvalidArgumentException('Identificador de colaborador inválido.');
        }
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
            $q = $this->db->prepare(
                'SELECT id_voluntario, id_usuario, nombre, apellido, activo
                 FROM personal_voluntario
                 WHERE id_voluntario = ?' . ($mysql ? ' FOR UPDATE' : '')
            );
            $q->execute([$idVoluntario]);
            $vol = $q->fetch(PDO::FETCH_ASSOC);
            if (!$vol || !(int)$vol['activo']) {
                throw new DomainException('Colaborador no encontrado o inactivo.');
            }
            $result = $this->executePunchForVolunteer($vol, $mysql);
            if ($ownsTransaction) $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function recordAuditEvent(?int $userId, string $accion, string $tabla, int $registroId, array $detalle): void
    {
        $audit = $this->db->prepare(
            'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $audit->execute([
            $userId,
            $accion,
            $tabla,
            $registroId,
            json_encode($detalle, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
    }

    private function ensureVerificationTable(): void
    {
        try {
            $this->db->query('SELECT 1 FROM fichaje_verificacion_token LIMIT 1');
            return;
        } catch (Throwable) {
        }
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
                throw new DomainException('Falta crear la tabla fichaje_verificacion_token en MySQL (migración 037).');
            }
            throw $e;
        }
    }

    /** Busca colaborador activo por DNI para envío o validación de código temporal (Flujo B). */
    public function findActiveVolunteerByDni(string $dni): array
    {
        if (!Dni::valid($dni)) {
            throw new InvalidArgumentException('El DNI debe contener exactamente 8 dígitos.');
        }
        $q = $this->db->prepare(
            'SELECT p.id_voluntario, p.id_usuario, p.nombre, p.apellido, p.funcion_operativa, p.activo,
                    u.email, u.activo AS usuario_activo, r.nombre_rol
             FROM personal_voluntario p
             LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
             LEFT JOIN rol r ON r.id_rol = u.id_rol
             WHERE p.dni = ?'
        );
        $q->execute([$dni]);
        $vol = $q->fetch(PDO::FETCH_ASSOC);
        if (!$vol || !(int)$vol['activo']) {
            throw new DomainException('Colaborador no encontrado o inactivo.');
        }
        return $vol;
    }

    /** Persiste un código temporal y token "Sí soy yo", invalidando los pendientes previos del colaborador. */
    public function createVerificationToken(int $idVoluntario, string $otpCode, string $magicToken, int $expiresAt, string $sourceMode = 'kiosk_otp', ?int $directorUserId = null): int
    {
        $this->ensureVerificationTable();
        $now = time();
        $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_voluntario = ? AND used_at IS NULL')
            ->execute([$now, $idVoluntario]);

        $stmt = $this->db->prepare(
            'INSERT INTO fichaje_verificacion_token (id_voluntario, otp_hash, magic_token_hash, source_mode, created_by_director, expires_at, attempts, used_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, NULL, ?)'
        );
        $stmt->execute([
            $idVoluntario,
            hash('sha256', $otpCode),
            hash('sha256', $magicToken),
            $sourceMode,
            $directorUserId,
            $expiresAt,
            $now,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function revokeVerificationToken(int $idToken, int $nowTs): void
    {
        $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_token = ? AND used_at IS NULL')
            ->execute([$nowTs, $idToken]);
    }

    public function markLatestTokenUsed(int $idVoluntario, int $nowTs): void
    {
        $this->ensureVerificationTable();
        $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_voluntario = ? AND used_at IS NULL')
            ->execute([$nowTs, $idVoluntario]);
    }

    /** Inspecciona un enlace "Sí, soy yo" sin consumirlo aún (para vista previa segura en GET). */
    public function inspectMagicToken(string $rawMagicToken, int $nowTs): ?array
    {
        if (preg_match('/\A[a-f0-9]{32,128}\z/', $rawMagicToken) !== 1) {
            return null;
        }
        $this->ensureVerificationTable();
        $q = $this->db->prepare(
            'SELECT t.id_token, t.id_voluntario, t.expires_at, t.used_at, t.source_mode,
                    p.nombre, p.apellido, p.activo, p.id_usuario
             FROM fichaje_verificacion_token t
             INNER JOIN personal_voluntario p ON p.id_voluntario = t.id_voluntario
             WHERE t.magic_token_hash = ?
             ORDER BY t.id_token DESC
             LIMIT 1'
        );
        $q->execute([hash('sha256', $rawMagicToken)]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row || $row['source_mode'] === 'email_code' || !(int)$row['activo'] || $row['used_at'] !== null || (int)$row['expires_at'] < $nowTs) {
            return null;
        }
        return $row;
    }

    /** Confirma el fichaje desde el celular ("Sí, soy yo") consumiendo el token de un solo uso. */
    public function confirmMobilePunch(string $rawMagicToken, int $nowTs): array
    {
        $row = $this->inspectMagicToken($rawMagicToken, $nowTs);
        if (!$row) {
            throw new DomainException('El enlace de confirmación expiró, ya fue utilizado o es inválido.');
        }
        $upd = $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_token = ? AND used_at IS NULL');
        $upd->execute([$nowTs, (int)$row['id_token']]);
        if ($upd->rowCount() !== 1) {
            throw new DomainException('Este enlace ya fue utilizado.');
        }
        $punch = $this->recordVerifiedPunch((int)$row['id_voluntario']);
        $this->recordAuditEvent(
            $row['id_usuario'] !== null ? (int)$row['id_usuario'] : null,
            'Fichaje Confirmado desde Celular',
            'personal_voluntario',
            (int)$row['id_voluntario'],
            ['tipo' => $punch['tipo'], 'origen' => 'si_soy_yo']
        );
        return ['volunteer' => $row, 'punch' => $punch];
    }

    public function temporalCodeMinutes(): int
    {
        if (!class_exists('ParametroSistema') && is_file(__DIR__ . '/ParametroSistema.php')) {
            require_once __DIR__ . '/ParametroSistema.php';
        }
        return class_exists('ParametroSistema') ? ParametroSistema::temporalCodeMinutes($this->db) : 10;
    }

    /** Valida un código QR temporal escaneado en la terminal (Variante 2) y registra el fichaje. */
    public function verifyAndConsumeQrToken(string $qrPayload, int $nowTs): array
    {
        $raw = trim($qrPayload);
        if (str_starts_with($raw, 'SGIEL-QR:')) {
            $raw = substr($raw, 9);
        }
        if (preg_match('/\A[a-f0-9]{24,128}\z/', $raw) !== 1) {
            throw new InvalidArgumentException('El código QR escaneado no tiene un formato válido.');
        }
        $this->ensureVerificationTable();
        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
            if (!$mysql) $this->db->exec('UPDATE fichaje_verificacion_token SET attempts = attempts WHERE 0');
            $q = $this->db->prepare(
                'SELECT t.id_token, t.id_voluntario, t.expires_at, t.used_at, t.source_mode,
                        p.activo, p.id_usuario
                 FROM fichaje_verificacion_token t
                 INNER JOIN personal_voluntario p ON p.id_voluntario = t.id_voluntario
                 WHERE t.magic_token_hash = ?
                 ORDER BY t.id_token DESC
                 LIMIT 1' . ($mysql ? ' FOR UPDATE' : '')
            );
            $q->execute([hash('sha256', $raw)]);
            $row = $q->fetch(PDO::FETCH_ASSOC);
            if (!$row || !(int)$row['activo'] || $row['used_at'] !== null) {
                throw new DomainException('Este QR temporal ya fue utilizado o no es válido.');
            }
            if ((int)$row['expires_at'] <= $nowTs) {
                $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_token = ?')
                    ->execute([$nowTs, (int)$row['id_token']]);
                $this->db->commit();
                throw new DomainException('El QR temporal venció. Solicitá uno nuevo o pedí respaldo a Dirección.');
            }
            $upd = $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_token = ? AND used_at IS NULL');
            $upd->execute([$nowTs, (int)$row['id_token']]);
            if ($upd->rowCount() !== 1) throw new DomainException('Este QR temporal ya fue utilizado.');
            $punch = $this->recordVerifiedPunch((int)$row['id_voluntario']);
            $this->recordAuditEvent(
                $row['id_usuario'] !== null ? (int)$row['id_usuario'] : null,
                'Fichaje con QR Temporal',
                'personal_voluntario',
                (int)$row['id_voluntario'],
                ['tipo' => $punch['tipo'], 'modo' => (string)$row['source_mode']]
            );
            $this->db->commit();
            return $punch;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Valida DNI + código aleatorio (Flujo B o respaldo de Dirección) y registra el fichaje. */
    public function verifyAndConsumeCodeByDni(string $dni, string $code, int $nowTs, int $maxAttempts = 5): array
    {
        $code = trim($code);
        if (!Dni::valid($dni) || preg_match('/\A[0-9]{6}\z/', $code) !== 1) {
            throw new InvalidArgumentException('Ingresá un DNI de 8 dígitos y un código de 6 dígitos.');
        }
        $this->ensureVerificationTable();
        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
            if (!$mysql) $this->db->exec('UPDATE fichaje_verificacion_token SET attempts = attempts WHERE 0');
            $vol = $this->findActiveVolunteerByDni($dni);
            $q = $this->db->prepare(
                'SELECT id_token, otp_hash, expires_at, attempts, source_mode
                 FROM fichaje_verificacion_token
                 WHERE id_voluntario = ? AND used_at IS NULL
                 ORDER BY id_token DESC
                 LIMIT 1' . ($mysql ? ' FOR UPDATE' : '')
            );
            $q->execute([(int)$vol['id_voluntario']]);
            $tokenRow = $q->fetch(PDO::FETCH_ASSOC);
            if (!$tokenRow) {
                throw new DomainException('No hay un código activo para ese DNI. Solicitá uno nuevo o consultá con Dirección.');
            }
            if ((int)$tokenRow['expires_at'] <= $nowTs) {
                $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_token = ?')
                    ->execute([$nowTs, (int)$tokenRow['id_token']]);
                $this->db->commit();
                throw new DomainException('El código venció. Solicitá un nuevo código para fichar.');
            }
            if (!hash_equals((string)$tokenRow['otp_hash'], hash('sha256', $code))) {
                $attempts = (int)$tokenRow['attempts'] + 1;
                if ($attempts >= $maxAttempts) {
                    $this->db->prepare('UPDATE fichaje_verificacion_token SET attempts = ?, used_at = ? WHERE id_token = ?')
                        ->execute([$attempts, $nowTs, (int)$tokenRow['id_token']]);
                    $this->db->commit();
                    throw new DomainException('Superaste el límite de intentos. Solicitá un nuevo código.');
                }
                $this->db->prepare('UPDATE fichaje_verificacion_token SET attempts = ? WHERE id_token = ?')
                    ->execute([$attempts, (int)$tokenRow['id_token']]);
                $left = $maxAttempts - $attempts;
                $this->db->commit();
                throw new DomainException("Código incorrecto. Intentos restantes: {$left}.");
            }
            $upd = $this->db->prepare('UPDATE fichaje_verificacion_token SET used_at = ? WHERE id_token = ? AND used_at IS NULL');
            $upd->execute([$nowTs, (int)$tokenRow['id_token']]);
            if ($upd->rowCount() !== 1) throw new DomainException('No hay un código activo para ese DNI. Solicitá uno nuevo o consultá con Dirección.');
            $punch = $this->recordVerifiedPunch((int)$vol['id_voluntario']);
            $this->recordAuditEvent(
                $vol['id_usuario'] !== null ? (int)$vol['id_usuario'] : null,
                'Fichaje con Codigo Temporal',
                'personal_voluntario',
                (int)$vol['id_voluntario'],
                ['tipo' => $punch['tipo'], 'modo' => (string)$tokenRow['source_mode']]
            );
            $this->db->commit();
            return $punch;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function executePunchForVolunteer(array $vol, bool $mysql): array
    {
        $now = $this->now();
            $today = $now->format('Y-m-d');
            $currentTime = $now->format('H:i:s');
            $idVol = (int)$vol['id_voluntario'];
            $actorUserId = $vol['id_usuario'] !== null ? (int)$vol['id_usuario'] : null;

            // 2. Check current open or existing jornada for today
            $qJornada = $this->db->prepare(
                'SELECT id_jornada, fecha, hora_entrada, hora_salida, estado_jornada
                 FROM jornada
                 WHERE id_voluntario = ? AND fecha = ?
                 ORDER BY id_jornada DESC LIMIT 1' . ($mysql ? ' FOR UPDATE' : '')
            );
            $qJornada->execute([$idVol, $today]);
            $jornada = $qJornada->fetch(PDO::FETCH_ASSOC);

            if ($jornada && in_array($jornada['estado_jornada'], ['Cerrada', 'Regularizada', 'Anulada'], true)) {
                throw new DomainException('Su jornada ya está cerrada.');
            }

            if (!$jornada) {
                // Register ENTRADA
                $ins = $this->db->prepare(
                    "INSERT INTO jornada (id_voluntario, fecha, hora_entrada, estado_jornada)
                     VALUES (?, ?, ?, 'Abierta')"
                );
                $ins->execute([$idVol, $today, $currentTime]);
                $idJornada = (int)$this->db->lastInsertId();
                $audit = $this->db->prepare(
                    'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $audit->execute([
                    $actorUserId,
                    'Fichaje Entrada',
                    'jornada',
                    $idJornada,
                    json_encode([
                        'id_voluntario' => $idVol,
                        'colaborador' => "{$vol['apellido']}, {$vol['nombre']}",
                        'fecha' => $today,
                        'hora_entrada' => $currentTime,
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ]);
                return [
                    'tipo' => 'ENTRADA',
                    'nombre' => "{$vol['apellido']}, {$vol['nombre']}",
                    'hora' => substr($currentTime, 0, 5),
                    'mensaje' => "¡Hola {$vol['nombre']}! Entrada registrada a las " . substr($currentTime, 0, 5) . " hs.",
                ];
            }

            if ($jornada['estado_jornada'] === 'Abierta') {
                // Register SALIDA
                $horaEntrada = new DateTimeImmutable("{$today} {$jornada['hora_entrada']}", $now->getTimezone());
                $horaSalida = $now;

                if ($horaSalida <= $horaEntrada) {
                    throw new DomainException('La hora de salida debe ser posterior a la hora de entrada.');
                }

                $diffSeconds = $horaSalida->getTimestamp() - $horaEntrada->getTimestamp();
                $horasTrabajadas = round($diffSeconds / 3600, 2);

                $upd = $this->db->prepare(
                    "UPDATE jornada
                     SET hora_salida = ?, horas_trabajadas = ?, estado_jornada = 'Cerrada'
                     WHERE id_jornada = ?"
                );
                $upd->execute([$currentTime, $horasTrabajadas, (int)$jornada['id_jornada']]);
                $audit = $this->db->prepare(
                    'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $audit->execute([
                    $actorUserId,
                    'Fichaje Salida',
                    'jornada',
                    (int)$jornada['id_jornada'],
                    json_encode([
                        'id_voluntario' => $idVol,
                        'colaborador' => "{$vol['apellido']}, {$vol['nombre']}",
                        'fecha' => $today,
                        'hora_entrada' => $jornada['hora_entrada'],
                        'hora_salida' => $currentTime,
                        'horas_trabajadas' => $horasTrabajadas,
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ]);
                return [
                    'tipo' => 'SALIDA',
                    'nombre' => "{$vol['apellido']}, {$vol['nombre']}",
                    'hora' => substr($currentTime, 0, 5),
                    'horas_trabajadas' => $horasTrabajadas,
                    'mensaje' => "¡Hasta luego {$vol['nombre']}! Salida registrada a las " . substr($currentTime, 0, 5) . " hs. Horas computadas: {$horasTrabajadas} hs.",
                ];
            }

            throw new DomainException('La jornada de hoy presenta un estado que requiere revisión directiva.');
    }

    public function listInconclusive(string $search = ''): array
    {
        $search = trim($search);
        $where = '';
        $params = [];
        if ($search !== '') {
            // Literal substring matching, consistent with the personal search's ESCAPE convention.
            $value = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $where = " AND (p.dni LIKE ? ESCAPE '!' OR p.nombre LIKE ? ESCAPE '!' OR p.apellido LIKE ? ESCAPE '!')";
            $params = [$value, $value, $value];
        }
        // Jornada has no historical assignment link. Current availability is not evidence of its shift.
        $q = $this->db->prepare(
            "SELECT j.id_jornada, j.fecha, j.hora_entrada, j.estado_jornada,
                    p.id_voluntario, p.nombre, p.apellido, p.dni, p.funcion_operativa,
                    NULL AS turno_asignado
             FROM jornada j
             JOIN personal_voluntario p ON p.id_voluntario = j.id_voluntario
             WHERE j.estado_jornada = 'Inconclusa'" . $where . "
             ORDER BY j.fecha DESC, j.hora_entrada ASC"
        );
        $q->execute($params);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function regularize(int $idJornada, ?string $horaSalida, string $justificacion, int $directoraUserId): void
    {
        $justificacion = trim($justificacion);
        if ($justificacion === '' || mb_strlen($justificacion) > 255) {
            throw new InvalidArgumentException('La justificación directiva es obligatoria y de hasta 255 caracteres.');
        }

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            // Stabilize the administrative account and linked personnel before policy reads.
            $account = $this->db->prepare('SELECT id_usuario FROM usuario WHERE id_usuario = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $account->execute([$directoraUserId]);
            $account->fetchAll(PDO::FETCH_COLUMN);
            $actor = $this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ?'
                . ($mysql ? ' FOR UPDATE' : ''));
            $actor->execute([$directoraUserId]);
            $actor->fetchAll(PDO::FETCH_COLUMN);
            if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($directoraUserId)) {
                throw new UnexpectedValueException('Solo la Directora activa puede regularizar jornadas.');
            }

            $q = $this->db->prepare(
                'SELECT id_jornada, id_voluntario, fecha, hora_entrada, estado_jornada
                 FROM jornada
                 WHERE id_jornada = ?' . ($mysql ? ' FOR UPDATE' : '')
            );
            $q->execute([$idJornada]);
            $j = $q->fetch(PDO::FETCH_ASSOC);

            if (!$j) {
                throw new OutOfBoundsException('Jornada no encontrada.');
            }
            if ($j['estado_jornada'] !== 'Inconclusa') {
                throw new DomainException('La jornada seleccionada no está en estado Inconclusa.');
            }

            if ($horaSalida === null || trim($horaSalida) === '') {
                // Anulación por error (horas = 0.00). Legacy schemas fall back to Regularizada.
                $estado = $this->supportsAnulada() ? 'Anulada' : 'Regularizada';
                $upd = $this->db->prepare(
                    "UPDATE jornada
                     SET hora_salida = NULL, horas_trabajadas = 0.00, estado_jornada = ?, justificacion_directora = ?
                     WHERE id_jornada = ?"
                );
                $upd->execute([$estado, $justificacion, $idJornada]);
                $horas = 0.00;
            } else {
                $horaSalida = trim($horaSalida);
                if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D', $horaSalida)) {
                    throw new InvalidArgumentException('Hora de salida con formato inválido.');
                }
                if (strlen($horaSalida) === 5) $horaSalida .= ':00';

                if ($horaSalida <= $j['hora_entrada']) {
                    throw new DomainException('La hora de salida real debe ser posterior a la hora de ingreso.');
                }

                $tEntrada = strtotime("{$j['fecha']} {$j['hora_entrada']}");
                $tSalida = strtotime("{$j['fecha']} {$horaSalida}");
                $horas = round(($tSalida - $tEntrada) / 3600, 2);

                $upd = $this->db->prepare(
                    "UPDATE jornada
                     SET hora_salida = ?, horas_trabajadas = ?, estado_jornada = 'Regularizada', justificacion_directora = ?
                     WHERE id_jornada = ?"
                );
                $upd->execute([$horaSalida, $horas, $justificacion, $idJornada]);
            }

            if ($this->hasJornadaAlertLink()) {
                $alert = $this->db->prepare(
                    "UPDATE alerta_sistema
                     SET leida = 1
                     WHERE tipo_alerta = 'Jornada Inconclusa' AND id_jornada = ? AND leida = 0"
                );
                $alert->execute([$idJornada]);
            }

            // Audit
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detail = json_encode([
                'id_voluntario' => $j['id_voluntario'],
                'fecha' => $j['fecha'],
                'hora_entrada' => $j['hora_entrada'],
                'hora_salida' => $horaSalida,
                'horas_computadas' => $horas,
                'justificacion' => $justificacion,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $audit->execute([
                $directoraUserId,
                'Regularizar Jornada',
                'jornada',
                $idJornada,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function supportsAnulada(): bool
    {
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') return true;
        $row = $this->db->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'jornada' AND COLUMN_NAME = 'estado_jornada'"
        )->fetch(PDO::FETCH_ASSOC);
        return is_array($row) && str_contains(strtolower((string)$row['COLUMN_TYPE']), "'anulada'");
    }

    private function hasJornadaAlertLink(): bool
    {
        try {
            $this->db->query('SELECT id_jornada FROM alerta_sistema WHERE 1 = 0');
            return true;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1054) return false;
            if (($e->errorInfo[1] ?? null) === 1146) return false;
            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                && (str_contains($e->getMessage(), 'no such column:')
                    || str_contains($e->getMessage(), 'no such table: alerta_sistema'))) return false;
            throw $e;
        }
    }
}
