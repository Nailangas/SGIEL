<?php
declare(strict_types=1);

require_once __DIR__ . '/DirectorPolicy.php';

final class MedicalRecord
{
    public const NIVELES_ALERGIA = [
        'Leve',
        'Moderada',
        'Severa',
        'Severa Anafilaxia',
    ];

    public const RESULTADOS_CARDIO = [
        'Normal',
        'Requiere Seguimiento',
        'Patologia Detectada',
    ];

    public function __construct(private PDO $db) {}

    /** Select the public read boundary before loading any clinical fields. */
    public function getPublicRecord(int $idInfante, int $actor, string $webRole): ?array
    {
        if ($actor <= 0 || !in_array($webRole, ['SuperAdmin', 'Personal Pedagogico'], true)) {
            throw new DomainException('Acceso denegado.');
        }
        if ((new DirectorPolicy($this->db))->isDirector($actor)) {
            return $this->getFullRecord($idInfante);
        }
        if ($webRole !== 'Personal Pedagogico') {
            throw new DomainException('Acceso denegado.');
        }
        $q = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Auxiliar de Sala' AND activo = 1");
        $q->execute([$actor]);
        if (!$q->fetchColumn()) throw new DomainException('Acceso denegado.');

        // Reuse the established preventive projection, including explicit alert links
        // and its missing-schema/optional-alert handling. Never call getFullRecord here.
        require_once __DIR__ . '/InfantMatriculation.php';
        $dossier = (new InfantMatriculation($this->db))->dossier($idInfante, $actor, $webRole);
        if (!$dossier) return null;
        if (($dossier['clinica']['nivel'] ?? '') !== 'preventivo') {
            throw new DomainException('Acceso denegado.');
        }
        return [
            'preventivo' => true,
            'infante' => ['nombre' => $dossier['nombre'], 'apellido' => $dossier['apellido']],
            'alergias' => $dossier['clinica']['alergias'],
            'alertas' => $dossier['clinica']['alertas'],
            'alertas_no_disponibles' => $dossier['clinica']['alertas_no_disponibles'] ?? false,
        ];
    }

    public function getFullRecord(int $idInfante): ?array
    {
        $qInf = $this->db->prepare('SELECT id_infante, dni, nombre, apellido FROM infante WHERE id_infante = ?');
        $qInf->execute([$idInfante]);
        $inf = $qInf->fetch(PDO::FETCH_ASSOC);
        if (!$inf) return null;

        // Ficha básica
        $qFicha = $this->db->prepare('SELECT * FROM ficha_medica WHERE id_infante = ?');
        $qFicha->execute([$idInfante]);
        $ficha = $qFicha->fetch(PDO::FETCH_ASSOC) ?: null;

        $vacunas = [];
        $alergias = [];
        $aptos = [];
        $cardio = [];

        if ($ficha) {
            $idFicha = (int)$ficha['id_ficha'];

            $qVac = $this->db->prepare('SELECT * FROM vacuna_infante WHERE id_ficha = ? ORDER BY id_vacuna ASC');
            $qVac->execute([$idFicha]);
            $vacunas = $qVac->fetchAll(PDO::FETCH_ASSOC);
            foreach ($vacunas as &$v) {
                if (isset($v['estado_vacunacion']) && !isset($v['estado_dosis'])) {
                    $v['estado_dosis'] = $v['estado_vacunacion'];
                } elseif (isset($v['estado_dosis']) && !isset($v['estado_vacunacion'])) {
                    $v['estado_vacunacion'] = $v['estado_dosis'];
                }
                if (isset($v['centro_salud_efector']) && !isset($v['centro_salud'])) {
                    $v['centro_salud'] = $v['centro_salud_efector'];
                }
            }
            unset($v);

            $qAle = $this->db->prepare(
                'SELECT id_alergia, id_ficha,
                        alergeno, severidad, menu_sustituto_indicado, activa,
                        alergeno AS alergeno_prohibido,
                        severidad AS nivel_gravedad,
                        menu_sustituto_indicado AS dieta_sustituta
                 FROM alergia_infante
                 WHERE id_ficha = ?
                 ORDER BY id_alergia ASC'
            );
            $qAle->execute([$idFicha]);
            $alergias = $qAle->fetchAll(PDO::FETCH_ASSOC);

            $qApto = $this->db->prepare('SELECT * FROM apto_fisico WHERE id_ficha = ? ORDER BY id_apto DESC');
            $qApto->execute([$idFicha]);
            $aptos = $qApto->fetchAll(PDO::FETCH_ASSOC);

            $qCar = $this->db->prepare('SELECT * FROM estudio_cardiograma WHERE id_ficha = ? ORDER BY id_cardiograma DESC');
            $qCar->execute([$idFicha]);
            $cardio = $qCar->fetchAll(PDO::FETCH_ASSOC);
        }

        return [
            'infante' => $inf,
            'ficha' => $ficha,
            'vacunas' => $vacunas,
            'alergias' => $alergias,
            'aptos' => $aptos,
            'cardio' => $cardio,
        ];
    }

