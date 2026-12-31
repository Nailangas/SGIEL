<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/SqlPortability.php';

/**
 * Agregación de métricas institucionales anonimizadas y snapshot de pólizas
 * para el Redactor Asistente (CU-42).
 */
final class AnnualReportMetrics
{
    public function __construct(private PDO $db) {}

    /** @return array<string, mixed> */
    public function collect(int $year, ?int $month = null): array
    {
        if ($month !== null && $month >= 1 && $month <= 12) {
            $startDate = sprintf('%04d-%02d-01', $year, $month);
            $endDate = date('Y-m-t', (int)strtotime($startDate));
        } else {
            $startDate = "{$year}-01-01";
            $endDate = "{$year}-12-31";
        }

        $qMat = $this->db->prepare('SELECT COUNT(DISTINCT id_infante) FROM matricula WHERE ciclo_lectivo = ?');
        $qMat->execute([$year]);
        $infantes = (int)$qMat->fetchColumn();

        $qHoras = $this->db->prepare("SELECT SUM(horas_trabajadas) FROM jornada WHERE fecha BETWEEN ? AND ? AND estado_jornada IN ('Cerrada', 'Regularizada')");
        $qHoras->execute([$startDate, $endDate]);
        $horas = (float)($qHoras->fetchColumn() ?: 0.00);

        $qRaciones = $this->db->prepare('SELECT SUM(total_presentes), SUM(raciones_especiales_alergia) FROM orden_comedor WHERE fecha BETWEEN ? AND ?');
        $qRaciones->execute([$startDate, $endDate]);
        $racRow = $qRaciones->fetch(PDO::FETCH_NUM);
        $totalRaciones = (int)($racRow[0] ?? 0);
        $racionesEspeciales = (int)($racRow[1] ?? 0);

        $espaciosActivos = (int)$this->safeScalar('SELECT COUNT(*) FROM espacio_formativo WHERE activo = 1');
        $cupoTotal = (int)$this->safeScalar('SELECT COALESCE(SUM(cupo_maximo), 0) FROM espacio_formativo WHERE activo = 1');
        $infantesSinSala = (int)$this->safeScalar(
            "SELECT COUNT(*) FROM infante i
             LEFT JOIN matricula m ON m.id_infante = i.id_infante AND m.estado_matricula = 'Vigente'
             WHERE i.estado_expediente = 'Activo' AND m.id_matricula IS NULL"
        );
        $listaEsperaPendiente = (int)$this->safeScalar(
            "SELECT COUNT(*) FROM lista_espera WHERE estado_espera IN ('En Cola FIFO', 'Vacante Notificada', 'Confirmada')"
        );

        $asistTotales = (int)$this->safeScalar('SELECT COUNT(*) FROM asistencia_infante WHERE fecha BETWEEN ? AND ?', [$startDate, $endDate]);
        $asistPresentes = (int)$this->safeScalar("SELECT COUNT(*) FROM asistencia_infante WHERE fecha BETWEEN ? AND ? AND estado_presentismo = 'Presente'", [$startDate, $endDate]);
        $presentismoPct = $asistTotales > 0 ? round(($asistPresentes / $asistTotales) * 100, 1) : 0.0;
        $retirosAnticipados = (int)$this->safeScalar('SELECT COUNT(*) FROM retiro_infante WHERE activo = 1 AND DATE(registrado_en) BETWEEN ? AND ?', [$startDate, $endDate]);

        $fichasMedicas = (int)$this->safeScalar('SELECT COUNT(*) FROM ficha_medica');
        $derivacionesCaps = (int)$this->safeScalar('SELECT COUNT(*) FROM ficha_medica WHERE derivacion_caps23 = 1');
        $vacunasAplicadas = (int)$this->safeScalar("SELECT COUNT(*) FROM vacuna_infante WHERE estado_vacunacion = 'Aplicada'");
        $vacunasPendientes = (int)$this->safeScalar("SELECT COUNT(*) FROM vacuna_infante WHERE estado_vacunacion = 'Pendiente'");
        $alergiasActivas = (int)$this->safeScalar('SELECT COUNT(*) FROM alergia_infante WHERE activa = 1');
        $aptosVigentes = (int)$this->safeScalar('SELECT COUNT(*) FROM apto_fisico WHERE fecha_vencimiento >= CURDATE()');
        $aptosVencidos = (int)$this->safeScalar('SELECT COUNT(*) FROM apto_fisico WHERE fecha_vencimiento < CURDATE()');
        $cardiogramas = (int)$this->safeScalar('SELECT COUNT(*) FROM estudio_cardiograma');
        $obsPedagogicas = (int)$this->safeScalar('SELECT COUNT(*) FROM observacion_pedagogica WHERE DATE(fecha_hora) BETWEEN ? AND ?', [$startDate, $endDate]);

        $voluntariosActivos = (int)$this->safeScalar('SELECT COUNT(*) FROM personal_voluntario WHERE activo = 1');
        $coberturasTurno = (int)$this->safeScalar('SELECT COUNT(*) FROM asignacion_sala_turno WHERE fecha_asignacion BETWEEN ? AND ?', [$startDate, $endDate]);
        $avisosInasistencia = (int)$this->safeScalar('SELECT COUNT(*) FROM aviso_inasistencia WHERE fecha_ausencia BETWEEN ? AND ?', [$startDate, $endDate]);
        $liquidacionesEmitidas = (int)$this->safeScalar('SELECT COUNT(*) FROM liquidacion WHERE fecha_desde >= ? AND fecha_hasta <= ?', [$startDate, $endDate]);
        $montoLiquidado = (float)$this->safeScalar('SELECT COALESCE(SUM(monto_total), 0) FROM liquidacion WHERE fecha_desde >= ? AND fecha_hasta <= ?', [$startDate, $endDate]);

        $espaciosPerfiles = [];
        $espaciosDetalle = [];
        try {
            $qEsp = $this->db->query("SELECT tipo_espacio, COUNT(*) AS cant, COALESCE(SUM(cupo_maximo), 0) AS cupo FROM espacio_formativo WHERE activo = 1 GROUP BY tipo_espacio ORDER BY tipo_espacio");
            foreach ($qEsp->fetchAll(PDO::FETCH_ASSOC) as $er) {
                $espaciosPerfiles[] = "{$er['tipo_espacio']}: {$er['cant']} espacio(s), {$er['cupo']} cupos";
            }
            $qEspDet = $this->db->query(
                "SELECT e.nombre_espacio, e.tipo_espacio, e.turno, e.cupo_maximo,
                        (SELECT COUNT(*) FROM matricula m WHERE m.id_espacio = e.id_espacio AND m.estado_matricula = 'Vigente') AS ocupados,
                        e.dias_semana, e.horario_inicio, e.horario_fin, e.duracion_horas
                 FROM espacio_formativo e WHERE e.activo = 1 ORDER BY e.tipo_espacio, e.nombre_espacio"
            );
            foreach ($qEspDet->fetchAll(PDO::FETCH_ASSOC) as $ed) {
                $tLbl = ($ed['turno'] ?? '') === 'Manana' ? 'Mañana' : (string)($ed['turno'] ?? '');
                $dias = trim((string)($ed['dias_semana'] ?? ''));
                $ini = !empty($ed['horario_inicio']) ? substr((string)$ed['horario_inicio'], 0, 5) : '';
                $fin = !empty($ed['horario_fin']) ? substr((string)$ed['horario_fin'], 0, 5) : '';
                $dur = isset($ed['duracion_horas']) ? rtrim(rtrim(number_format((float)$ed['duracion_horas'], 2, '.', ''), '0'), '.') : '';
                $sch = trim(($dias !== '' ? $dias : '') . ($ini !== '' && $fin !== '' ? " {$ini}-{$fin} hs" : '') . ($dur !== '' ? " ({$dur} hs)" : ''));
                $espaciosDetalle[] = "{$ed['nombre_espacio']} [{$ed['tipo_espacio']} · Turno {$tLbl}" . ($sch !== '' ? " · {$sch}" : '') . " · {$ed['ocupados']}/{$ed['cupo_maximo']} cupos]";
            }
        } catch (Throwable) {}

        return [
            'anio' => $year,
            'mes' => $month,
            'infantes_matriculados' => $infantes,
            'horas_voluntarias' => round($horas, 2),
            'raciones_comedor' => $totalRaciones,
            'raciones_especiales' => $racionesEspeciales,
            'espacios_activos' => $espaciosActivos,
            'cupo_total_activo' => $cupoTotal,
            'espacios_resumen' => implode('; ', $espaciosPerfiles),
            'espacios_detalle' => $espaciosDetalle,
            'infantes_sin_sala' => $infantesSinSala,
            'lista_espera_pendiente' => $listaEsperaPendiente,
            'asistencias_totales' => $asistTotales,
            'asistencias_presentes' => $asistPresentes,
            'presentismo_pct' => $presentismoPct,
            'retiros_anticipados' => $retirosAnticipados,
            'fichas_medicas' => $fichasMedicas,
            'derivaciones_caps23' => $derivacionesCaps,
            'vacunas_aplicadas' => $vacunasAplicadas,
            'vacunas_pendientes' => $vacunasPendientes,
            'alergias_activas' => $alergiasActivas,
            'aptos_vigentes' => $aptosVigentes,
            'aptos_vencidos' => $aptosVencidos,
            'cardiogramas' => $cardiogramas,
            'observaciones_pedagogicas' => $obsPedagogicas,
            'voluntarios_activos' => $voluntariosActivos,
            'coberturas_turno' => $coberturasTurno,
            'avisos_inasistencia' => $avisosInasistencia,
            'liquidaciones_emitidas' => $liquidacionesEmitidas,
            'monto_liquidado' => round($montoLiquidado, 2),
        ];
    }

