<?php
declare(strict_types=1);
require_once __DIR__ . '/AdminAccessPolicy.php';

/** Read-only, minimized recorded facts; never infer physical presence from attendance alone. */
final class ConsultantData
{
    public function __construct(private PDO $db, private ?Closure $clock = null) {}

    /**
     * Query with the authenticated actor ID and effective (not real/preview) role.
     * Operations: children_presence, personnel_presence, children_lookup,
     * personnel_lookup, medical_expiry, insurance_expiry, children_present_unique,
     * personnel_present_unique. Unique counts are distinct people with at least one
     * qualifying record in the period, not physical presence. A child withdrawn
     * from one activity still counts if another qualifying activity remains.
     * Child sala lists qualifying rooms, comma-separated; names may coincide.
     * Filters: name on
     * lookups; from/to on recorded dates; sala (positive ID) on child
     * attendance/lookup. Limit is fixed at 100; total is untruncated.
     * Returns status ok/unavailable, rows, total (null if unavailable), truncated,
     * ambiguous (lookups), source and consulted_at. Database errors are not
     * presented as empty results. Invalid requests and access throw exceptions.
     * Presence rows are recorded attendance states, not a claim of physical
     * presence. Today uses current active enrollment; other dates include stored
     * attendance regardless of current enrollment. Names, room and departure
     * cancellation reflect current records, not immutable historical snapshots;
     * personnel names also reflect current records. Medical expiry returns only
     * already expired, unread alerts, not upcoming medical expirations. Insurance
     * expiry accepts ranges including upcoming dates. Presence defaults each
     * missing date bound to today; expiry bounds are open when omitted.
     * Ambiguous lookup returns all bounded matches; callers must clarify rather
     * than select one. Treat unavailable and truncated results explicitly.
     */
    public function query(string $operation, array $filters, int $actor, string $effectiveRole): array
    {
        if ($actor <= 0 || !AdminAccessPolicy::isAdministrativeRole($effectiveRole)) throw new DomainException('Acceso denegado.');
        $allowed = [
            'children_presence'=>['from','to','sala'], 'personnel_presence'=>['from','to'],
            'children_present_unique'=>['from','to','sala'], 'personnel_present_unique'=>['from','to'],
            'children_lookup'=>['name','sala'], 'personnel_lookup'=>['name'],
            'medical_expiry'=>['from','to'], 'insurance_expiry'=>['from','to'],
        ];
        if (!isset($allowed[$operation]) || array_diff(array_keys($filters), $allowed[$operation])) throw new InvalidArgumentException('Consulta inválida.');
        foreach ($filters as $value) if ($value === null) throw new InvalidArgumentException('Filtro inválido.');
        foreach (['from','to'] as $key) if (isset($filters[$key])) {
            if (!is_string($filters[$key])) throw new InvalidArgumentException('Fecha inválida.');
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if (!$date || $date->format('Y-m-d') !== $filters[$key]) throw new InvalidArgumentException('Fecha inválida.');
        }
        if (isset($filters['sala']) && (!is_int($filters['sala']) || $filters['sala'] <= 0)) throw new InvalidArgumentException('Sala inválida.');
        $lookup = str_ends_with($operation, '_lookup');
        if ($lookup && (!isset($filters['name']) || !is_string($filters['name']) || trim($filters['name']) === '' || strlen($filters['name']) > 200)) throw new InvalidArgumentException('Nombre inválido.');
        $now = $this->clock ? ($this->clock)() : new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires'));
        if (!$now instanceof DateTimeInterface) throw new UnexpectedValueException('Reloj inválido.');
        $today = $now->format('Y-m-d');
        if (in_array($operation, ['children_presence','personnel_presence','children_present_unique','personnel_present_unique'], true)) {
            $filters['from'] ??= $today; $filters['to'] ??= $today;
        }
        if (isset($filters['from'], $filters['to']) && $filters['from'] > $filters['to']) throw new InvalidArgumentException('Rango inválido.');
        $sources = [
            'children_presence'=>'asistencia_infante, matricula, infante, espacio_formativo, retiro_infante',
            'personnel_presence'=>'jornada, personal_voluntario', 'children_lookup'=>'infante, matricula, espacio_formativo',
            'personnel_lookup'=>'personal_voluntario', 'medical_expiry'=>'apto_fisico, ficha_medica, infante, matricula, alerta_sistema',
            'insurance_expiry'=>'poliza_seguro',
            'children_present_unique'=>'asistencia_infante, matricula, infante, espacio_formativo, retiro_infante; personas distintas con presencia registrada en el período',
            'personnel_present_unique'=>'jornada, personal_voluntario; personas distintas con presencia registrada en el período',
        ];
        $result = ['status'=>'ok','rows'=>[],'total'=>0,'truncated'=>false,'ambiguous'=>false,'source'=>$sources[$operation],'consulted_at'=>$now->format(DateTimeInterface::ATOM)];
        try {
            if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($actor)) throw new DomainException('Acceso denegado.');
            if (str_ends_with($operation, '_present_unique')) {
                return $this->uniquePresence($operation, $filters, $today, $result);
            }
            $params = []; $where = []; $select = ''; $dateColumn = ''; $order = '';
            switch ($operation) {
                case 'children_presence':
                    $select = "SELECT i.nombre, i.apellido, e.nombre_espacio AS sala, a.fecha, a.estado_presentismo AS estado, a.hora_registro AS hora, CASE WHEN EXISTS (SELECT 1 FROM retiro_infante r WHERE r.id_asistencia=a.id_asistencia AND r.activo=1) THEN 1 ELSE 0 END AS retirado FROM asistencia_infante a JOIN matricula m ON m.id_matricula=a.id_matricula JOIN infante i ON i.id_infante=m.id_infante JOIN espacio_formativo e ON e.id_espacio=m.id_espacio";
                    // Today's roster uses current eligibility; past records remain visible after enrollment closes.
                    $where[] = "(a.fecha <> ? OR (m.estado_matricula='Vigente' AND i.estado_expediente='Activo'))"; $params[]=$today;
                    $dateColumn='a.fecha'; $order='a.fecha, i.apellido, i.nombre, a.id_asistencia'; break;
                case 'personnel_presence':
                    $select = 'SELECT p.nombre, p.apellido, j.fecha, j.estado_jornada AS estado, j.hora_entrada, j.hora_salida FROM jornada j JOIN personal_voluntario p ON p.id_voluntario=j.id_voluntario';
                    $dateColumn='j.fecha'; $order='j.fecha, p.apellido, p.nombre, j.id_jornada'; break;
                case 'children_lookup':
                    $select = "SELECT i.nombre, i.apellido, e.nombre_espacio AS sala, i.estado_expediente AS estado FROM infante i JOIN matricula m ON m.id_infante=i.id_infante AND m.estado_matricula='Vigente' JOIN espacio_formativo e ON e.id_espacio=m.id_espacio";
                    $where[] = "i.estado_expediente='Activo'"; $order='i.apellido, i.nombre, i.id_infante, m.id_matricula'; break;
                case 'personnel_lookup':
                    $select = 'SELECT p.nombre, p.apellido, p.activo AS estado FROM personal_voluntario p'; $order='p.apellido, p.nombre, p.id_voluntario'; break;
                case 'medical_expiry':
                    $select = "SELECT i.nombre, i.apellido, MAX(a.fecha_vencimiento) AS fecha_vencimiento FROM infante i JOIN ficha_medica f ON f.id_infante=i.id_infante JOIN apto_fisico a ON a.id_ficha=f.id_ficha WHERE i.estado_expediente='Activo' AND EXISTS (SELECT 1 FROM matricula m WHERE m.id_infante=i.id_infante AND m.estado_matricula='Vigente') AND EXISTS (SELECT 1 FROM alerta_sistema s WHERE s.tipo_alerta='Apto Fisico Vencido' AND s.leida=0 AND s.id_infante_apto=i.id_infante) GROUP BY i.id_infante, i.nombre, i.apellido HAVING MAX(a.fecha_vencimiento) < ?";
                    $params[]=$today; $select = 'SELECT * FROM (' . $select . ') expired'; $dateColumn='expired.fecha_vencimiento'; $order='expired.fecha_vencimiento, expired.apellido, expired.nombre'; break;
                case 'insurance_expiry':
                    $select = 'SELECT tipo_cobertura, fecha_vencimiento, estado_poliza AS estado FROM poliza_seguro'; $dateColumn='fecha_vencimiento'; $order='fecha_vencimiento, tipo_cobertura'; break;
            }
            if (isset($filters['sala'])) { $where[]='m.id_espacio = ?'; $params[]=$filters['sala']; }
            if ($lookup) {
                $alias = $operation === 'children_lookup' ? 'i' : 'p';
                $pattern = '%' . str_replace(['!','%','_'], ['!!','!%','!_'], trim($filters['name'])) . '%';
                $where[]="($alias.nombre LIKE ? ESCAPE '!' OR $alias.apellido LIKE ? ESCAPE '!')"; array_push($params,$pattern,$pattern);
            }
            foreach (['from'=>'>=', 'to'=>'<='] as $key=>$comparison) if (isset($filters[$key])) { $where[]="$dateColumn $comparison ?"; $params[]=$filters[$key]; }
            $base=$select . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
            $q=$this->db->prepare('SELECT COUNT(*) FROM (' . $base . ') counted'); $q->execute($params); $result['total']=(int)$q->fetchColumn();
            $q=$this->db->prepare($base . ' ORDER BY ' . $order . ' LIMIT 100'); $q->execute($params); $result['rows']=$q->fetchAll(PDO::FETCH_ASSOC);
            if ($operation === 'children_presence') foreach ($result['rows'] as &$row) $row['retirado']=(bool)$row['retirado'];
            $result['truncated']=$result['total'] > count($result['rows']); $result['ambiguous']=$lookup && $result['total'] > 1;
        } catch (PDOException $e) { $result['status']='unavailable'; $result['total']=null; $result['rows']=[]; }
        return $result;
    }

    private function uniquePresence(string $operation, array $filters, string $today, array $result): array
    {
        $children = $operation === 'children_present_unique';
        if ($children) {
            $from = " FROM asistencia_infante a JOIN matricula m ON m.id_matricula=a.id_matricula JOIN infante i ON i.id_infante=m.id_infante JOIN espacio_formativo e ON e.id_espacio=m.id_espacio";
            $where = " WHERE a.estado_presentismo='Presente' AND NOT EXISTS (SELECT 1 FROM retiro_infante r WHERE r.id_asistencia=a.id_asistencia AND r.activo=1) AND (a.fecha <> ? OR (m.estado_matricula='Vigente' AND i.estado_expediente='Activo')) AND a.fecha >= ? AND a.fecha <= ?";
            $params = [$today, $filters['from'], $filters['to']];
            if (isset($filters['sala'])) { $where .= ' AND m.id_espacio = ?'; $params[] = $filters['sala']; }
            $id = 'i.id_infante'; $name = 'i';
        } else {
            $from = ' FROM jornada j JOIN personal_voluntario p ON p.id_voluntario=j.id_voluntario';
            $where = " WHERE j.estado_jornada='Abierta' AND j.hora_salida IS NULL AND j.fecha >= ? AND j.fecha <= ?";
            $params = [$filters['from'], $filters['to']];
            $id = 'p.id_voluntario'; $name = 'p';
        }
        $base = "SELECT $id AS identity_id, $name.nombre, $name.apellido" . $from . $where . " GROUP BY $id, $name.nombre, $name.apellido";
        $q = $this->db->prepare('SELECT COUNT(*) FROM (' . $base . ') counted');
        $q->execute($params); $result['total'] = (int) $q->fetchColumn();
        $q = $this->db->prepare($base . ' ORDER BY apellido, nombre, identity_id LIMIT 100');
        $q->execute($params); $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        $rooms = [];
        if ($children && $rows) {
            $ids = array_column($rows, 'identity_id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $q = $this->db->prepare("SELECT DISTINCT i.id_infante AS identity_id, e.nombre_espacio AS sala" . $from . $where . " AND i.id_infante IN ($placeholders) ORDER BY i.id_infante, e.nombre_espacio");
            $q->execute(array_merge($params, $ids));
            while ($room = $q->fetch(PDO::FETCH_ASSOC)) $rooms[$room['identity_id']][] = $room['sala'];
        }
        foreach ($rows as $row) {
            $item = ['nombre'=>$row['nombre'], 'apellido'=>$row['apellido']];
            if ($children) $item['sala'] = implode(', ', $rooms[$row['identity_id']] ?? []);
            $result['rows'][] = $item;
        }
        $result['truncated'] = $result['total'] > count($rows);
        return $result;
    }
}
