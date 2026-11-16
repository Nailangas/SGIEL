<?php
declare(strict_types=1);

final class InfantRegistry
{
    public const STATES = ['Aspirante', 'Activo', 'Baja Logica'];

    public function __construct(private PDO $db) {}

    public function search(array $filters, int $page = 1, ?int $limit = null): array
    {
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
        if (!empty($filters['id_espacio'])) {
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

        $sqlCount = "SELECT COUNT(DISTINCT i.id_infante)
                     FROM infante i
                     LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
                     LEFT JOIN matricula m ON m.id_infante = i.id_infante AND m.estado_matricula = 'Vigente'
                     LEFT JOIN espacio_formativo e ON e.id_espacio = m.id_espacio
                     $whereSql";
        $stmtCount = $this->db->prepare($sqlCount);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $offset = ($page - 1) * $limit;
        $sql = "SELECT i.id_infante, i.dni, i.nombre, i.apellido, i.fecha_nacimiento, i.estado_expediente,
                       t.id_tutor, t.dni AS tutor_dni, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido, t.telefono_whatsapp AS tutor_telefono,
                       e.id_espacio, e.nombre_espacio, e.turno
                FROM infante i
                LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
                LEFT JOIN matricula m ON m.id_infante = i.id_infante AND m.estado_matricula = 'Vigente'
                LEFT JOIN espacio_formativo e ON e.id_espacio = m.id_espacio
                $whereSql
                ORDER BY i.apellido ASC, i.nombre ASC, i.id_infante ASC
                LIMIT $limit OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate age
        $today = new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires'));
        foreach ($rows as &$r) {
            $fn = new DateTimeImmutable($r['fecha_nacimiento']);
            $r['edad'] = $today->diff($fn)->y;
        }
        unset($r);

        return [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'rows' => $rows,
        ];
    }

    public function listWaitlist(?int $idEspacio = null, ?string $turno = null): array
    {
        $where = ["le.estado_espera = 'En Cola FIFO'"];
        $params = [];
        if ($idEspacio) {
            $where[] = 'le.id_espacio_solicitado = :id_espacio';
            $params['id_espacio'] = $idEspacio;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT le.id_espera, le.fecha_hora_inscripcion, le.estado_espera,
                       i.id_infante, i.dni AS infante_dni, i.nombre AS infante_nombre, i.apellido AS infante_apellido, i.fecha_nacimiento,
                       t.dni AS tutor_dni, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido, t.telefono_whatsapp,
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

    public function enqueue(array $input, int $directoraUserId): array
    {
        $dniInfante = trim($input['dni_infante'] ?? '');
        $nombreInfante = trim($input['nombre_infante'] ?? '');
        $apellidoInfante = trim($input['apellido_infante'] ?? '');
        $fechaNac = trim($input['fecha_nacimiento'] ?? '');
        $dniTutor = trim($input['dni_tutor'] ?? '');
        $idEspacio = (int)($input['id_espacio'] ?? 0);

        if (!preg_match('/^[0-9]{1,15}$/D', $dniInfante) || !preg_match('/^[0-9]{1,15}$/D', $dniTutor)) {
            throw new InvalidArgumentException('DNI de infante o tutor inválido.');
        }
        if ($nombreInfante === '' || $apellidoInfante === '' || mb_strlen($nombreInfante) > 80 || mb_strlen($apellidoInfante) > 80) {
            throw new InvalidArgumentException('Nombre o apellido con formato inválido.');
        }
        if (!preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/D', $fechaNac)) {
            throw new InvalidArgumentException('Fecha de nacimiento inválida.');
        }

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            $qActor = $this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario=?' . ($mysql ? ' FOR UPDATE' : ''));
            $qActor->execute([$directoraUserId]); $qActor->fetchAll();
            if (!(new DirectorPolicy($this->db))->isDirector($directoraUserId)) throw new UnexpectedValueException('Acceso denegado.');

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
