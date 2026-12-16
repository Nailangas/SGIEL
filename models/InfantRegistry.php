<?php
declare(strict_types=1);
require_once __DIR__ . '/AdminAccessPolicy.php';
require_once __DIR__ . '/InfantBirthDate.php';
require_once __DIR__ . '/Dni.php';

final class InfantRegistry
{
    public const STATES = ['Aspirante', 'Activo', 'Baja Logica'];

    public function __construct(private PDO $db) {}

    public function search(array $filters, int $page = 1, ?int $limit = null): array
    {
        foreach (['dni', 'dni_tutor'] as $key) {
            if (array_key_exists($key, $filters) && $filters[$key] !== '') Dni::validate($filters[$key]);
        }
        $limit ??= (int)(new ParametroSistema($this->db))->current()['paginacion_filas'];
        $where = [];
        $params = [];

        if (!empty($filters['dni'])) {
            $where[] = 'i.dni = :dni';
            $params['dni'] = trim($filters['dni']);
        }
        if (!empty($filters['nombre'])) {
            $where[] = "(i.nombre LIKE :nombre ESCAPE '!' OR i.apellido LIKE :apellido ESCAPE '!')";
            $val = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filters['nombre'])) . '%';
            $params['nombre'] = $val;
            $params['apellido'] = $val;
        }
        if (!empty($filters['dni_tutor'])) {
            $where[] = 't.dni = :dni_tutor';
            $params['dni_tutor'] = trim($filters['dni_tutor']);
        }
        if (!empty($filters['apellido_tutor'])) {
            $where[] = "t.apellido LIKE :apellido_tutor ESCAPE '!'";
            $params['apellido_tutor'] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filters['apellido_tutor'])) . '%';
        }
        if ((!empty($filters['sin_sala']) && (string)$filters['sin_sala'] === '1') || (($filters['id_espacio'] ?? '') === 'sin_sala')) {
            $where[] = "m.id_matricula IS NULL AND i.estado_expediente = 'Activo'";
        } elseif (!empty($filters['id_espacio'])) {
            $where[] = 'm.id_espacio = :id_espacio';
            $params['id_espacio'] = (int)$filters['id_espacio'];
        }
        if (!empty($filters['turno'])) {
            $where[] = 'e.turno = :turno';
            $params['turno'] = trim($filters['turno']);
        }
        if (!empty($filters['estado'])) {
            $where[] = 'i.estado_expediente = :estado';
            $params['estado'] = trim($filters['estado']);
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $matJoinCond = "m.id_matricula = (
                    SELECT m2.id_matricula
                    FROM matricula m2
                    LEFT JOIN espacio_formativo e2 ON e2.id_espacio = m2.id_espacio
                    WHERE m2.id_infante = i.id_infante AND m2.estado_matricula = 'Vigente'"
            . (!empty($filters['id_espacio']) && $filters['id_espacio'] !== 'sin_sala' ? ' AND m2.id_espacio = :sub_id_espacio' : '')
            . (!empty($filters['turno']) ? ' AND e2.turno = :sub_turno' : '')
            . " ORDER BY m2.ciclo_lectivo DESC, m2.id_matricula DESC LIMIT 1)";

        $subParams = $params;
        if (!empty($filters['id_espacio']) && $filters['id_espacio'] !== 'sin_sala') {
            $subParams['sub_id_espacio'] = (int)$filters['id_espacio'];
        }
        if (!empty($filters['turno'])) {
            $subParams['sub_turno'] = trim($filters['turno']);
        }

        $sqlCount = "SELECT COUNT(DISTINCT i.id_infante)
                     FROM infante i
                     LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
                     LEFT JOIN matricula m ON $matJoinCond
                     LEFT JOIN espacio_formativo e ON e.id_espacio = m.id_espacio
                     $whereSql";
        $stmtCount = $this->db->prepare($sqlCount);
        $stmtCount->execute($subParams);
        $total = (int)$stmtCount->fetchColumn();

        $offset = ($page - 1) * $limit;
        $sql = "SELECT i.id_infante, i.dni, i.nombre, i.apellido, i.fecha_nacimiento, i.estado_expediente,
                       t.id_tutor, t.dni AS tutor_dni, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido, t.telefono_whatsapp AS tutor_telefono,
                       m.id_matricula, e.id_espacio, e.nombre_espacio, e.turno
                FROM infante i
                LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
                LEFT JOIN matricula m ON $matJoinCond
                LEFT JOIN espacio_formativo e ON e.id_espacio = m.id_espacio
                $whereSql
                ORDER BY " . (($filters['orden'] ?? 'nombre') === 'dni'
                    ? ('i.dni ' . (strtolower((string)($filters['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC') . ', i.id_infante ' . (strtolower((string)($filters['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC'))
                    : ('i.apellido ' . (strtolower((string)($filters['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC') . ', i.nombre ' . (strtolower((string)($filters['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC') . ', i.id_infante ' . (strtolower((string)($filters['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC'))) . "
                LIMIT $limit OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($subParams);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate age
        $today = new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires'));
        foreach ($rows as &$r) {
            $fn = new DateTimeImmutable($r['fecha_nacimiento']);
            $r['edad'] = $today->diff($fn)->y;
        }
        unset($r);

        $rows = $this->enrichQuickViewData($rows, $today);

        return [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'rows' => $rows,
        ];
    }

    /**
     * Enrich infant listing rows with 3FN tutor contact metadata and a strict
     * Ley N° 25.326 preventive-only clinical summary (never confidential diagnoses).
     */
    private function enrichQuickViewData(array $rows, DateTimeImmutable $today): array
    {
        if ($rows === []) {
            return $rows;
        }

        $tutorIds = array_values(array_unique(array_filter(array_map(
            static fn(array $r): int => (int)($r['id_tutor'] ?? 0),
            $rows
        ))));
        $tutorMeta = [];
        if ($tutorIds !== []) {
            try {
                $ph = implode(',', array_fill(0, count($tutorIds), '?'));
                $hasEmail = false;
                try {
                    $this->db->query('SELECT email FROM tutor_responsable WHERE 1 = 0');
                    $hasEmail = true;
                } catch (Throwable) {
                    // Column optional in legacy test fixtures.
                }
                $cols = 'id_tutor, parentesco, domicilio_barrio' . ($hasEmail ? ', email' : '');
                $qT = $this->db->prepare("SELECT $cols FROM tutor_responsable WHERE id_tutor IN ($ph)");
                $qT->execute($tutorIds);
                foreach ($qT->fetchAll(PDO::FETCH_ASSOC) as $t) {
                    $tutorMeta[(int)$t['id_tutor']] = [
                        'parentesco' => (string)($t['parentesco'] ?? ''),
                        'domicilio' => (string)($t['domicilio_barrio'] ?? ''),
                        'email' => (string)($t['email'] ?? ''),
                    ];
                }
            } catch (Throwable) {
                $tutorMeta = [];
            }
        }

        $infantIds = array_values(array_unique(array_map(
            static fn(array $r): int => (int)$r['id_infante'],
            $rows
        )));
        $fichasByInfante = [];
        try {
            $phI = implode(',', array_fill(0, count($infantIds), '?'));
            $qF = $this->db->prepare("SELECT id_ficha, id_infante FROM ficha_medica WHERE id_infante IN ($phI)");
            $qF->execute($infantIds);
            foreach ($qF->fetchAll(PDO::FETCH_ASSOC) as $f) {
                $fichasByInfante[(int)$f['id_infante']] = (int)$f['id_ficha'];
            }
        } catch (Throwable) {
            $fichasByInfante = [];
        }

        $vaccinesByFicha = [];
        $allergiesByFicha = [];
        $aptoByFicha = [];
        $cardioByFicha = [];

        $fichaIds = array_values(array_unique(array_values($fichasByInfante)));
        if ($fichaIds !== []) {
            $phF = implode(',', array_fill(0, count($fichaIds), '?'));

            try {
                $qV = $this->db->prepare("SELECT * FROM vacuna_infante WHERE id_ficha IN ($phF)");
                $qV->execute($fichaIds);
                foreach ($qV->fetchAll(PDO::FETCH_ASSOC) as $v) {
                    $fid = (int)$v['id_ficha'];
                    if (!isset($vaccinesByFicha[$fid])) {
                        $vaccinesByFicha[$fid] = ['aplicadas' => 0, 'pendientes' => 0];
                    }
                    $st = (string)($v['estado_vacunacion'] ?? $v['estado_dosis'] ?? '');
                    if ($st === 'Aplicada') {
                        $vaccinesByFicha[$fid]['aplicadas']++;
                    } elseif ($st === 'Pendiente') {
                        $vaccinesByFicha[$fid]['pendientes']++;
                    }
                }
            } catch (Throwable) {
                // Optional table may be absent in minimal test fixtures.
            }

            try {
                $qAl = $this->db->prepare("SELECT id_ficha, alergeno, severidad, menu_sustituto_indicado FROM alergia_infante WHERE id_ficha IN ($phF) AND activa = 1 ORDER BY id_alergia ASC");
                $qAl->execute($fichaIds);
                foreach ($qAl->fetchAll(PDO::FETCH_ASSOC) as $a) {
                    $allergiesByFicha[(int)$a['id_ficha']][] = [
                        'alergeno' => (string)$a['alergeno'],
                        'severidad' => (string)$a['severidad'],
                        'menu_sustituto' => (string)$a['menu_sustituto_indicado'],
                    ];
                }
            } catch (Throwable) {
                // Optional table may be absent in minimal test fixtures.
            }

            try {
                $qAp = $this->db->prepare("SELECT id_ficha, MAX(fecha_vencimiento) AS fecha_vencimiento FROM apto_fisico WHERE id_ficha IN ($phF) GROUP BY id_ficha");
                $qAp->execute($fichaIds);
                foreach ($qAp->fetchAll(PDO::FETCH_ASSOC) as $ap) {
                    $aptoByFicha[(int)$ap['id_ficha']] = (string)$ap['fecha_vencimiento'];
                }
            } catch (Throwable) {
                // Optional table may be absent in minimal test fixtures.
            }

            try {
                $qCa = $this->db->prepare("SELECT id_ficha, MAX(fecha_estudio) AS fecha_estudio FROM estudio_cardiograma WHERE id_ficha IN ($phF) GROUP BY id_ficha");
                $qCa->execute($fichaIds);
                foreach ($qCa->fetchAll(PDO::FETCH_ASSOC) as $ca) {
                    $cardioByFicha[(int)$ca['id_ficha']] = (string)$ca['fecha_estudio'];
                }
            } catch (Throwable) {
                // Optional table may be absent in minimal test fixtures.
            }
        }

        $latestMatriculas = [];
        try {
            $phM = implode(',', array_fill(0, count($infantIds), '?'));
            $qM = $this->db->prepare("SELECT id_infante, MAX(id_matricula) AS id_matricula FROM matricula WHERE id_infante IN ($phM) GROUP BY id_infante");
            $qM->execute($infantIds);
            foreach ($qM->fetchAll(PDO::FETCH_ASSOC) as $lm) {
                $latestMatriculas[(int)$lm['id_infante']] = (int)$lm['id_matricula'];
            }
        } catch (Throwable) {
            // Optional table may be absent in minimal test fixtures.
        }

        $todayIso = $today->format('Y-m-d');
        foreach ($rows as &$r) {
            if (empty($r['id_matricula'])) {
                $r['id_matricula_lote'] = $latestMatriculas[(int)$r['id_infante']] ?? 0;
            } else {
                $r['id_matricula_lote'] = (int)$r['id_matricula'];
            }
            $tid = (int)($r['id_tutor'] ?? 0);
            $r['tutor_parentesco'] = $tutorMeta[$tid]['parentesco'] ?? '';
            $r['tutor_domicilio'] = $tutorMeta[$tid]['domicilio'] ?? '';
            $r['tutor_email'] = $tutorMeta[$tid]['email'] ?? '';

            $fid = $fichasByInfante[(int)$r['id_infante']] ?? null;
            $vac = $fid !== null ? ($vaccinesByFicha[$fid] ?? ['aplicadas' => 0, 'pendientes' => 0]) : ['aplicadas' => 0, 'pendientes' => 0];
            $vacEstado = ($vac['aplicadas'] === 0 && $vac['pendientes'] === 0)
                ? 'Sin registros'
                : ($vac['pendientes'] > 0 ? $vac['pendientes'] . ' dosis pendiente(s)' : 'Al día (' . $vac['aplicadas'] . ' aplicadas)');

            $aptoVenc = $fid !== null ? ($aptoByFicha[$fid] ?? null) : null;
            $aptoEstado = 'Sin registrar';
            $aptoVigente = null;
            if ($aptoVenc !== null && $aptoVenc !== '') {
                $aptoVigente = $aptoVenc >= $todayIso;
                $aptoEstado = ($aptoVigente ? 'Vigente' : 'Vencido') . ' (' . date('d/m/Y', strtotime($aptoVenc)) . ')';
            }

            $cardioFecha = $fid !== null ? ($cardioByFicha[$fid] ?? null) : null;
            $cardioEstado = ($cardioFecha !== null && $cardioFecha !== '')
                ? 'Registrado (' . date('d/m/Y', strtotime($cardioFecha)) . ')'
                : 'Sin registrar';

            $r['preventivo'] = [
                'vacunas_aplicadas' => $vac['aplicadas'],
                'vacunas_pendientes' => $vac['pendientes'],
                'vacunas_estado' => $vacEstado,
                'alergias_activas' => $fid !== null ? ($allergiesByFicha[$fid] ?? []) : [],
                'apto_estado' => $aptoEstado,
                'apto_vigente' => $aptoVigente,
                'cardio_estado' => $cardioEstado,
            ];
        }
        unset($r);

        return $rows;
    }

    public function listWaitlist(?int $idEspacio = null, ?string $turno = null): array
    {
        $where = ["le.estado_espera = 'En Cola FIFO'"];
        $params = [];
        if ($idEspacio) {
            $where[] = 'le.id_espacio_solicitado = :id_espacio';
            $params['id_espacio'] = $idEspacio;
        }

        $hasEmail = false;
        try {
            $this->db->query('SELECT email FROM tutor_responsable WHERE 1 = 0');
            $hasEmail = true;
        } catch (Throwable) {
            // Column optional in legacy test fixtures.
        }
        $emailCol = $hasEmail ? ', t.email AS tutor_email' : '';
        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT le.id_espera, le.fecha_hora_inscripcion, le.estado_espera,
                       i.id_infante, i.dni AS infante_dni, i.nombre AS infante_nombre, i.apellido AS infante_apellido, i.fecha_nacimiento,
                       t.id_tutor, t.dni AS tutor_dni, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido, t.telefono_whatsapp$emailCol,
                       e.id_espacio, e.nombre_espacio, e.cupo_disponible
                FROM lista_espera le
                JOIN infante i ON i.id_infante = le.id_infante
                JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
                JOIN espacio_formativo e ON e.id_espacio = le.id_espacio_solicitado
                $whereSql
                ORDER BY le.fecha_hora_inscripcion ASC, le.id_espera ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Position in queue
        $pos = 1;
        foreach ($rows as &$r) {
            $r['posicion'] = $pos++;
        }
        unset($r);

        return $rows;
    }

    public function findAspirant(mixed $dni): ?array
    {
        $dni = Dni::validate($dni);
        $q = $this->db->prepare("SELECT i.id_infante, i.dni, i.nombre, i.apellido, i.fecha_nacimiento, t.dni AS tutor_dni, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido FROM infante i JOIN tutor_responsable t ON t.id_tutor=i.id_tutor WHERE i.dni=? AND i.estado_expediente='Aspirante'");
        $q->execute([$dni]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function enqueue(array $input, int $directoraUserId): array
    {
        $selected = $input['id_infante_aspirante'] ?? null;
        if ($selected !== null && (!is_string($selected) || !preg_match('/^[1-9][0-9]*$/D', $selected))) throw new InvalidArgumentException('Aspirante inválido.');
        if ($selected !== null) {
            // Identity is loaded and locked inside the transaction below, never from the client.
            $input = ['dni_infante'=>'00000000', 'nombre_infante'=>'-', 'apellido_infante'=>'-', 'fecha_nacimiento'=>'2000-01-01', 'dni_tutor'=>'00000000', 'id_espacio'=>$input['id_espacio'] ?? 0];
        }
        $dniInfante = Dni::validate($input['dni_infante'] ?? null);
        $nombreInfante = trim($input['nombre_infante'] ?? '');
        $apellidoInfante = trim($input['apellido_infante'] ?? '');
        $fechaNac = InfantBirthDate::validate($input['fecha_nacimiento'] ?? null);
        $dniTutor = Dni::validate($input['dni_tutor'] ?? null);
        $idEspacio = (int)($input['id_espacio'] ?? 0);

        if ($nombreInfante === '' || $apellidoInfante === '' || mb_strlen($nombreInfante) > 80 || mb_strlen($apellidoInfante) > 80) {
            throw new InvalidArgumentException('Nombre o apellido con formato inválido.');
        }
        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            $qActor = $this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario=?' . ($mysql ? ' FOR UPDATE' : ''));
            $qActor->execute([$directoraUserId]); $qActor->fetchAll();
            if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($directoraUserId)) throw new UnexpectedValueException('Acceso denegado.');

            // 1. Verify Space exists and cupo_disponible == 0 (FIFO requirement)
            $qEsp = $this->db->prepare('SELECT id_espacio, nombre_espacio, cupo_maximo, cupo_disponible FROM espacio_formativo WHERE id_espacio = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $qEsp->execute([$idEspacio]);
            $esp = $qEsp->fetch(PDO::FETCH_ASSOC);
            if (!$esp) {
                throw new OutOfBoundsException('Salita no encontrada.');
            }
            if ((int)$esp['cupo_disponible'] > 0) {
                throw new DomainException('La salita seleccionada cuenta con vacantes disponibles. Puede matricular al infante directamente sin lista de espera.');
            }

            if ($selected !== null) {
                $qSelected = $this->db->prepare("SELECT i.id_infante, i.dni, i.nombre, i.apellido, i.estado_expediente FROM infante i WHERE i.id_infante=?" . ($mysql ? ' FOR UPDATE' : ''));
                $qSelected->execute([$selected]);
                $chosen = $qSelected->fetch(PDO::FETCH_ASSOC);
                if (!$chosen || $chosen['estado_expediente'] !== 'Aspirante') throw new DomainException('El aspirante ya no está disponible.');
                $idInfante = (int)$chosen['id_infante'];
                $dniInfante = $chosen['dni']; $nombreInfante = $chosen['nombre']; $apellidoInfante = $chosen['apellido'];
            } else {
            // 2. Fetch or create TutorResponsable
            $qTut = $this->db->prepare('SELECT id_tutor, nombre, apellido FROM tutor_responsable WHERE dni = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $qTut->execute([$dniTutor]);
            $tutor = $qTut->fetch(PDO::FETCH_ASSOC);

            if (!$tutor) {
                $nomTut = trim($input['tutor_nombre'] ?? 'Tutor');
                $apeTut = trim($input['tutor_apellido'] ?? 'Responsable');
                $telTut = trim($input['tutor_telefono'] ?? '0');
                $paren = trim($input['tutor_parentesco'] ?? 'Madre/Padre');
                $domicilio = trim($input['tutor_domicilio'] ?? 'Barrio A-4');

                $insTut = $this->db->prepare(
                    'INSERT INTO tutor_responsable (dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insTut->execute([$dniTutor, $nomTut, $apeTut, $paren, $telTut, $domicilio]);
                $idTutor = (int)$this->db->lastInsertId();
            } else {
                $idTutor = (int)$tutor['id_tutor'];
            }

            // 3. Fetch or create Infante
            $qInf = $this->db->prepare('SELECT id_infante, id_tutor, estado_expediente FROM infante WHERE dni = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $qInf->execute([$dniInfante]);
            $inf = $qInf->fetch(PDO::FETCH_ASSOC);

            if (!$inf) {
                $insInf = $this->db->prepare(
                    "INSERT INTO infante (id_tutor, dni, nombre, apellido, fecha_nacimiento, estado_expediente)
                     VALUES (?, ?, ?, ?, ?, 'Aspirante')"
                );
                $insInf->execute([$idTutor, $dniInfante, $nombreInfante, $apellidoInfante, $fechaNac]);
                $idInfante = (int)$this->db->lastInsertId();
            } else {
                $idInfante = (int)$inf['id_infante'];
            }

            }
            $qEnrolled = $this->db->prepare("SELECT id_matricula FROM matricula WHERE id_infante=? AND id_espacio=? AND estado_matricula='Vigente'" . ($mysql ? ' FOR UPDATE' : ''));
            $qEnrolled->execute([$idInfante,$idEspacio]);
            if ($qEnrolled->fetchColumn()) throw new DomainException('El infante ya posee una matrícula vigente para esta salita.');

            // 4. Verify infant is not already active in waitlist for this space
            $qWait = $this->db->prepare(
                "SELECT COUNT(*) FROM lista_espera WHERE id_infante = ? AND id_espacio_solicitado = ? AND estado_espera IN ('En Cola FIFO','Vacante Notificada','Confirmada')"
            );
            $qWait->execute([$idInfante, $idEspacio]);
            if ((int)$qWait->fetchColumn() > 0) {
                throw new DomainException('El aspirante ya se encuentra registrado en la lista de espera para esta salita.');
            }

            // 5. Insert into lista_espera with current timestamp
            $insWait = $this->db->prepare(
                "INSERT INTO lista_espera (id_infante, id_espacio_solicitado, estado_espera)
                 VALUES (?, ?, 'En Cola FIFO')"
            );
            $insWait->execute([$idInfante, $idEspacio]);
            $idEspera = (int)$this->db->lastInsertId();

            // Calculate position
            $qPos = $this->db->prepare(
                "SELECT COUNT(*) FROM lista_espera
                 WHERE id_espacio_solicitado = ? AND estado_espera = 'En Cola FIFO' AND id_espera <= ?"
            );
            $qPos->execute([$idEspacio, $idEspera]);
            $posicion = (int)$qPos->fetchColumn();

            // 6. Audit
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detail = json_encode([
                'infante' => "$apellidoInfante, $nombreInfante (DNI $dniInfante)",
                'salita' => $esp['nombre_espacio'],
                'posicion_fifo' => $posicion,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $audit->execute([
                $directoraUserId,
                'Inscribir Lista Espera',
                'lista_espera',
                $idEspera,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            return [
                'id_espera' => $idEspera,
                'posicion' => $posicion,
                'salita' => $esp['nombre_espacio'],
                'infante' => "$apellidoInfante, $nombreInfante",
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
