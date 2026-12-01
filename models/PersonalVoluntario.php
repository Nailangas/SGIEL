<?php
declare(strict_types=1);
require_once __DIR__ . '/Dni.php';

final class PersonalVoluntario
{
    public const ROLES = ['Directora','Auxiliar de Sala','Cocina y Comedor','Mantenimiento y Limpieza','Gabinete Profesional'];
    public const WEEKDAYS = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'];
    private const COLUMNS = 'p.id_voluntario,p.dni,p.nombre,p.apellido,p.telefono_whatsapp,p.funcion_operativa,p.activo';
    public function __construct(private PDO $db) {}
    public function search(array $filters, int $page, ?int $limit = null): array
    {
        if (array_key_exists('dni', $filters) && $filters['dni'] !== '') Dni::validate($filters['dni']);
        $limit ??= (int)(new ParametroSistema($this->db))->current()['paginacion_filas'];
        $where=['p.activo=:estado']; $params=['estado'=>$filters['estado']];
        foreach(['dni','rol'] as $key) if(($filters[$key] ?? '')!=='') { $column=$key==='rol'?'funcion_operativa':'dni'; $where[]="p.$column=:$key"; $params[$key]=$filters[$key]; }
        if(($filters['nombre'] ?? '')!=='') {
            $where[]="(p.nombre LIKE :nombre ESCAPE '!' OR p.apellido LIKE :apellido ESCAPE '!')";
            $value='%'.str_replace(['!','%','_'],['!!','!%','!_'],$filters['nombre']).'%';
            $params['nombre']=$value; $params['apellido']=$value;
        }
        $dia = $filters['dia'] ?? '';
        $turno = $filters['turno'] ?? '';
        if ($dia === 'sin_carga') {
            $where[] = 'NOT EXISTS (SELECT 1 FROM auxiliar_sala a JOIN disponibilidad_auxiliar d ON d.id_auxiliar=a.id_auxiliar WHERE a.id_voluntario=p.id_voluntario AND d.disponible=1)';
        } elseif ($dia !== '' && $turno !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM auxiliar_sala a JOIN disponibilidad_auxiliar d ON d.id_auxiliar=a.id_auxiliar WHERE a.id_voluntario=p.id_voluntario AND d.disponible=1 AND d.dia_semana=:dia AND d.turno=:turno)';
            $params['dia'] = $dia;
            $params['turno'] = $turno;
        } elseif ($dia !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM auxiliar_sala a JOIN disponibilidad_auxiliar d ON d.id_auxiliar=a.id_auxiliar WHERE a.id_voluntario=p.id_voluntario AND d.disponible=1 AND d.dia_semana=:dia)';
            $params['dia'] = $dia;
        } elseif ($turno !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM auxiliar_sala a JOIN disponibilidad_auxiliar d ON d.id_auxiliar=a.id_auxiliar WHERE a.id_voluntario=p.id_voluntario AND d.disponible=1 AND d.turno=:turno)';
            $params['turno'] = $turno;
        }
        $sortKey = ($filters['orden'] ?? 'nombre') === 'dni' ? 'dni' : 'nombre';
        $sortDir = strtolower((string)($filters['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $orderBy = $sortKey === 'dni'
            ? "p.dni {$sortDir}, p.id_voluntario {$sortDir}"
            : "p.apellido {$sortDir}, p.nombre {$sortDir}, p.id_voluntario {$sortDir}";
        $from=' FROM personal_voluntario p WHERE '.implode(' AND ',$where);
        $count=$this->db->prepare('SELECT COUNT(*)'.$from); $count->execute($params);
        $query=$this->db->prepare('SELECT '.self::COLUMNS.$from.' ORDER BY '.$orderBy.' LIMIT '. $limit .' OFFSET '.(($page-1)*$limit));
        $query->execute($params);
        return ['total'=>(int)$count->fetchColumn(),'limit'=>$limit,'rows'=>array_map(fn($row)=>$this->enrich($row),$query->fetchAll(PDO::FETCH_ASSOC))];
    }
    public function byId(int $id): ?array
    {
        $query=$this->db->prepare('SELECT '.self::COLUMNS.' FROM personal_voluntario p WHERE p.id_voluntario=?');
        $query->execute([$id]); $row=$query->fetch(PDO::FETCH_ASSOC);
        return $row?$this->enrich($row):null;
    }
    private function enrich(array $row): array
    {
        try {
            $vh = $this->db->prepare(
                'SELECT p.valor_hora, p.fecha_nacimiento, p.fecha_ingreso, p.id_usuario,
                        u.username AS web_username, u.email AS web_email,
                        u.activo AS web_activo, u.debe_cambiar_password AS web_debe_cambiar
                 FROM personal_voluntario p
                 LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
                 WHERE p.id_voluntario = ?'
            );
            $vh->execute([$row['id_voluntario']]);
            $extra = $vh->fetch(PDO::FETCH_ASSOC);
            if (is_array($extra)) {
                $val = $extra['valor_hora'] ?? null;
                $row['valor_hora'] = $val !== null ? (float)$val : null;
                $row['fecha_nacimiento'] = $extra['fecha_nacimiento'] ?? null;
                $row['fecha_ingreso'] = $extra['fecha_ingreso'] ?? null;
                $row['id_usuario'] = $extra['id_usuario'] ?? null;
                $row['web_username'] = $extra['web_username'] ?? null;
                $row['web_email'] = $extra['web_email'] ?? null;
                $row['web_activo'] = $extra['web_activo'] ?? null;
                $row['web_debe_cambiar'] = $extra['web_debe_cambiar'] ?? null;
            } else {
                $row['valor_hora'] = null;
            }
        } catch (Throwable) {
            try {
                $vh = $this->db->prepare('SELECT valor_hora FROM personal_voluntario WHERE id_voluntario = ?');
                $vh->execute([$row['id_voluntario']]);
                $val = $vh->fetchColumn();
                $row['valor_hora'] = $val !== false && $val !== null ? (float)$val : null;
            } catch (Throwable) {
                $row['valor_hora'] = null;
            }
        }
        $query=$this->db->prepare('SELECT d.dia_semana,d.turno FROM auxiliar_sala a JOIN disponibilidad_auxiliar d ON d.id_auxiliar=a.id_auxiliar WHERE a.id_voluntario=? AND d.disponible=1 ORDER BY d.dia_semana,d.turno');
        $query->execute([$row['id_voluntario']]);
        $row['disponibilidad']=implode(', ',array_map(fn($r)=>$r['dia_semana'].' '.$r['turno'],$query->fetchAll(PDO::FETCH_ASSOC)));
        $query=$this->db->prepare("SELECT e.nombre_espacio,s.turno FROM auxiliar_sala a JOIN asignacion_sala_turno s ON s.id_auxiliar=a.id_auxiliar JOIN espacio_formativo e ON e.id_espacio=s.id_espacio WHERE a.id_voluntario=? AND s.fecha_asignacion=? AND s.estado_cobertura='Activa' ORDER BY e.nombre_espacio,s.turno");
        $query->execute([$row['id_voluntario'],date('Y-m-d')]);
        $row['asignaciones']=implode(', ',array_map(fn($r)=>$r['nombre_espacio'].' '.$r['turno'],$query->fetchAll(PDO::FETCH_ASSOC)));
        return $row;
    }
}
