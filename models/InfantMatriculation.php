<?php
declare(strict_types=1);
require_once __DIR__ . '/InfantBirthDate.php';
require_once __DIR__ . '/Dni.php';
require_once __DIR__ . '/AdminAccessPolicy.php';

final class InfantMatriculation
{
    public function __construct(private PDO $db) {}

    public function matriculate(int $idInfante, int $idEspacio, int $cicloLectivo, int $directoraUserId): int
    {
        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            // 1. Lock and verify infant
            $qInf = $this->db->prepare('SELECT id_infante, nombre, apellido, dni, estado_expediente FROM infante WHERE id_infante = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $qInf->execute([$idInfante]);
            $inf = $qInf->fetch(PDO::FETCH_ASSOC);

            if (!$inf) {
                throw new OutOfBoundsException('Infante no encontrado.');
            }

            // 2. Lock and verify space availability
            $qEsp = $this->db->prepare('SELECT id_espacio, nombre_espacio, cupo_maximo, cupo_disponible FROM espacio_formativo WHERE id_espacio = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $qEsp->execute([$idEspacio]);
            $esp = $qEsp->fetch(PDO::FETCH_ASSOC);

            if (!$esp) {
                throw new OutOfBoundsException('Salita no encontrada.');
            }

            if ((int)$esp['cupo_disponible'] < 1) {
                throw new DomainException('Sin cupo disponible en la salita seleccionada. Derive al postulante a la lista de espera (CU-22).');
            }

            $reservations = new VacancyReservations($this->db);
            $offers = $reservations->offers($idEspacio);
            $ownOffer = false;
            foreach ($offers as $offer) {
                if ((int)$offer['id_infante'] === $idInfante) { $ownOffer = true; break; }
            }
            if (!$ownOffer && $reservations->unreserved((int)$esp['cupo_disponible'], $offers) < 1) {
                throw new DomainException('Sin cupo disponible en la salita seleccionada. Derive al postulante a la lista de espera (CU-22).');
            }

            // 3. Prevent duplicate active matricula in same school year
            $qDup = $this->db->prepare(
                "SELECT COUNT(*) FROM matricula
                 WHERE id_infante = ? AND ciclo_lectivo = ? AND estado_matricula = 'Vigente'" . ($mysql ? ' FOR UPDATE' : '')
            );
            $qDup->execute([$idInfante, $cicloLectivo]);
            if ((int)$qDup->fetchColumn() > 0) {
                throw new DomainException("El infante ya posee una matrícula activa vigente para el ciclo lectivo {$cicloLectivo}.");
            }

            $idMatricula = $this->insertEnrollment($idInfante, $idEspacio, $cicloLectivo, date('Y-m-d'), $offers);

            // 8. Audit log
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detail = json_encode([
                'infante' => "{$inf['apellido']}, {$inf['nombre']} (DNI {$inf['dni']})",
                'salita' => $esp['nombre_espacio'],
                'ciclo_lectivo' => $cicloLectivo,
                'cupo_restante' => (int)$esp['cupo_disponible'] - 1,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $audit->execute([
                $directoraUserId,
                'Matricular Infante',
                'matricula',
                $idMatricula,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            return $idMatricula;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Caller owns transaction, locks, eligibility/capacity validation and audit. Never commits. */
    public function createInTransaction(int $infant, int $space, int $cycle, string $date, array $offers, int $batchActor): int
    {
        if (!$this->db->inTransaction()) throw new LogicException('Se requiere una transacción activa.');
        $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? ' FOR UPDATE' : '';
        $q=$this->db->prepare('SELECT id_usuario FROM usuario WHERE id_usuario=?' . $lock);
        $q->execute([$batchActor]); $q->fetchAll();
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($batchActor)) throw new UnexpectedValueException('Acceso denegado.');
        return $this->insertEnrollment($infant,$space,$cycle,$date,$offers);
    }

    /** Legacy public matriculate keeps its existing caller-controlled policy. */
    private function insertEnrollment(int $infant, int $space, int $cycle, string $date, array $offers): int
    {
        if (!$this->db->inTransaction()) throw new LogicException('Se requiere una transacción activa.');
        $q = $this->db->prepare("INSERT INTO matricula (id_infante,id_espacio,ciclo_lectivo,fecha_alta,estado_matricula) VALUES (?,?,?,?,'Vigente')");
        $q->execute([$infant,$space,$cycle,$date]);
        $id = (int)$this->db->lastInsertId();
        $this->db->prepare('UPDATE espacio_formativo SET cupo_disponible=cupo_disponible-1 WHERE id_espacio=?')->execute([$space]);
        $this->db->prepare("UPDATE infante SET estado_expediente='Activo' WHERE id_infante=?")->execute([$infant]);
        (new VacancyReservations($this->db))->claim($offers,$infant);
        return $id;
    }

    public function registerAndEnroll(array $infant, array $tutor, ?int $idEspacio, int $cicloLectivo, int $directoraUserId): array
    {
        InfantBirthDate::validate($infant['fecha_nacimiento'] ?? null);
        $dniInfante = Dni::validate($infant['dni'] ?? null);
        if (empty($tutor['id_tutor'])) {
            Dni::validate($tutor['dni'] ?? null);
        }
        $school = trim((string)($infant['escuela_contra_turno'] ?? ''));
        if (mb_strlen($school) > 100) {
            throw new DomainException('La escuela contraturno no puede superar los 100 caracteres.');
        }
        $school = $school === '' ? null : $school;
        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            // 1. Resolve or create Tutor
            $idTutor = !empty($tutor['id_tutor']) ? (int)$tutor['id_tutor'] : null;
            if ($idTutor) {
                $qTut = $this->db->prepare('SELECT id_tutor FROM tutor_responsable WHERE id_tutor = ?');
                $qTut->execute([$idTutor]);
                if (!$qTut->fetchColumn()) {
                    throw new DomainException('El tutor seleccionado ya no existe. Seleccione otro o registre uno nuevo.');
                }
            }
            if (!$idTutor && !empty($tutor['dni'])) {
                $dniTutor = Dni::validate($tutor['dni']);
                $qTut = $this->db->prepare('SELECT id_tutor FROM tutor_responsable WHERE dni = ?' . ($mysql ? ' FOR UPDATE' : ''));
                $qTut->execute([$dniTutor]);
                $idTutor = (int)($qTut->fetchColumn() ?: 0);
                if (!$idTutor) {
                    try {
                        $tutor = TutorRegistry::validate($tutor);
                    } catch (InvalidArgumentException $e) {
                        throw new DomainException('Para crear un tutor, complete DNI de 8 dígitos, nombre, apellido, parentesco, teléfono WhatsApp válido y domicilio (máximos: 80, 80, 40, 25 y 150 caracteres).');
                    }
                    $tutorEmail = trim((string)($tutor['email'] ?? ''));
                    if ($tutorEmail !== '' && filter_var($tutorEmail, FILTER_VALIDATE_EMAIL) === false) {
                        throw new DomainException('El correo electrónico del tutor no tiene un formato válido.');
                    }
                    try {
                        $insTut = $this->db->prepare(
                            'INSERT INTO tutor_responsable (dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio, email)
                             VALUES (?, ?, ?, ?, ?, ?, ?)'
                        );
                        $insTut->execute([
                            $dniTutor,
                            trim((string)($tutor['nombre'] ?? '')),
                            trim((string)($tutor['apellido'] ?? '')),
                            trim((string)($tutor['parentesco'] ?? 'Madre')),
                            trim((string)($tutor['telefono_whatsapp'] ?? '')),
                            trim((string)($tutor['domicilio_barrio'] ?? 'Barrio A-4')),
                            $tutorEmail !== '' ? $tutorEmail : null,
                        ]);
                    } catch (PDOException) {
                        $insTut = $this->db->prepare(
                            'INSERT INTO tutor_responsable (dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio)
                             VALUES (?, ?, ?, ?, ?, ?)'
                        );
                        $insTut->execute([
                            $dniTutor,
                            trim((string)($tutor['nombre'] ?? '')),
                            trim((string)($tutor['apellido'] ?? '')),
                            trim((string)($tutor['parentesco'] ?? 'Madre')),
                            trim((string)($tutor['telefono_whatsapp'] ?? '')),
                            trim((string)($tutor['domicilio_barrio'] ?? 'Barrio A-4')),
                        ]);
                    }
                    $idTutor = (int)$this->db->lastInsertId();
                }
            }

            if (!$idTutor) {
                throw new DomainException('Debe seleccionar o registrar un tutor responsable válido.');
            }

            // 2. Resolve or create Infante
            $qInf = $this->db->prepare('SELECT id_infante FROM infante WHERE dni = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $qInf->execute([$dniInfante]);
            $existingInf = (int)($qInf->fetchColumn() ?: 0);
            if ($existingInf) {
                throw new DomainException("Ya existe un infante registrado con el DNI {$dniInfante}.");
            }

            $insInf = $this->db->prepare(
                "INSERT INTO infante (id_tutor, dni, nombre, apellido, fecha_nacimiento, escuela_contra_turno, estado_expediente)
                 VALUES (?, ?, ?, ?, ?, ?, 'Activo')"
            );
            $insInf->execute([
                $idTutor,
                $dniInfante,
                trim((string)$infant['nombre']),
                trim((string)$infant['apellido']),
                $infant['fecha_nacimiento'],
                $school,
            ]);
            $idInfante = (int)$this->db->lastInsertId();

            // 3. Create initial Ficha Médica
            $insFicha = $this->db->prepare(
                'INSERT INTO ficha_medica (id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, ultima_actualizacion)
                 VALUES (?, \'O\', \'+\', 0, 0, 0, ?)'
            );
            $insFicha->execute([$idInfante, date('Y-m-d')]);

            // 4. Enroll if space was selected
            $idMatricula = null;
            if ($idEspacio) {
                $qEsp = $this->db->prepare('SELECT id_espacio, nombre_espacio, cupo_maximo, cupo_disponible FROM espacio_formativo WHERE id_espacio = ?' . ($mysql ? ' FOR UPDATE' : ''));
                $qEsp->execute([$idEspacio]);
                $esp = $qEsp->fetch(PDO::FETCH_ASSOC);

                if (!$esp) {
                    throw new OutOfBoundsException('Salita no encontrada.');
                }
                if ((int)$esp['cupo_disponible'] < 1) {
                    throw new DomainException('Sin cupo disponible en la salita seleccionada. Derive al postulante a la lista de espera (CU-22).');
                }

                $today = date('Y-m-d');
                $insMat = $this->db->prepare(
                    "INSERT INTO matricula (id_infante, id_espacio, ciclo_lectivo, fecha_alta, estado_matricula)
                     VALUES (?, ?, ?, ?, 'Vigente')"
                );
                $insMat->execute([$idInfante, $idEspacio, $cicloLectivo, $today]);
                $idMatricula = (int)$this->db->lastInsertId();

                $this->db->prepare('UPDATE espacio_formativo SET cupo_disponible = cupo_disponible - 1 WHERE id_espacio = ?')->execute([$idEspacio]);
            }

            // 5. Audit
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detail = json_encode([
                'infante' => "{$infant['apellido']}, {$infant['nombre']} (DNI {$dniInfante})",
                'id_tutor' => $idTutor,
                'id_espacio' => $idEspacio,
                'ciclo_lectivo' => $cicloLectivo,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $audit->execute([
                $directoraUserId,
                'Alta Integral Infante',
                'infante',
                $idInfante,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            return ['id_infante' => $idInfante, 'id_matricula' => $idMatricula];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function dossier(int $idInfante, int $actor = 0, string $webRole = ''): ?array
    {
        $hasEmail = false;
        try {
            $this->db->query('SELECT email FROM tutor_responsable WHERE 1 = 0');
            $hasEmail = true;
        } catch (Throwable) {
            // Column optional in legacy test fixtures.
        }
        $emailCol = $hasEmail ? ', t.email AS tutor_email' : '';
        $q = $this->db->prepare(
            "SELECT i.id_infante, i.dni, i.nombre, i.apellido, i.fecha_nacimiento, i.escuela_contra_turno, i.estado_expediente,
                    t.id_tutor, t.dni AS tutor_dni, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido,
                    t.parentesco AS tutor_parentesco, t.telefono_whatsapp AS tutor_telefono, t.domicilio_barrio AS tutor_domicilio$emailCol
             FROM infante i
             LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
             WHERE i.id_infante = ?"
        );
        $q->execute([$idInfante]);
        $row = $q->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        try {
            $qExt = $this->db->prepare('SELECT autorizados_retiro, fecha_baja, motivo_baja FROM infante WHERE id_infante = ?');
            $qExt->execute([$idInfante]);
            $ext = $qExt->fetch(PDO::FETCH_ASSOC);
            if ($ext) {
                $row['autorizados_retiro'] = $ext['autorizados_retiro'] ?? null;
                $row['fecha_baja'] = $ext['fecha_baja'] ?? null;
                $row['motivo_baja'] = $ext['motivo_baja'] ?? null;
            }
        } catch (Throwable) {
            // Optional extended columns may be absent in minimal test fixtures.
        }

        // Calculate age
        $today = new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires'));
        $fn = new DateTimeImmutable($row['fecha_nacimiento']);
        $row['edad'] = $today->diff($fn)->y;

        // Fetch active matricula
        $qMat = $this->db->prepare(
            "SELECT m.id_matricula, m.ciclo_lectivo, m.fecha_alta, m.estado_matricula,
                    e.id_espacio, e.nombre_espacio, e.cupo_maximo, e.cupo_disponible
             FROM matricula m
             JOIN espacio_formativo e ON e.id_espacio = m.id_espacio
             WHERE m.id_infante = ? AND m.estado_matricula = 'Vigente'
             ORDER BY m.id_matricula DESC LIMIT 1"
        );
        $qMat->execute([$idInfante]);
        $row['matricula'] = $qMat->fetch(PDO::FETCH_ASSOC) ?: null;

        // If matriculated, check which auxiliary is in charge today (CU-12 Custodia)
        $row['custodia_hoy'] = null;
        if ($row['matricula']) {
            $qCustodia = $this->db->prepare(
                "SELECT s.turno, p.nombre AS aux_nombre, p.apellido AS aux_apellido, p.telefono_whatsapp AS aux_telefono
                 FROM asignacion_sala_turno s
                 JOIN auxiliar_sala a ON a.id_auxiliar = s.id_auxiliar
                 JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
                 WHERE s.id_espacio = ? AND s.fecha_asignacion = ? AND s.estado_cobertura = 'Activa'
                 ORDER BY s.turno ASC"
            );
            $qCustodia->execute([(int)$row['matricula']['id_espacio'], $today->format('Y-m-d')]);
            $row['custodia_hoy'] = $qCustodia->fetchAll(PDO::FETCH_ASSOC);
        }

        // Select the role-specific projection before reading any clinical fields.
        // Generic web administration is not an operational clinical permission.
        $row['clinica'] = ['nivel' => 'ninguno'];
        if ($actor <= 0 || !in_array($webRole, ['SuperAdmin', 'Personal Pedagogico'], true)) return $row;
        try {
            $full = (new DirectorPolicy($this->db))->isDirector($actor);
            $preventive = false;
            if (!$full && $webRole === 'Personal Pedagogico') {
                $qAux = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Auxiliar de Sala' AND activo = 1");
                $qAux->execute([$actor]);
                $preventive = (bool)$qAux->fetchColumn();
            }
            if (!$full && !$preventive) return $row;

            $fields = $full
                ? 'id_ficha, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, seguimiento_escuela45, ultima_actualizacion'
                : 'id_ficha';
            $qFicha = $this->db->prepare('SELECT ' . $fields . ' FROM ficha_medica WHERE id_infante = ?');
            $qFicha->execute([$idInfante]);
            $ficha = $qFicha->fetch(PDO::FETCH_ASSOC) ?: null;
            $clinical = ['nivel' => $full ? 'completo' : 'preventivo'];
            if ($full) $clinical['ficha'] = $ficha;
            $clinical['alergias'] = [];
            $clinical['alertas'] = [];
            if ($ficha) {
                // Canonical persisted columns and public aliases used by MedicalRecord.
                $qAllergy = $this->db->prepare(
                    'SELECT alergeno AS alergeno_prohibido, severidad AS nivel_gravedad,
                            menu_sustituto_indicado AS dieta_sustituta' . ($full ? ', activa' : '') . '
                     FROM alergia_infante WHERE id_ficha = ?' . ($full ? '' : ' AND activa = 1') . ' ORDER BY id_alergia ASC'
                );
                $qAllergy->execute([(int)$ficha['id_ficha']]);
                $clinical['alergias'] = $qAllergy->fetchAll(PDO::FETCH_ASSOC);
                // Only the existing explicit vaccine-alert link identifies an infant alert.
                // Read neither the general free-text message nor resolved/unlinked alerts.
                try {
                    $qAlerts = $this->db->prepare("SELECT a.tipo_alerta FROM vacuna_infante v
                        JOIN alerta_sistema a ON a.id_alerta = v.id_alerta_pendiente
                        WHERE v.id_ficha = ? AND v.estado_vacunacion = 'Pendiente'
                          AND a.tipo_alerta = 'Dosis Pendiente' AND a.leida = 0 ORDER BY v.id_vacuna ASC");
                    $qAlerts->execute([(int)$ficha['id_ficha']]);
                    $clinical['alertas'] = $qAlerts->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    // Only this optional table's SELECT denial may degrade independently.
                    $alertPermissionDenied = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                        && (string)($e->errorInfo[0] ?? '') === '42000'
                        && (int)($e->errorInfo[1] ?? 0) === 1142
                        && preg_match('/^SELECT command denied to user .+ for table [\'`"]alerta_sistema[\'`"]$/i', (string)($e->errorInfo[2] ?? '')) === 1;
                    if (!$alertPermissionDenied) throw $e;
                    error_log('SGIEL: dossier alert summary unavailable (SELECT permission denied on alerta_sistema).');
                    $clinical['alertas_no_disponibles'] = true;
                }
                if ($full) {
                    foreach ([
                        'vacunas' => 'SELECT nombre_vacuna, dosis, estado_vacunacion, fecha_aplicacion, lote, centro_salud_efector FROM vacuna_infante WHERE id_ficha = ? ORDER BY id_vacuna ASC',
                        'aptos' => 'SELECT profesional_firmante, matricula_profesional, fecha_emision, fecha_vencimiento, observaciones FROM apto_fisico WHERE id_ficha = ? ORDER BY id_apto DESC',
                        'cardio' => 'SELECT fecha_estudio, cardiologo_firmante, matricula_profesional, resultado_diagnostico, indicaciones_cuidado FROM estudio_cardiograma WHERE id_ficha = ? ORDER BY id_cardiograma DESC',
                    ] as $key => $sql) {
                        $qClinical = $this->db->prepare($sql);
                        $qClinical->execute([(int)$ficha['id_ficha']]);
                        $clinical[$key] = $qClinical->fetchAll(PDO::FETCH_ASSOC);
                    }
                }
            }
            // Publish only after all required reads succeed; optional alert denial is explicit.
            $row['clinica'] = $clinical;
        } catch (PDOException $e) {
            // An older/incomplete schema cannot silently produce a healthy/empty summary.
            $state = (string)($e->errorInfo[0] ?? $e->getCode());
            $missingSchema = in_array($state, ['42S02', '42S22'], true)
                || ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                    && (str_contains($e->getMessage(), 'no such column:') || str_contains($e->getMessage(), 'no such table:')));
            if (!$missingSchema) throw $e;
            $row['clinica'] = ['nivel' => 'no_disponible'];
        }
        return $row;
    }
}