    public function saveBasic(int $idInfante, array $data, int $userId): int
    {
        foreach (['grupo_sanguineo', 'factor_rh', 'peso_kg', 'talla_cm', 'derivacion_caps23', 'seguimiento_escuela45'] as $field) {
            if (isset($data[$field]) && !is_scalar($data[$field])) {
                throw new InvalidArgumentException('Datos clínicos básicos inválidos.');
            }
        }
        foreach (['peso_kg', 'talla_cm'] as $field) {
            $value = $data[$field] ?? null;
            if (!is_numeric($value) || !is_finite((float)$value) || (float)$value <= 0) {
                throw new InvalidArgumentException('Peso y talla deben ser números positivos.');
            }
        }

        $grupo = trim((string)($data['grupo_sanguineo'] ?? 'O'));
        $factor = trim((string)($data['factor_rh'] ?? '+'));
        $peso = (float)($data['peso_kg'] ?? 0);
        $talla = (float)($data['talla_cm'] ?? 0);
        $caps23 = !empty($data['derivacion_caps23']) ? 1 : 0;
        $escuela45 = trim((string)($data['seguimiento_escuela45'] ?? ''));

        if (!in_array($grupo, ['A', 'B', 'AB', 'O'], true) || !in_array($factor, ['+', '-'], true)) {
            throw new InvalidArgumentException('Grupo sanguíneo o factor RH inválido.');
        }

        $this->db->beginTransaction();
        try {
            if (!(new DirectorPolicy($this->db))->isDirector($userId)) {
                throw new DomainException('Acceso denegado: solo la Directora activa puede actualizar la ficha médica.');
            }
            $qInfante = $this->db->prepare('SELECT id_infante FROM infante WHERE id_infante = ?');
            $qInfante->execute([$idInfante]);
            if ($idInfante <= 0 || !$qInfante->fetchColumn()) {
                throw new InvalidArgumentException('Infante inexistente.');
            }
            $qCheck = $this->db->prepare('SELECT id_ficha FROM ficha_medica WHERE id_infante = ?');
            $qCheck->execute([$idInfante]);
            $idFicha = $qCheck->fetchColumn();

            $today = date('Y-m-d');
            if ($idFicha) {
                $upd = $this->db->prepare(
                    'UPDATE ficha_medica
                     SET grupo_sanguineo = ?, factor_rh = ?, peso_kg = ?, talla_cm = ?, derivacion_caps23 = ?, seguimiento_escuela45 = ?, ultima_actualizacion = ?
                     WHERE id_ficha = ?'
                );
                $upd->execute([$grupo, $factor, $peso, $talla, $caps23, $escuela45 ?: null, $today, $idFicha]);
                $finalId = (int)$idFicha;
            } else {
                $ins = $this->db->prepare(
                    'INSERT INTO ficha_medica (id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, seguimiento_escuela45, ultima_actualizacion)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$idInfante, $grupo, $factor, $peso, $talla, $caps23, $escuela45 ?: null, $today]);
                $finalId = (int)$this->db->lastInsertId();
            }

            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$userId, 'Actualizar Ficha Basica', 'ficha_medica', $finalId, "Grupo $grupo$factor, Peso $peso kg, Talla $talla cm", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

            $this->db->commit();
            return $finalId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function canRegisterVaccine(int $actor): bool
    {
        if ($actor <= 0) return false;
        try {
            return (new DirectorPolicy($this->db))->isDirector($actor);
        } catch (Throwable) {
            return false;
        }
    }

    public function addVaccine(
        int $idFicha,
        string $nombre,
        string $dosis,
        string $estado,
        ?string $fecha,
        int $userId,
        ?int $idInfante = null,
        ?string $lote = null,
        ?string $centroSalud = null
    ): int {
        if ($idFicha <= 0 || $userId <= 0 || ($idInfante !== null && $idInfante <= 0)) {
            throw new InvalidArgumentException('Identificadores inválidos.');
        }

        $nombre = trim($nombre);
        $dosis = trim($dosis);
        $estado = trim($estado);
        $lote = $lote !== null && trim($lote) !== '' ? trim($lote) : null;
        $centroSalud = $centroSalud !== null && trim($centroSalud) !== '' ? trim($centroSalud) : null;

        if ($nombre === '' || $dosis === '') {
            throw new InvalidArgumentException('Nombre de vacuna y dosis son obligatorios.');
        }

        if (
            str_contains($nombre, "\0") ||
            str_contains($dosis, "\0") ||
            str_contains($estado, "\0") ||
            ($fecha !== null && str_contains($fecha, "\0")) ||
            ($lote !== null && str_contains($lote, "\0")) ||
            ($centroSalud !== null && str_contains($centroSalud, "\0"))
        ) {
            throw new InvalidArgumentException('Caracteres inválidos en los datos de la vacuna.');
        }

        if (mb_strlen($nombre, 'UTF-8') > 100) {
            throw new InvalidArgumentException('El nombre de la vacuna no puede exceder 100 caracteres.');
        }
        if (mb_strlen($dosis, 'UTF-8') > 50) {
            throw new InvalidArgumentException('La dosis no puede exceder 50 caracteres.');
        }
        if ($lote !== null && mb_strlen($lote, 'UTF-8') > 40) {
            throw new InvalidArgumentException('El lote no puede exceder 40 caracteres.');
        }
        if ($centroSalud !== null && mb_strlen($centroSalud, 'UTF-8') > 100) {
            throw new InvalidArgumentException('El centro de salud no puede exceder 100 caracteres.');
        }

        if (!in_array($estado, ['Aplicada', 'Pendiente'], true)) {
            throw new InvalidArgumentException('Estado de vacunación inválido.');
        }

        if ($estado === 'Pendiente') {
            if ($fecha !== null && trim($fecha) !== '') {
                throw new InvalidArgumentException('Una dosis pendiente no debe registrar fecha de aplicación.');
            }
            $fechaFinal = null;
        } else {
            if ($fecha === null || trim($fecha) === '') {
                throw new InvalidArgumentException('La fecha de aplicación es obligatoria para dosis aplicadas.');
            }
            $fecha = trim($fecha);
            $dF = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
            if (!$dF || $dF->format('Y-m-d') !== $fecha) {
                throw new InvalidArgumentException('Fecha de aplicación inválida.');
            }
            $y = (int)$dF->format('Y');
            if ($y < 1000 || $y > 9999) {
                throw new InvalidArgumentException('El año de aplicación debe estar entre 1000 y 9999.');
            }
            $fechaFinal = $fecha;
        }

        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $qAct = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Directora' AND activo = 1" . $lock);
            $qAct->execute([$userId]);
            if (!$qAct->fetchColumn()) {
                throw new DomainException('Acceso denegado: solo la Directora activa puede registrar vacunas.');
            }

            if ($idInfante !== null) {
                $qFicha = $this->db->prepare("SELECT id_ficha, id_infante FROM ficha_medica WHERE id_ficha = ? AND id_infante = ?" . $lock);
                $qFicha->execute([$idFicha, $idInfante]);
                $fRow = $qFicha->fetch(PDO::FETCH_ASSOC);
                if (!$fRow) {
                    throw new InvalidArgumentException('La ficha médica no corresponde al infante especificado.');
                }
                $infanteId = (int)$fRow['id_infante'];
            } else {
                $qFicha = $this->db->prepare("SELECT id_ficha, id_infante FROM ficha_medica WHERE id_ficha = ?" . $lock);
                $qFicha->execute([$idFicha]);
                $fRow = $qFicha->fetch(PDO::FETCH_ASSOC);
                if (!$fRow) {
                    throw new InvalidArgumentException('Ficha médica inexistente.');
                }
                $infanteId = (int)$fRow['id_infante'];
            }

            $qInf = $this->db->prepare("SELECT fecha_nacimiento FROM infante WHERE id_infante = ?" . $lock);
            $qInf->execute([$infanteId]);
            $infRow = $qInf->fetch(PDO::FETCH_ASSOC);
            if (!$infRow || empty($infRow['fecha_nacimiento'])) {
                throw new InvalidArgumentException('El infante no posee fecha de nacimiento registrada.');
            }
            $fechaNac = trim((string)$infRow['fecha_nacimiento']);

            if ($fechaFinal !== null && $fechaFinal < $fechaNac) {
                throw new InvalidArgumentException('La fecha de aplicación no puede ser anterior a la fecha de nacimiento del infante.');
            }

            $qExist = $this->db->prepare("SELECT * FROM vacuna_infante WHERE id_ficha = ? AND nombre_vacuna = ? AND dosis = ?" . $lock);
            $qExist->execute([$idFicha, $nombre, $dosis]);
            $existing = $qExist->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $existingId = (int)$existing['id_vacuna'];
                $existingEstado = (string)($existing['estado_vacunacion'] ?? 'Aplicada');
                $existingFecha = (string)($existing['fecha_aplicacion'] ?? '');

                if ($existingEstado === 'Aplicada') {
                    if ($estado === 'Aplicada') {
                        $msgDate = $existingFecha !== '' ? " en fecha $existingFecha" : '';
                        throw new InvalidArgumentException("La vacuna ya fue aplicada$msgDate.");
                    } else {
                        throw new InvalidArgumentException('La dosis ya se encuentra registrada como Aplicada.');
                    }
                } elseif ($existingEstado === 'Pendiente') {
                    if ($estado === 'Pendiente') {
                        throw new InvalidArgumentException('La dosis de vacuna ya se encuentra registrada como Pendiente.');
                    }

                    $upd = $this->db->prepare(
                        'UPDATE vacuna_infante
                         SET estado_vacunacion = ?, fecha_aplicacion = ?, lote = COALESCE(?, lote), centro_salud_efector = COALESCE(?, centro_salud_efector)
                         WHERE id_vacuna = ?'
                    );
                    $upd->execute(['Aplicada', $fechaFinal, $lote, $centroSalud, $existingId]);

                    // Legacy pending rows have no link: do not invent a resolved alert.
                    if (($existing['id_alerta_pendiente'] ?? null) !== null) {
                        $resolve = $this->db->prepare("UPDATE alerta_sistema SET leida = 1 WHERE id_alerta = ? AND tipo_alerta = 'Dosis Pendiente'");
                        $resolve->execute([(int)$existing['id_alerta_pendiente']]);
                    }

                    $audit = $this->db->prepare(
                        'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $audit->execute([
                        $userId,
                        'Actualizar Dosis Vacuna',
                        'vacuna_infante',
                        $existingId,
                        "Ficha $idFicha, Dosis actualizada a Aplicada",
                        $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
                    ]);

                    $this->db->commit();
                    return $existingId;
                }
            }

            $ins = $this->db->prepare(
                'INSERT INTO vacuna_infante (id_ficha, nombre_vacuna, dosis, estado_vacunacion, fecha_aplicacion, lote, centro_salud_efector)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$idFicha, $nombre, $dosis, $estado, $fechaFinal, $lote, $centroSalud]);
            $idVacuna = (int)$this->db->lastInsertId();

            if ($estado === 'Pendiente') {
                // Same create-and-link pattern as NoticeOfAbsence, without identity in the general alert.
                $alert = $this->db->prepare("INSERT INTO alerta_sistema(tipo_alerta, prioridad, mensaje) VALUES('Dosis Pendiente', 'Media', ?)");
                $alert->execute(['Hay una dosis pendiente de seguimiento.']);
                $alertId = (int)$this->db->lastInsertId();
                $link = $this->db->prepare('UPDATE vacuna_infante SET id_alerta_pendiente = ? WHERE id_vacuna = ?');
                $link->execute([$alertId, $idVacuna]);
            }

            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $audit->execute([
                $userId,
                'Registrar Dosis Vacuna',
                'vacuna_infante',
                $idVacuna,
                "Ficha $idFicha, Dosis registrada",
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            return $idVacuna;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function addAllergy(
        int $idFicha,
        string $alergeno,
        string $dieta,
        string $gravedad,
        int $userId,
        ?int $idInfante = null
    ): void {
        if ($idFicha <= 0 || $userId <= 0 || ($idInfante !== null && $idInfante <= 0)) {
            throw new InvalidArgumentException('Identificadores inválidos.');
        }

        $alergeno = trim($alergeno);
        $dieta = trim($dieta);
        $gravedad = trim($gravedad);

        if ($alergeno === '' || $dieta === '') {
            throw new InvalidArgumentException('Alérgeno prohibido y dieta sustituta son obligatorios.');
        }
        if (mb_strlen($alergeno, 'UTF-8') > 100 || mb_strlen($dieta, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Límites de caracteres excedidos en alérgeno o dieta sustituta.');
        }
        if (str_contains($alergeno, "\0") || str_contains($dieta, "\0") || str_contains($gravedad, "\0")) {
            throw new InvalidArgumentException('Caracteres inválidos en los datos de la alergia.');
        }
        if (!in_array($gravedad, self::NIVELES_ALERGIA, true)) {
            throw new InvalidArgumentException('Nivel de gravedad de alergia inválido.');
        }

        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $qAct = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Directora' AND activo = 1" . $lock);
            $qAct->execute([$userId]);
            if (!$qAct->fetchColumn()) {
                throw new DomainException('Acceso denegado: solo la Directora activa puede registrar alergias alimentarias.');
            }

            if ($idInfante !== null) {
                $qFicha = $this->db->prepare("SELECT id_ficha FROM ficha_medica WHERE id_ficha = ? AND id_infante = ?" . $lock);
                $qFicha->execute([$idFicha, $idInfante]);
                if (!$qFicha->fetchColumn()) {
                    throw new InvalidArgumentException('La ficha médica no corresponde al infante especificado.');
                }
            } else {
                $qFicha = $this->db->prepare("SELECT id_ficha FROM ficha_medica WHERE id_ficha = ?" . $lock);
                $qFicha->execute([$idFicha]);
                if (!$qFicha->fetchColumn()) {
                    throw new InvalidArgumentException('Ficha médica inexistente.');
                }
            }

            $ins = $this->db->prepare(
                'INSERT INTO alergia_infante (id_ficha, alergeno, severidad, menu_sustituto_indicado, activa)
                 VALUES (?, ?, ?, ?, 1)'
            );
            $ins->execute([$idFicha, $alergeno, $gravedad, $dieta]);
            $idAlergia = (int)$this->db->lastInsertId();

            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $audit->execute([
                $userId,
                'Registrar Alergia Alimentaria',
                'alergia_infante',
                $idAlergia,
                "Ficha $idFicha, Alergia registrada",
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function addCardio(
        int $idFicha,
        string $fecha,
        string $cardiologo,
        string $matricula,
        string $resultado,
        string $indicaciones,
        int $userId,
        ?int $idInfante = null
    ): int {
        if ($idFicha <= 0 || $userId <= 0 || ($idInfante !== null && $idInfante <= 0)) {
            throw new InvalidArgumentException('Identificadores inválidos.');
        }

        $fecha = trim($fecha);
        $cardiologo = trim($cardiologo);
        $matricula = trim($matricula);
        $resultado = trim($resultado);
        $indicaciones = trim($indicaciones);

        if ($cardiologo === '' || $matricula === '' || $fecha === '') {
            throw new InvalidArgumentException('Cardiólogo firmante, matrícula profesional y fecha de estudio son obligatorios.');
        }
        if (mb_strlen($cardiologo, 'UTF-8') > 100 || mb_strlen($matricula, 'UTF-8') > 40 || mb_strlen($indicaciones, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Límites de caracteres excedidos en cardiólogo, matrícula o indicaciones.');
        }
        if (str_contains($fecha, "\0")) {
            throw new InvalidArgumentException('Formato de fecha inválido.');
        }

        $dF = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if (!$dF || $dF->format('Y-m-d') !== $fecha) {
            throw new InvalidArgumentException('Fecha de estudio inválida.');
        }
        $y = (int)$dF->format('Y');
        if ($y < 1000 || $y > 9999) {
            throw new InvalidArgumentException('El año del estudio debe estar entre 1000 y 9999.');
        }

        if (!in_array($resultado, self::RESULTADOS_CARDIO, true)) {
            throw new InvalidArgumentException('Resultado diagnóstico inválido.');
        }

        if ($resultado !== 'Normal' && $indicaciones === '') {
            throw new InvalidArgumentException('Restricción cardiológica: Ante un resultado no normal es obligatorio asentar las indicaciones médicas de cuidado.');
        }

        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $qAct = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Directora' AND activo = 1" . $lock);
            $qAct->execute([$userId]);
            if (!$qAct->fetchColumn()) {
                throw new DomainException('Acceso denegado: solo la Directora activa puede registrar estudios de cardiograma.');
            }

            if ($idInfante !== null) {
                $qFicha = $this->db->prepare("SELECT id_ficha FROM ficha_medica WHERE id_ficha = ? AND id_infante = ?" . $lock);
                $qFicha->execute([$idFicha, $idInfante]);
                if (!$qFicha->fetchColumn()) {
                    throw new InvalidArgumentException('La ficha médica no corresponde al infante especificado.');
                }
            } else {
                $qFicha = $this->db->prepare("SELECT id_ficha FROM ficha_medica WHERE id_ficha = ?" . $lock);
                $qFicha->execute([$idFicha]);
                if (!$qFicha->fetchColumn()) {
                    throw new InvalidArgumentException('Ficha médica inexistente.');
                }
            }

            $ins = $this->db->prepare(
                'INSERT INTO estudio_cardiograma (id_ficha, fecha_estudio, cardiologo_firmante, matricula_profesional, resultado_diagnostico, indicaciones_cuidado)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$idFicha, $fecha, $cardiologo, $matricula, $resultado, $indicaciones ?: null]);
            $idCardio = (int)$this->db->lastInsertId();

            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $audit->execute([
                $userId,
                'Registrar Estudio Cardiograma',
                'estudio_cardiograma',
                $idCardio,
                "Fecha $fecha, Resultado $resultado, Profesional $cardiologo (MP $matricula)",
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            return $idCardio;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function canRegisterApto(int $actor): bool
    {
        if ($actor <= 0) return false;
        try {
            return (new DirectorPolicy($this->db))->isDirector($actor);
        } catch (Throwable) {
            return false;
        }
    }

    public function addApto(int $idInfante, int $idFicha, array $data, int $actor): int
    {
        if ($idInfante <= 0 || $idFicha <= 0 || $actor <= 0) {
            throw new InvalidArgumentException('Identificadores inválidos.');
        }
        foreach (['profesional_firmante', 'matricula_profesional', 'fecha_emision', 'fecha_vencimiento', 'observaciones'] as $f) {
            if (isset($data[$f]) && !is_scalar($data[$f])) {
                throw new InvalidArgumentException("El campo $f no puede ser un array.");
            }
        }

        $prof = trim((string)($data['profesional_firmante'] ?? ''));
        $mat = trim((string)($data['matricula_profesional'] ?? ''));
        $em = trim((string)($data['fecha_emision'] ?? ''));
        $venc = trim((string)($data['fecha_vencimiento'] ?? ''));
        $obs = isset($data['observaciones']) && trim((string)$data['observaciones']) !== '' ? trim((string)$data['observaciones']) : null;

        if ($prof === '' || $mat === '' || $em === '' || $venc === '') {
            throw new InvalidArgumentException('Profesional firmante, matrícula, fecha de emisión y fecha de vencimiento son obligatorios.');
        }
        if (mb_strlen($prof, 'UTF-8') > 100 || mb_strlen($mat, 'UTF-8') > 40 || ($obs !== null && mb_strlen($obs, 'UTF-8') > 255)) {
            throw new InvalidArgumentException('Límites de caracteres excedidos en profesional, matrícula u observaciones.');
        }
        if (str_contains($em, "\0") || str_contains($venc, "\0")) {
            throw new InvalidArgumentException('Formato de fecha inválido.');
        }

        $dEm = DateTimeImmutable::createFromFormat('!Y-m-d', $em);
        $dVe = DateTimeImmutable::createFromFormat('!Y-m-d', $venc);
        if (!$dEm || $dEm->format('Y-m-d') !== $em || !$dVe || $dVe->format('Y-m-d') !== $venc) {
            throw new InvalidArgumentException('Fecha de emisión o vencimiento inválida.');
        }
        $yE = (int)$dEm->format('Y'); $yV = (int)$dVe->format('Y');
        if ($yE < 1000 || $yE > 9999 || $yV < 1000 || $yV > 9999) {
            throw new InvalidArgumentException('El año de emisión y vencimiento debe estar entre 1000 y 9999.');
        }
        if ($dEm > $dVe) {
            throw new InvalidArgumentException('La fecha de emisión no puede ser posterior a la fecha de vencimiento.');
        }

        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $qAct = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Directora' AND activo = 1" . $lock);
            $qAct->execute([$actor]);
            if (!$qAct->fetchColumn()) {
                throw new DomainException('Acceso denegado: solo la Directora activa puede registrar aptos físicos.');
            }

            $qFicha = $this->db->prepare("SELECT id_ficha FROM ficha_medica WHERE id_ficha = ? AND id_infante = ?" . $lock);
            $qFicha->execute([$idFicha, $idInfante]);
            if (!$qFicha->fetchColumn()) {
                throw new InvalidArgumentException('La ficha médica no corresponde al infante especificado.');
            }

            $ins = $this->db->prepare('INSERT INTO apto_fisico (id_ficha, profesional_firmante, matricula_profesional, fecha_emision, fecha_vencimiento, observaciones) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$idFicha, $prof, $mat, $em, $venc, $obs]);
            $idApto = (int)$this->db->lastInsertId();

            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$actor, 'Registrar Apto Fisico', 'apto_fisico', $idApto, "Emision $em, Vencimiento $venc, Profesional $prof (MP $mat)", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

            $this->db->commit();
            return $idApto;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
