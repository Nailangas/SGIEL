<?php
declare(strict_types=1);

final class DashboardController
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConexion();
    }

    public function show(array $user, bool $admin = false): void
    {
        if (($user['role'] ?? '') === 'Personal Pedagogico') {
            $custodiasHoy = [];
            $horariosTurno = [
                'Manana' => '08:00 a 12:00 hs',
                'Tarde' => '13:30 a 17:30 hs',
            ];
            $userId = (int)($user['id_usuario'] ?? 0);
            if ($userId > 0 && empty($user['preview_role'])) {
                try {
                    $qParams = $this->db->query('SELECT manana_inicio, manana_fin, tarde_inicio, tarde_fin FROM parametro_sistema ORDER BY id_parametro LIMIT 1');
                    $sys = $qParams ? $qParams->fetch(PDO::FETCH_ASSOC) : false;
                    if (is_array($sys)) {
                        $mIn = substr((string)($sys['manana_inicio'] ?? '08:00'), 0, 5);
                        $mFin = substr((string)($sys['manana_fin'] ?? '12:00'), 0, 5);
                        $tIn = substr((string)($sys['tarde_inicio'] ?? '13:30'), 0, 5);
                        $tFin = substr((string)($sys['tarde_fin'] ?? '17:30'), 0, 5);
                        $horariosTurno['Manana'] = "{$mIn} a {$mFin} hs";
                        $horariosTurno['Tarde'] = "{$tIn} a {$tFin} hs";
                    }
                } catch (Throwable) {}

                try {
                    $qCustodia = $this->db->prepare(
                        "SELECT s.id_asignacion, s.id_espacio, s.turno, s.fecha_asignacion, s.estado_cobertura,
                                e.nombre_espacio
                         FROM asignacion_sala_turno s
                         JOIN auxiliar_sala a ON a.id_auxiliar = s.id_auxiliar
                         JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
                         JOIN espacio_formativo e ON e.id_espacio = s.id_espacio
                         WHERE p.id_usuario = ? AND p.activo = 1
                           AND s.fecha_asignacion = ? AND s.estado_cobertura = 'Activa'
                         ORDER BY s.turno ASC, s.id_asignacion DESC"
                    );
                    $qCustodia->execute([$userId, date('Y-m-d')]);
                    $custodiasHoy = $qCustodia->fetchAll(PDO::FETCH_ASSOC);
                } catch (Throwable) {
                    $custodiasHoy = [];
                }
            }

            renderView('dashboard/auxiliary', [
                'user' => $user,
                'custodiasHoy' => $custodiasHoy,
                'horariosTurno' => $horariosTurno,
                'isPreview' => !empty($user['preview_role']),
            ]);
            return;
        }
        $admin = $admin || (($user['role'] ?? '') === 'SuperAdmin');

        // Filtros parametrizables (GET)
        $desde = (string)($_GET['desde'] ?? date('Y-m-01'));
        $hasta = (string)($_GET['hasta'] ?? date('Y-m-d'));
        $turno = (string)($_GET['turno'] ?? 'Todos');

        // Validación de fechas
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $desde = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $hasta = date('Y-m-d');
        }
        if ($desde > $hasta) {
            $temp = $desde;
            $desde = $hasta;
            $hasta = $temp;
        }

        if (!in_array($turno, ['Todos', 'Manana', 'Tarde'], true)) {
            $turno = 'Todos';
        }

        // 1. Tarjetas KPI en Vivo
        $kpis = [
            'infantes_activos' => (int)$this->db->query("SELECT COUNT(DISTINCT id_infante) FROM matricula WHERE estado_matricula = 'Vigente'")->fetchColumn(),
            'espera_fifo' => (int)$this->db->query("SELECT COUNT(*) FROM lista_espera WHERE estado_espera IN ('En Cola FIFO', 'Vacante Notificada')")->fetchColumn(),
            'personal_activo' => (int)$this->db->query("SELECT COUNT(*) FROM personal_voluntario WHERE activo = 1")->fetchColumn(),
            'raciones_periodo' => 0,
            'alertas_pendientes' => (int)$this->db->query("SELECT COUNT(*) FROM alerta_sistema WHERE leida = 0")->fetchColumn(),
            'jornadas_inconclusas' => (int)$this->db->query("SELECT COUNT(*) FROM jornada WHERE estado_jornada = 'Inconclusa'")->fetchColumn(),
            'polizas_vigentes' => (int)$this->db->query("SELECT COUNT(*) FROM poliza_seguro WHERE estado_poliza = 'Vigente' AND fecha_vencimiento >= CURRENT_DATE")->fetchColumn(),
        ];

        // Raciones del período con filtro de turno
        $sqlRaciones = "SELECT COALESCE(SUM(total_presentes), 0) FROM orden_comedor WHERE fecha BETWEEN :desde AND :hasta";
        $paramsRaciones = [':desde' => $desde, ':hasta' => $hasta];
        if ($turno !== 'Todos') {
            $sqlRaciones .= " AND turno = :turno";
            $paramsRaciones[':turno'] = $turno;
        }
        $stmtR = $this->db->prepare($sqlRaciones);
        $stmtR->execute($paramsRaciones);
        $kpis['raciones_periodo'] = (int)$stmtR->fetchColumn();

        // 2. Dashboard 1 — Afluencia, Presentismo y Ocupación por Espacio Formativo
        $whereTurnoD1 = '';
        $paramsD1 = [':desde' => $desde, ':hasta' => $hasta];
        if ($turno !== 'Todos') {
            $whereTurnoD1 = ' AND e.turno = :turno';
            $paramsD1[':turno'] = $turno;
        }

        $sqlD1 = "
            SELECT
                e.id_espacio,
                e.nombre_espacio,
                e.turno,
                e.cupo_maximo,
                e.cupo_disponible,
                COUNT(DISTINCT m.id_matricula) AS matriculados,
                COUNT(CASE WHEN a.estado_presentismo = 'Presente' THEN 1 END) AS presentes,
                COUNT(CASE WHEN a.estado_presentismo IN ('Ausente', 'Justificado') THEN 1 END) AS ausentes,
                COUNT(a.id_asistencia) AS total_asistencias
            FROM espacio_formativo e
            LEFT JOIN matricula m ON m.id_espacio = e.id_espacio AND m.estado_matricula = 'Vigente'
            LEFT JOIN asistencia_infante a ON a.id_matricula = m.id_matricula
                 AND a.fecha BETWEEN :desde AND :hasta
            WHERE e.activo = 1
              {$whereTurnoD1}
            GROUP BY e.id_espacio, e.nombre_espacio, e.turno, e.cupo_maximo, e.cupo_disponible
            ORDER BY e.turno ASC, e.nombre_espacio ASC
        ";
        $stmtD1 = $this->db->prepare($sqlD1);
        $stmtD1->execute($paramsD1);
        $espacios = $stmtD1->fetchAll(PDO::FETCH_ASSOC);

        $totCupo = 0;
        $totMatriculados = 0;
        $totPresentes = 0;
        $totAusentes = 0;

        foreach ($espacios as &$esp) {
            $esp['cupo_maximo'] = (int)$esp['cupo_maximo'];
            $esp['matriculados'] = (int)$esp['matriculados'];
            $esp['presentes'] = (int)$esp['presentes'];
            $esp['ausentes'] = (int)$esp['ausentes'];
            $esp['total_asistencias'] = (int)$esp['total_asistencias'];

            $totCupo += $esp['cupo_maximo'];
            $totMatriculados += $esp['matriculados'];
            $totPresentes += $esp['presentes'];
            $totAusentes += $esp['ausentes'];

            // % de ocupación de cupo
            $esp['pct_ocupacion'] = $esp['cupo_maximo'] > 0
                ? round(($esp['matriculados'] / $esp['cupo_maximo']) * 100, 1)
                : 0.0;

            // % de presentismo sobre marcas registradas
            $totalMarcas = $esp['presentes'] + $esp['ausentes'];
            $esp['pct_presentismo'] = $totalMarcas > 0
                ? round(($esp['presentes'] / $totalMarcas) * 100, 1)
                : null; // null indica sin marcas en el período
        }
        unset($esp);

        $dashboard1 = [
            'espacios' => $espacios,
            'totales' => [
                'cupo_maximo' => $totCupo,
                'matriculados' => $totMatriculados,
                'presentes' => $totPresentes,
                'ausentes' => $totAusentes,
                'pct_ocupacion_global' => $totCupo > 0 ? round(($totMatriculados / $totCupo) * 100, 1) : 0.0,
                'pct_presentismo_global' => ($totPresentes + $totAusentes) > 0 ? round(($totPresentes / ($totPresentes + $totAusentes)) * 100, 1) : null,
            ],
        ];

        // 3. Dashboard 2 — Distribución Bromatológica y Horas de Voluntariado
        // A) Bromatología: Raciones Estándar vs Especiales en el período
        $sqlD2R = "
            SELECT
                COALESCE(SUM(raciones_estandar), 0) AS total_estandar,
                COALESCE(SUM(raciones_especiales_alergia), 0) AS total_especiales,
                COALESCE(SUM(total_presentes), 0) AS total_raciones
            FROM orden_comedor
            WHERE fecha BETWEEN :desde AND :hasta
        ";
        $paramsD2R = [':desde' => $desde, ':hasta' => $hasta];
        if ($turno !== 'Todos') {
            $sqlD2R .= " AND turno = :turno";
            $paramsD2R[':turno'] = $turno;
        }
        $stmtD2R = $this->db->prepare($sqlD2R);
        $stmtD2R->execute($paramsD2R);
        $comedorTotals = $stmtD2R->fetch(PDO::FETCH_ASSOC);

        // Desglose Agregado Anónimo de Alérgenos (Ley 25.326: sin nombres de infantes ni diagnósticos)
        $alergiasAgregadas = $this->db->query("
            SELECT alergeno, COUNT(*) as cantidad
            FROM alergia_infante
            WHERE activa = 1
            GROUP BY alergeno
            ORDER BY cantidad DESC, alergeno ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // B) Horas de Voluntariado en el período
        $sqlHorasDia = "
            SELECT fecha, SUM(horas_trabajadas) AS total_horas, COUNT(DISTINCT id_voluntario) AS voluntarios_activos
            FROM jornada
            WHERE fecha BETWEEN :desde AND :hasta
              AND estado_jornada IN ('Cerrada', 'Regularizada')
            GROUP BY fecha
            ORDER BY fecha ASC
        ";
        $stmtH = $this->db->prepare($sqlHorasDia);
        $stmtH->execute([':desde' => $desde, ':hasta' => $hasta]);
        $horasPorDia = $stmtH->fetchAll(PDO::FETCH_ASSOC);

        $sqlHorasRol = "
            SELECT pv.funcion_operativa, SUM(j.horas_trabajadas) AS horas_totales, COUNT(DISTINCT j.id_voluntario) AS voluntarios
            FROM jornada j
            JOIN personal_voluntario pv ON j.id_voluntario = pv.id_voluntario
            WHERE j.fecha BETWEEN :desde AND :hasta
              AND j.estado_jornada IN ('Cerrada', 'Regularizada')
            GROUP BY pv.funcion_operativa
            ORDER BY horas_totales DESC
        ";
        $stmtHR = $this->db->prepare($sqlHorasRol);
        $stmtHR->execute([':desde' => $desde, ':hasta' => $hasta]);
        $horasPorRol = $stmtHR->fetchAll(PDO::FETCH_ASSOC);

        $totalHorasAcumuladas = 0.0;
        foreach ($horasPorDia as $h) {
            $totalHorasAcumuladas += (float)$h['total_horas'];
        }

        $dashboard2 = [
            'comedor' => [
                'total_estandar' => (int)($comedorTotals['total_estandar'] ?? 0),
                'total_especiales' => (int)($comedorTotals['total_especiales'] ?? 0),
                'total_raciones' => (int)($comedorTotals['total_raciones'] ?? 0),
                'alergias_agregadas' => $alergiasAgregadas,
            ],
            'voluntariado' => [
                'total_horas' => round($totalHorasAcumuladas, 1),
                'horas_por_dia' => $horasPorDia,
                'horas_por_rol' => $horasPorRol,
            ],
        ];

        renderView('dashboard/index', [
            'user' => $user,
            'admin' => $admin,
            'filtros' => [
                'desde' => $desde,
                'hasta' => $hasta,
                'turno' => $turno,
            ],
            'kpis' => $kpis,
            'dashboard1' => $dashboard1,
            'dashboard2' => $dashboard2,
        ]);
    }
}