    /** @return array<string, mixed> */
    public function policiesSnapshot(): array
    {
        $requiredCoverages = ['Edilicio EBY', 'Responsabilidad Civil', 'Accidentes Personales Voluntariado'];
        $settings = SqlPortability::hasTable($this->db, 'parametro_sistema') ? (new ParametroSistema($this->db))->current() : [];
        $alertDays = (int)($settings['alerta_seguro_dias'] ?? 15);

        $policyDisclaimer = 'Este listado no acredita ausencia de siniestros ni cobertura efectiva; no constituye una declaración legal automática y cualquier declaración requiere revisión humana.';
        if (!SqlPortability::hasTable($this->db, 'poliza_seguro')) {
            return [
                'policies' => [],
                'alert_days' => $alertDays,
                'expired_count' => 0,
                'expiring_count' => 0,
                'missing_coverages' => $requiredCoverages,
                'ddjj_text' => "ESTADO DE PÓLIZAS REGISTRADAS\nNo hay registros de pólizas consultables en este entorno.\n" . $policyDisclaimer,
            ];
        }

        $hasVersions = SqlPortability::hasTable($this->db, 'poliza_seguro_version');
        if ($hasVersions) {
            $sql = 'SELECT p.id_poliza, p.tipo_cobertura, p.estado_poliza, p.compania_aseguradora, p.numero_poliza,
                           p.fecha_vigencia_desde, p.fecha_vencimiento,
                           v.version AS ultima_version, v.capturado_en AS ultima_captura
                    FROM poliza_seguro p
                    LEFT JOIN poliza_seguro_version v ON v.id_version = (
                        SELECT pv.id_version FROM poliza_seguro_version pv
                        WHERE pv.id_poliza = p.id_poliza
                        ORDER BY pv.version DESC, pv.id_version DESC LIMIT 1
                    )
                    ORDER BY p.tipo_cobertura ASC, p.fecha_vencimiento DESC, p.id_poliza DESC';
        } else {
            $sql = 'SELECT id_poliza, tipo_cobertura, estado_poliza, compania_aseguradora, numero_poliza,
                           fecha_vigencia_desde, fecha_vencimiento
                    FROM poliza_seguro ORDER BY tipo_cobertura ASC, fecha_vencimiento DESC, id_poliza DESC';
        }

        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $today = date('Y-m-d');
        $limitDate = date('Y-m-d', strtotime('+' . max(0, $alertDays) . ' days'));

        $activeByCoverage = [];
        $expiredCount = 0;
        $expiringCount = 0;
        $latestByCoverage = [];

        foreach ($rows as $row) {
            $cov = (string)$row['tipo_cobertura'];
            $end = (string)($row['fecha_vencimiento'] ?? '');
            $status = (string)$row['estado_poliza'];
            if (!isset($latestByCoverage[$cov])) {
                $latestByCoverage[$cov] = $row;
            }
            if ($status === 'Vencida' || ($end !== '' && $end < $today)) {
                $expiredCount++;
            } elseif ($status === 'Proxima a Vencer' || ($end !== '' && $end <= $limitDate)) {
                $expiringCount++;
                if (!isset($activeByCoverage[$cov])) {
                    $activeByCoverage[$cov] = $row;
                }
            } else {
                if (!isset($activeByCoverage[$cov])) {
                    $activeByCoverage[$cov] = $row;
                }
            }
        }

        $missing = [];
        $lines = [];
        foreach ($requiredCoverages as $cov) {
            $rec = $activeByCoverage[$cov] ?? ($latestByCoverage[$cov] ?? null);
            if ($rec === null || !isset($activeByCoverage[$cov])) {
                $missing[] = $cov;
            }
            if ($rec) {
                $vto = !empty($rec['fecha_vencimiento']) ? date('d/m/Y', strtotime((string)$rec['fecha_vencimiento'])) : 'Sin vencimiento';
                $verNote = !empty($rec['ultima_version']) ? (' (v' . (int)$rec['ultima_version'] . ')') : '';
                $lines[] = sprintf(
                    '- %s: Póliza N° %s%s (%s) | Estado: %s | Vigencia hasta: %s',
                    $cov,
                    (string)($rec['numero_poliza'] ?? 'S/D'),
                    $verNote,
                    (string)($rec['compania_aseguradora'] ?? 'Aseguradora no informada'),
                    (string)$rec['estado_poliza'],
                    $vto
                );
            } else {
                $lines[] = "- {$cov}: SIN PÓLIZA ACTIVA REGISTRADA";
            }
        }

        $ddjjText = "ESTADO DE PÓLIZAS REGISTRADAS\nSe detalla el estado registrado de las pólizas de las categorías consultadas:\n" .
            implode("\n", $lines) . "\n" . $policyDisclaimer;

        return [
            'policies' => $rows,
            'alert_days' => $alertDays,
            'expired_count' => $expiredCount,
            'expiring_count' => $expiringCount,
            'missing_coverages' => $missing,
            'ddjj_text' => $ddjjText,
        ];
    }

    /** @param array<int, mixed> $params */
    private function safeScalar(string $sql, array $params = []): mixed
    {
        try {
            $q = $this->db->prepare($sql);
            $q->execute($params);
            return $q->fetchColumn() ?: 0;
        } catch (Throwable) {
            return 0;
        }
    }
}
