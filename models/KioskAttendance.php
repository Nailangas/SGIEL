<?php
declare(strict_types=1);
require_once __DIR__ . '/Dni.php';
require_once __DIR__ . '/DirectorPolicy.php';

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

            return $this->executePunchForVolunteer($vol, $mysql);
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
        $this->db->beginTransaction();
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
            return $this->executePunchForVolunteer($vol, $mysql);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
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
                $this->db->commit();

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
                $this->db->commit();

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

            // Stabilize every linked actor row before the policy's first consistent read.
            // MySQL locks serialize operational deactivation/role changes with regularization.
            $actor = $this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ?'
                . ($mysql ? ' FOR UPDATE' : ''));
            $actor->execute([$directoraUserId]);
            $actor->fetchAll(PDO::FETCH_COLUMN);
            if (!(new DirectorPolicy($this->db))->isDirector($directoraUserId)) {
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
