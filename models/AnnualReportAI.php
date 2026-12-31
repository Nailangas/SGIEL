<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAccessPolicy.php';

final class AnnualReportHistoryMissing extends PDOException {}

final class AnnualReportAI
{
    public const TEMPLATES = [
        'eby_mensual_jardin' => [
            'key' => 'eby_mensual_jardin',
            'label' => 'Informe Mensual Convenio EBY — Jardín Maternal "Rayito de Luz"',
            'short_label' => 'Informe Mensual EBY (Jardín)',
            'periodicidad' => 'Mensual',
            'descripcion' => 'Rendición mensual de actividades pedagógicas, asistencia, comedor y DDJJ de pólizas del Jardín Maternal para presentar ante EBY.',
            'normativa' => 'Convenio EBY — Rendición Mensual Semanas 1 a 5 y estado de pólizas registradas',
            'pdf_title' => 'INFORME MENSUAL CONVENIO EBY — JARDÍN MATERNAL "RAYITO DE LUZ"',
            'destinatario' => 'Sector Reasentamiento — Entidad Binacional Yacyretá (EBY)',
            'needs_meeting' => false,
            'needs_attendees' => false,
            'default_ddjj' => true,
        ],
        'eby_mensual_cooperacion' => [
            'key' => 'eby_mensual_cooperacion',
            'label' => 'Informe Mensual Convenio EBY — Cooperación Mutua (Desmalezamiento y Limpieza)',
            'short_label' => 'Informe Mensual EBY (Cooperación Mutua)',
            'periodicidad' => 'Mensual',
            'descripcion' => 'Rendición mensual de tareas de mantenimiento, desmalezamiento, limpieza edilicia y huerta comunitaria bajo el Convenio de Cooperación Mutua EBY.',
            'normativa' => 'Convenio EBY de Cooperación Mutua — Sector Reasentamiento EBY',
            'pdf_title' => 'INFORME MENSUAL CONVENIO EBY — COOPERACIÓN MUTUA (DESMALEZAMIENTO Y LIMPIEZA)',
            'destinatario' => 'Sector Reasentamiento — Entidad Binacional Yacyretá (EBY)',
            'needs_meeting' => false,
            'needs_attendees' => false,
            'default_ddjj' => true,
        ],
        'memoria_anual_dgpjrp' => [
            'key' => 'memoria_anual_dgpjrp',
            'label' => 'Memoria Anual Institucional (DGPJRP Misiones / EBY)',
            'short_label' => 'Memoria Anual Institucional (DGPJRP / EBY)',
            'periodicidad' => 'Anual',
            'descripcion' => 'Balance narrativo y cuantitativo de todo el ejercicio anual (impacto social, salud, educación y ODS 2030) exigido por Personas Jurídicas y EBY.',
            'normativa' => 'DGPJRP Misiones — Disposición N° 664/2022 (Sección ODS Agenda 2030)',
            'pdf_title' => 'MEMORIA ANUAL INSTITUCIONAL',
            'destinatario' => 'Dirección General de Personas Jurídicas y Registro Público (DGPJRP Misiones) y Entidad Binacional Yacyretá (EBY)',
            'needs_meeting' => false,
            'needs_attendees' => false,
            'default_ddjj' => true,
        ],
        'acta_convocatoria_dgpjrp' => [
            'key' => 'acta_convocatoria_dgpjrp',
            'label' => 'Acta de Convocatoria del Consejo de Administración (DGPJRP Misiones)',
            'short_label' => 'Acta de Convocatoria Consejo (DGPJRP)',
            'periodicidad' => 'Anual',
            'descripcion' => 'Documento formal para llamar a reunión anual del Consejo de Administración (fija fecha, hora, sede y orden del día con 15 días hábiles de anticipación).',
            'normativa' => 'DGPJRP Misiones — Art. 9°, Disposición N° 25/2025 (15 días hábiles previos Portal Web a distancia)',
            'pdf_title' => 'ACTA DE CONVOCATORIA DEL CONSEJO DE ADMINISTRACIÓN',
            'destinatario' => 'Consejo de Administración y DGPJRP Misiones (Portal Web a distancia)',
            'needs_meeting' => true,
            'needs_attendees' => false,
            'default_ddjj' => false,
        ],
        'circular_notificacion_dgpjrp' => [
            'key' => 'circular_notificacion_dgpjrp',
            'label' => 'Circular de Notificación de Reunión Anual (DGPJRP Misiones)',
            'short_label' => 'Circular Notificación Reunión Anual (DGPJRP)',
            'periodicidad' => 'Anual',
            'descripcion' => 'Nota/circular individual para avisar fehacientemente a los miembros del Consejo y fundadores sobre la convocatoria y el temario de la reunión anual.',
            'normativa' => 'DGPJRP Misiones — Comunicación fehaciente al Consejo de Administración y Miembros Fundadores',
            'pdf_title' => 'CIRCULAR DE NOTIFICACIÓN DE REUNIÓN ANUAL',
            'destinatario' => 'Miembros del Consejo de Administración y Miembros Fundadores',
            'needs_meeting' => true,
            'needs_attendees' => false,
            'default_ddjj' => false,
        ],
        'acta_reunion_especial_dgpjrp' => [
            'key' => 'acta_reunion_especial_dgpjrp',
            'label' => 'Acta de Reunión Anual Especial (DGPJRP Misiones)',
            'short_label' => 'Acta de Reunión Anual Especial (DGPJRP)',
            'periodicidad' => 'Anual',
            'descripcion' => 'Acta de cierre posterior a la reunión anual con los temas tratados, resoluciones y nómina de asistentes para transcribir al Libro de Actas rubricado.',
            'normativa' => 'DGPJRP Misiones — Libro de Actas rubricado y presentación digital 15 días hábiles posteriores (Art. 9°, Disp. N° 25/2025)',
            'pdf_title' => 'ACTA DE REUNIÓN ANUAL ESPECIAL',
            'destinatario' => 'Libro de Actas Rubricado — DGPJRP Misiones',
            'needs_meeting' => true,
            'needs_attendees' => true,
            'default_ddjj' => false,
        ],
    ];

    public const COMMUNITY_GLOSSARY = [
        'CAPS N° 23' => 'Centro de Atención Primaria de la Salud de referencia en el Barrio A-4 (atención primaria, control de niño sano y derivaciones sanitarias).',
        'Escuela Especial N° 45' => 'Institución educativa inclusiva articulada para acompañamiento y derivación pedagógica de infantes con necesidades especiales.',
        'INTA' => 'Instituto Nacional de Tecnología Agropecuaria (asistencia técnica y capacitación para la Huerta Educativa comunitaria).',
        'NENI 2007' => 'Núcleo Educativo de Nivel Inicial del Barrio A-4 (articulación pedagógica para transición al nivel inicial formal).',
        'Escuela N° 809' => 'Establecimiento educativo primario vecino del Barrio A-4 (articulación de trayectorias escolares e integración familiar).',
        'EBY' => 'Entidad Binacional Yacyretá (contraparte de Convenio Marco y Cooperación Mutua con Fundación "Esperanza de Luz", Personería Jurídica A-3288).',
    ];

    public const MONTH_NAMES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    private ?array $memoriaColsCache = null;
    private bool $lastGenerationUsedFallback = false;
    private string $lastOllamaDiagnostic = '';
    private string $lastUsedIaModel = '';

    public function __construct(private PDO $db, private ?Closure $transport = null) {}

    public static function templates(): array
    {
        return self::TEMPLATES;
    }

    public static function communityGlossary(): array
    {
        return self::COMMUNITY_GLOSSARY;
    }

    public static function normalizeTemplate(?string $key): string
    {
        $candidate = is_string($key) ? trim($key) : '';
        return isset(self::TEMPLATES[$candidate]) ? $candidate : 'memoria_anual_dgpjrp';
    }

    public static function normalizeMonth(string $templateKey, int $month): int
    {
        $tpl = self::TEMPLATES[self::normalizeTemplate($templateKey)];
        if ($tpl['periodicidad'] !== 'Mensual') {
            return 0;
        }
        if ($month >= 1 && $month <= 12) {
            return $month;
        }
        return (int)date('n');
    }

    public static function formatPeriodLabel(int $year, string $templateKey, int $month): string
    {
        $tpl = self::TEMPLATES[self::normalizeTemplate($templateKey)];
        if ($tpl['periodicidad'] === 'Mensual') {
            $m = self::normalizeMonth($templateKey, $month);
            return (self::MONTH_NAMES[$m] ?? ('Mes ' . $m)) . ' ' . $year . ' (Semanas 1 a 5)';
        }
        return 'Ciclo Institucional ' . $year;
    }

    public function didLastGenerationUseFallback(): bool
    {
        return $this->lastGenerationUsedFallback;
    }

    public function lastOllamaDiagnostic(): string
    {
        return $this->lastOllamaDiagnostic;
    }

    public function lastUsedIaModel(): string
    {
        return $this->lastUsedIaModel;
    }

    private function getMemoriaColumns(): array
    {
        if ($this->memoriaColsCache !== null) {
            return $this->memoriaColsCache;
        }
        $cols = [];
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $stmt = $this->db->query('PRAGMA table_info(memoria_anual_ia)');
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
                    $cols[] = (string)($col['name'] ?? '');
                }
            }
        } else {
            $stmt = $this->db->query('SHOW COLUMNS FROM memoria_anual_ia');
            if ($stmt) {
                $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
        }
        $this->memoriaColsCache = $cols;
        return $this->memoriaColsCache;
    }

    public function hasLevel1Columns(): bool
    {
        return in_array('tipo_plantilla', $this->getMemoriaColumns(), true);
    }

    private function hasTable(string $table): bool
    {
        if (class_exists('Database')) {
            return Database::hasTable($this->db, $table);
        }
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $q = $this->db->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name = ?");
            $q->execute([$table]);
            return (int)$q->fetchColumn() > 0;
        }
        $q = $this->db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $q->execute([$table]);
        return (int)$q->fetchColumn() > 0;
    }

    public function getMetrics(int $year, ?int $month = null): array
    {
        if ($month !== null && $month >= 1 && $month <= 12) {
            $startDate = sprintf('%04d-%02d-01', $year, $month);
            $endDate = date('Y-m-t', strtotime($startDate));
        } else {
            $startDate = "{$year}-01-01";
            $endDate = "{$year}-12-31";
        }

        // Total children matriculated in the year (aggregated count only, zero PII)
        $qMat = $this->db->prepare('SELECT COUNT(DISTINCT id_infante) FROM matricula WHERE ciclo_lectivo = ?');
        $qMat->execute([$year]);
        $infantes = (int)$qMat->fetchColumn();

        // Total volunteer hours worked
        $qHoras = $this->db->prepare("SELECT SUM(horas_trabajadas) FROM jornada WHERE fecha BETWEEN ? AND ? AND estado_jornada IN ('Cerrada', 'Regularizada')");
        $qHoras->execute([$startDate, $endDate]);
        $horas = (float)($qHoras->fetchColumn() ?: 0.00);

        // Total kitchen meals served
        $qRaciones = $this->db->prepare('SELECT SUM(total_presentes), SUM(raciones_especiales_alergia) FROM orden_comedor WHERE fecha BETWEEN ? AND ?');
        $qRaciones->execute([$startDate, $endDate]);
        $racRow = $qRaciones->fetch(PDO::FETCH_NUM);
        $totalRaciones = (int)($racRow[0] ?? 0);
        $racionesEspeciales = (int)($racRow[1] ?? 0);

        // Extended anonymized institutional metrics across all subsystems (fail-closed on minimal fixtures)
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

    public function getPoliciesSnapshot(): array
    {
        $requiredCoverages = ['Edilicio EBY', 'Responsabilidad Civil', 'Accidentes Personales Voluntariado'];
        $settings = $this->hasTable('parametro_sistema') ? (new ParametroSistema($this->db))->current() : [];
        $alertDays = (int)($settings['alerta_seguro_dias'] ?? 15);

        $policyDisclaimer = 'Este listado no acredita ausencia de siniestros ni cobertura efectiva; no constituye una declaración legal automática y cualquier declaración requiere revisión humana.';
        if (!$this->hasTable('poliza_seguro')) {
            return [
                'policies' => [],
                'alert_days' => $alertDays,
                'expired_count' => 0,
                'expiring_count' => 0,
                'missing_coverages' => $requiredCoverages,
                'ddjj_text' => "ESTADO DE PÓLIZAS REGISTRADAS\nNo hay registros de pólizas consultables en este entorno.\n" . $policyDisclaimer,
            ];
        }

        $hasVersions = $this->hasTable('poliza_seguro_version');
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

    public static function countBusinessDays(string $fromDate, string $toDate): ?int
    {
        $startTs = strtotime($fromDate);
        $endTs = strtotime($toDate);
        if ($startTs === false || $endTs === false) {
            return null;
        }
        $sign = 1;
        if ($endTs < $startTs) {
            [$startTs, $endTs] = [$endTs, $startTs];
            $sign = -1;
        }
        $days = 0;
        $cursor = strtotime('+1 day', $startTs);
        while ($cursor !== false && $cursor <= $endTs) {
            $dow = (int)date('N', $cursor);
            if ($dow <= 5) {
                $days++;
            }
            $cursor = strtotime('+1 day', $cursor);
        }
        return $days * $sign;
    }

    public function buildPreventiveChecklist(string $templateKey, string $rawNotes, array $complementary, array $policiesSummary): array
    {
        $templateKey = self::normalizeTemplate($templateKey);
        $tpl = self::TEMPLATES[$templateKey];
        $warnings = [];

        if (($policiesSummary['expired_count'] ?? 0) > 0 || !empty($policiesSummary['missing_coverages'])) {
            $missingTxt = !empty($policiesSummary['missing_coverages'])
                ? ' Coberturas sin cobertura vigente: ' . implode(', ', $policiesSummary['missing_coverages']) . '.'
                : '';
            $warnings[] = [
                'level' => 'warning',
                'code' => 'M10_POLIZAS_VENCIDAS',
                'title' => 'Pólizas M10 con estado vencido o faltante',
                'message' => 'Se detectaron ' . (int)($policiesSummary['expired_count'] ?? 0) . ' registro(s) de póliza vencidos en Módulo 10.' . $missingTxt . ' Revisá Seguros antes de presentar la DDJJ ante EBY.',
            ];
        } elseif (($policiesSummary['expiring_count'] ?? 0) > 0) {
            $warnings[] = [
                'level' => 'warning',
                'code' => 'M10_POLIZAS_PROXIMAS',
                'title' => 'Pólizas próximas a vencer (alerta ' . (int)($policiesSummary['alert_days'] ?? 15) . ' días)',
                'message' => 'Existen ' . (int)$policiesSummary['expiring_count'] . ' póliza(s) próximas a vencer según el umbral configurado en Módulo 10.',
            ];
        }

        if ($tpl['periodicidad'] === 'Mensual' && trim($rawNotes) === '') {
            $warnings[] = [
                'level' => 'info',
                'code' => 'NOTAS_CRUDAS_VACIAS',
                'title' => 'Notas Crudas vacías para informe mensual EBY',
                'message' => 'Cargá el relato libre de las Semanas 1 a 5 en "Notas Crudas" para enriquecer el Informe Mensual EBY.',
            ];
        }

        if ($tpl['needs_meeting']) {
            $fecha = trim((string)($complementary['reunion_fecha'] ?? ''));
            if ($fecha === '') {
                $warnings[] = [
                    'level' => 'warning',
                    'code' => 'DGPJRP_FECHA_REUNION_FALTANTE',
                    'title' => 'Fecha de Reunión Anual sin completar (DGPJRP)',
                    'message' => 'Art. 9° Disposición N° 25/2025 (DGPJRP Misiones): la comunicación previa debe realizarse con al menos 15 días hábiles de anticipación mediante Portal Web a distancia, y el acta posterior dentro de los 15 días hábiles siguientes.',
                ];
            } else {
                $bizDays = self::countBusinessDays(date('Y-m-d'), $fecha);
                if ($bizDays !== null && $bizDays < 15 && $templateKey !== 'acta_reunion_especial_dgpjrp') {
                    $warnings[] = [
                        'level' => 'warning',
                        'code' => 'DGPJRP_PLAZO_15_HABILES',
                        'title' => 'Plazo inferior a 15 días hábiles (Art. 9°, Disp. N° 25/2025)',
                        'message' => "Restan {$bizDays} día(s) hábil(es) hasta el " . date('d/m/Y', strtotime($fecha)) . ". Verificá el cumplimiento de los 15 días hábiles previos de notificación en Portal Web a distancia DGPJRP.",
                    ];
                }
            }
        }

        return $warnings;
    }

    private function sanitizeNoPiiForPrompt(string $text): string
    {
        if ($text === '') {
            return '';
        }
        // Strip formatted or raw Argentine DNI numbers (7-8 digits)
        $clean = preg_replace('/\b\d{1,2}\.?\d{3}\.?\d{3}\b/u', '[DNI_RESERVADO_LEY_25326]', $text) ?? $text;

        // Strip exact full-name combinations present in infant, tutor, or personnel tables (Ley N° 25.326)
        foreach (['infante', 'tutor', 'personal_voluntario'] as $table) {
            if (!$this->hasTable($table)) {
                continue;
            }
            try {
                $rows = $this->db->query("SELECT nombre, apellido, dni FROM {$table}")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $dni = trim((string)($row['dni'] ?? ''));
                    if ($dni !== '' && strlen($dni) >= 6) {
                        $clean = str_ireplace($dni, '[DNI_RESERVADO_LEY_25326]', $clean);
                    }
                    $fullA = trim((string)($row['nombre'] ?? '') . ' ' . (string)($row['apellido'] ?? ''));
                    $fullB = trim((string)($row['apellido'] ?? '') . ' ' . (string)($row['nombre'] ?? ''));
                    foreach ([$fullA, $fullB] as $fullName) {
                        if (strlen($fullName) >= 5 && str_contains($fullName, ' ')) {
                            $clean = str_ireplace($fullName, '[NOMBRE_RESERVADO_LEY_25326]', $clean);
                        }
                    }
                }
            } catch (Throwable $e) {
                // Stripped fixtures without these columns simply continue safely
            }
        }
        return $clean;
    }

    /**
     * Definición de bloques cuantitativos tildables por plantilla con su referencia de obligatoriedad.
     *
     * @return array<string, array{label:string, level:string, default:bool}>
     */
    public static function defaultBlocksForTemplate(string $templateKey): array
    {
        $key = self::normalizeTemplate($templateKey);
        if ($key === 'eby_mensual_jardin') {
            return [
                'matricula_salas' => ['label' => 'Matrícula, Salas y Cupos', 'level' => 'Obligatorio', 'default' => true],
                'asistencia_comedor' => ['label' => 'Asistencia, Comedor y Retiros', 'level' => 'Obligatorio', 'default' => true],
                'salud_preventiva' => ['label' => 'Salud Preventiva, Vacunas y CAPS 23', 'level' => 'Recomendado', 'default' => true],
                'voluntariado_gestion' => ['label' => 'Voluntariado, Horas y Liquidaciones', 'level' => 'Recomendado', 'default' => true],
            ];
        }
        if ($key === 'eby_mensual_cooperacion') {
            return [
                'voluntariado_gestion' => ['label' => 'Voluntariado, Horas y Gestión', 'level' => 'Obligatorio', 'default' => true],
                'asistencia_comedor' => ['label' => 'Asistencia y Comedor', 'level' => 'Opcional', 'default' => false],
                'matricula_salas' => ['label' => 'Matrícula y Salas', 'level' => 'Opcional', 'default' => false],
                'salud_preventiva' => ['label' => 'Salud Preventiva', 'level' => 'Opcional', 'default' => false],
            ];
        }
        if ($key === 'memoria_anual_dgpjrp') {
            return [
                'matricula_salas' => ['label' => 'Matrícula, Salas y Cupos', 'level' => 'Obligatorio', 'default' => true],
                'asistencia_comedor' => ['label' => 'Asistencia, Comedor y Retiros', 'level' => 'Obligatorio', 'default' => true],
                'salud_preventiva' => ['label' => 'Salud Preventiva, Vacunas y CAPS 23', 'level' => 'Recomendado', 'default' => true],
                'voluntariado_gestion' => ['label' => 'Voluntariado, Horas y Liquidaciones', 'level' => 'Obligatorio', 'default' => true],
            ];
        }
        return [];
    }

    public function generateDraftWithOllama(int $year, ?string $model = null, ?int $actorUserId = null, array $options = []): string
    {
        $hasLevel1 = $this->hasLevel1Columns();
        $isLegacyCall = ($options === [] && !$hasLevel1);

        $templateKey = self::normalizeTemplate($options['tipo_plantilla'] ?? null);
        $tpl = self::TEMPLATES[$templateKey];
        $month = self::normalizeMonth($templateKey, (int)($options['periodo_mes'] ?? 0));
        $periodLabel = self::formatPeriodLabel($year, $templateKey, $month);

        $this->assertNoDiscardedReport($year, false, $templateKey, $month);
        $initialReport = $hasLevel1
            ? $this->getDocument($year, $templateKey, $month)
            : $this->getReport($year);

        if ($initialReport && $initialReport['estado_documento'] === 'Aprobado Oficial') {
            throw new DomainException('La memoria oficial requiere reapertura auditada.');
        }

        $settings = (new ParametroSistema($this->db))->current();
        $model ??= $settings['ia_modelo'];
        $timeout = max(1, (int)$settings['ia_timeout_segundos']);

        $rawNotes = trim((string)($options['notas_crudas'] ?? ($initialReport['notas_crudas'] ?? '')));
        $includeDdjj = array_key_exists('incluir_ddjj_polizas', $options)
            ? (bool)$options['incluir_ddjj_polizas']
            : (bool)($tpl['default_ddjj']);
        $includeMetrics = array_key_exists('incluir_cuadros_estadisticos', $options)
            ? (bool)$options['incluir_cuadros_estadisticos']
            : $isLegacyCall;
        $complementary = is_array($options['datos_complementarios'] ?? null)
            ? $options['datos_complementarios']
            : [];

        $hasExplicitBlocks = isset($complementary['bloques_incluidos']) && is_array($complementary['bloques_incluidos']);
        $effectiveIncludeMetrics = $includeMetrics || ($hasExplicitBlocks && count($complementary['bloques_incluidos']) > 0);

        $metrics = $effectiveIncludeMetrics
            ? $this->getMetrics($year, $tpl['periodicidad'] === 'Mensual' ? $month : null)
            : [
                'anio' => $year,
                'mes' => $tpl['periodicidad'] === 'Mensual' ? $month : null,
                'infantes_matriculados' => 0,
                'horas_voluntarias' => 0.0,
                'raciones_comedor' => 0,
                'raciones_especiales' => 0,
            ];

        $policiesSnapshot = $includeDdjj ? $this->getPoliciesSnapshot() : null;
        $prompt = $this->buildStructuredPrompt(
            $year,
            $templateKey,
            $month,
            $periodLabel,
            $rawNotes,
            $includeDdjj,
            $effectiveIncludeMetrics,
            $metrics,
            $policiesSnapshot,
            $complementary,
            $isLegacyCall
        );

        $this->lastGenerationUsedFallback = false;
        $this->lastOllamaDiagnostic = '';
        $this->lastUsedIaModel = (string)$model;

        $encodePayload = static function (string $targetModel, bool $includeOptions) use ($prompt): string {
            $data = [
                'model' => $targetModel,
                'prompt' => $prompt,
                'stream' => false,
            ];
            if ($includeOptions) {
                $data['options'] = [
                    'num_predict' => 750,
                    'temperature' => 0.35,
                ];
            }
            return json_encode($data, JSON_THROW_ON_ERROR);
        };

        $provider = is_string($options['provider'] ?? null) ? strtolower(trim($options['provider'])) : 'ollama';
        $httpCode = 200;
        $errno = 0;
        $response = false;
        $err = '';

        if ($provider !== 'ollama' && $this->transport === null) {
            require_once dirname(__DIR__) . '/services/AiProviderAdapter.php';
            $adapter = new AiProviderAdapter();
            $adapterConfig = is_array($options['provider_config'] ?? null) ? $options['provider_config'] : [];
            $res = $adapter->generate($provider, $prompt, (string)$model, $timeout, $adapterConfig);
            if ($res['ok'] && $res['text'] !== '') {
                $response = json_encode(['response' => $res['text']], JSON_THROW_ON_ERROR);
            } else {
                $err = $res['error'] !== '' ? $res['error'] : 'Proveedor IA no disponible';
            }
        } elseif ($this->transport !== null) {
            $payload = $encodePayload((string)$model, false);
            [$response, $err] = ($this->transport)($payload, $timeout);
        } else {
            $effectiveTimeout = max(60, $timeout);
            @set_time_limit(max(90, $effectiveTimeout + 30));
            $payload = $encodePayload((string)$model, true);
            [$response, $err, $errno, $httpCode, $baseOrigin] = $this->callOllamaGenerate($payload, $effectiveTimeout);

            // Si el modelo configurado no existe (HTTP 404), intentar con un modelo instalado en /api/tags
            if ($httpCode === 404 && class_exists('ParametroSistema')) {
                $tagsInfo = ParametroSistema::detectOllamaModels($baseOrigin . '/api/tags', 2);
                $fallbackModel = $this->pickInstalledOllamaModel((string)$model, $tagsInfo['installed'] ?? []);
                if ($fallbackModel !== null && $fallbackModel !== $model) {
                    $this->lastUsedIaModel = $fallbackModel;
                    $retryPayload = $encodePayload($fallbackModel, true);
                    [$response, $err, $errno, $httpCode] = $this->callOllamaGenerate($retryPayload, $effectiveTimeout, $baseOrigin);
                }
            }
        }

        $decoded = ($response !== false && $err === '' && ($this->transport !== null || $httpCode < 400))
            ? json_decode((string)$response, true)
            : null;
        $validResponse = is_array($decoded) && is_string($decoded['response'] ?? null) && trim($decoded['response']) !== '';

        if (!$validResponse) {
            $this->lastGenerationUsedFallback = true;
            if ($this->transport === null) {
                $this->lastOllamaDiagnostic = $this->describeOllamaFailure(
                    (string)$this->lastUsedIaModel,
                    $effectiveTimeout ?? $timeout,
                    $response,
                    $err,
                    $errno,
                    $httpCode
                );
            }
            $draft = $this->buildOfflineFallbackDraft(
                $year,
                $templateKey,
                $periodLabel,
                $rawNotes,
                $includeDdjj,
                $effectiveIncludeMetrics,
                $metrics,
                $policiesSnapshot,
                $complementary,
                $isLegacyCall
            );
        } else {
            $draft = $decoded['response'];
        }

        // Lock and compare the complete pre-transport row before writing.
        $this->db->beginTransaction();
        try {
            if ($hasLevel1) {
                $lock = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ? AND tipo_plantilla = ? AND periodo_mes = ?' . $this->lockSuffix());
                $lock->execute([$year, $templateKey, $month]);
            } else {
                $lock = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ?' . $this->lockSuffix());
                $lock->execute([$year]);
            }
            $current = $lock->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($current !== $initialReport) {
                throw new DomainException('La memoria cambió durante la generación.');
            }

            if ($hasLevel1) {
                $qCheck = $this->db->prepare('SELECT id_memoria FROM memoria_anual_ia WHERE anio_ejercicio = ? AND tipo_plantilla = ? AND periodo_mes = ?');
                $qCheck->execute([$year, $templateKey, $month]);
            } else {
                $qCheck = $this->db->prepare('SELECT id_memoria FROM memoria_anual_ia WHERE anio_ejercicio = ?');
                $qCheck->execute([$year]);
            }
            $idMemoria = $qCheck->fetchColumn();

            $complementaryJson = $complementary !== []
                ? json_encode($complementary, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : null;
            $fallbackFlag = $this->lastGenerationUsedFallback ? 1 : 0;

            if ($idMemoria) {
                if ($hasLevel1) {
                    $upd = $this->db->prepare(
                        'UPDATE memoria_anual_ia
                         SET periodo_etiqueta = ?, prompt_metricas_anonimas = ?, notas_crudas = ?,
                             incluir_ddjj_polizas = ?, incluir_cuadros_estadisticos = ?,
                             datos_complementarios_json = ?, generado_fallback = ?,
                             borrador_generado_ollama = ?, texto_final_editado = NULL,
                             estado_documento = "Borrador Preliminar", declaracion_revision_humana = 0,
                             aprobado_por_directora = NULL, fecha_hora_aprobacion = NULL
                         WHERE id_memoria = ? AND estado_documento <> "Descartado"'
                    );
                    $upd->execute([
                        $periodLabel,
                        $prompt,
                        $rawNotes !== '' ? $rawNotes : null,
                        $includeDdjj ? 1 : 0,
                        $includeMetrics ? 1 : 0,
                        $complementaryJson,
                        $fallbackFlag,
                        $draft,
                        $idMemoria,
                    ]);
                } elseif (in_array('texto_final_editado', $this->getMemoriaColumns(), true)) {
                    $upd = $this->db->prepare(
                        'UPDATE memoria_anual_ia
                         SET prompt_metricas_anonimas = ?, borrador_generado_ollama = ?, texto_final_editado = NULL,
                             estado_documento = "Borrador Preliminar", declaracion_revision_humana = 0,
                             aprobado_por_directora = NULL, fecha_hora_aprobacion = NULL
                         WHERE id_memoria = ? AND estado_documento <> "Descartado"'
                    );
                    $upd->execute([$prompt, $draft, $idMemoria]);
                } else {
                    $upd = $this->db->prepare(
                        'UPDATE memoria_anual_ia
                         SET prompt_metricas_anonimas = ?, borrador_generado_ollama = ?,
                             estado_documento = "Borrador Preliminar", declaracion_revision_humana = 0
                         WHERE id_memoria = ? AND estado_documento <> "Descartado"'
                    );
                    $upd->execute([$prompt, $draft, $idMemoria]);
                }
                // The guard is repeated after transport; a concurrent discard must win.
                $this->assertNoDiscardedReport($year, false, $templateKey, $month);
            } else {
                if ($hasLevel1) {
                    $ins = $this->db->prepare(
                        'INSERT INTO memoria_anual_ia
                         (anio_ejercicio, tipo_plantilla, periodo_mes, periodo_etiqueta, prompt_metricas_anonimas,
                          notas_crudas, incluir_ddjj_polizas, incluir_cuadros_estadisticos, datos_complementarios_json,
                          generado_fallback, borrador_generado_ollama, estado_documento)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Borrador Preliminar")'
                    );
                    $ins->execute([
                        $year,
                        $templateKey,
                        $month,
                        $periodLabel,
                        $prompt,
                        $rawNotes !== '' ? $rawNotes : null,
                        $includeDdjj ? 1 : 0,
                        $includeMetrics ? 1 : 0,
                        $complementaryJson,
                        $fallbackFlag,
                        $draft,
                    ]);
                } else {
                    $ins = $this->db->prepare(
                        'INSERT INTO memoria_anual_ia (anio_ejercicio, prompt_metricas_anonimas, borrador_generado_ollama, estado_documento)
                         VALUES (?, ?, ?, "Borrador Preliminar")'
                    );
                    $ins->execute([$year, $prompt, $draft]);
                }
                $idMemoria = (int)$this->db->lastInsertId();
            }

            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $audit->execute([
                $actorUserId,
                'Generar Borrador Memoria IA',
                'memoria_anual_ia',
                (int)$idMemoria,
                json_encode([
                    'anio_ejercicio' => $year,
                    'tipo_plantilla' => $templateKey,
                    'periodo_mes' => $month,
                    'modelo' => $model,
                    'fallback' => $this->lastGenerationUsedFallback,
                    'metricas' => $metrics,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);

            $this->db->commit();
            return $draft;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function buildStructuredPrompt(
        int $year,
        string $templateKey,
        int $month,
        string $periodLabel,
        string $rawNotes,
        bool $includeDdjj,
        bool $includeMetrics,
        array $metrics,
        ?array $policiesSnapshot,
        array $complementary,
        bool $isLegacyCall
    ): string {
        if ($isLegacyCall) {
            return "Actúa como redactor institucional para la Fundación 'Esperanza de Luz' (Barrio A-4, Posadas, Misiones). " .
                "Redacta un borrador profesional, formal y emotivo para la Memoria Anual {$year} basado en las siguientes métricas institucionales anónimas:\n" .
                "- Niños matriculados atendidos: {$metrics['infantes_matriculados']}\n" .
                "- Horas de servicio voluntario y cuidado brindadas: {$metrics['horas_voluntarias']} horas\n" .
                "- Raciones de almuerzo servidas: {$metrics['raciones_comedor']} (incluyendo {$metrics['raciones_especiales']} menús especiales por alergias)\n\n" .
                "Estructura el informe en: 1. Introducción y Misión, 2. Logros Pedagógicos y Comunitarios, 3. Seguridad Alimentaria y Cuidados, 4. Conclusión y Agradecimientos.";
        }

        $tpl = self::TEMPLATES[$templateKey];
        $glossaryLines = [];
        foreach (self::COMMUNITY_GLOSSARY as $term => $desc) {
            $glossaryLines[] = "- {$term}: {$desc}";
        }
        $cleanNotes = $this->sanitizeNoPiiForPrompt($rawNotes);

        $parts = [];
        $parts[] = "(A) ROL Y DIRECTIVAS DE PLANTILLA\n" .
            "- PRIORIDAD DE CORRECCIÓN HUMANA: Si en las 'Notas Crudas / Relato Libre' la Directora aclara, modifica o corrige alguna cifra operativa (por ejemplo cantidad de asistentes, raciones, voluntarios u horas), priorizá y usá esa cifra indicada en sus notas por encima del conteo automático del sistema.\n" .
            "Actúa como Secretario Administrativo Institucional de la Fundación 'Esperanza de Luz' (Barrio A-4, Posadas, Misiones — Personería Jurídica A-3288, Jardín Maternal 'Rayito de Luz' y Huerta Educativa).\n" .
            "Documento solicitado: {$tpl['label']}\n" .
            "Destinatario oficial: {$tpl['destinatario']}\n" .
            "Marco normativo: {$tpl['normativa']}\n" .
            "Estilo exigido: prosa formal administrativa argentina (Posadas, Misiones), sobria, verificable y estrictamente confidencial conforme Ley Nacional N° 25.326 (PROHIBIDO mencionar nombres propios o DNI de infantes, tutores o personal).";

        $periodBlock = "(B) PERÍODO Y DESGLOSE\nPeríodo informado: {$periodLabel} (Ejercicio {$year}).\n";
        if ($tpl['periodicidad'] === 'Mensual') {
            $periodBlock .= "Estructura cronológica requerida: Desglose explícito por Semana 1, Semana 2, Semana 3, Semana 4 y Semana 5 (si aplica al calendario mensual).\n";
        } elseif ($templateKey === 'memoria_anual_dgpjrp') {
            $periodBlock .= "Sección normativa obligatoria: Incluir apartado específico de vinculación con Objetivos de Desarrollo Sostenible (ODS Agenda 2030) conforme Disposición N° 664/2022 DGPJRP Misiones.\n";
        }
        if ($tpl['needs_meeting']) {
            $fecha = trim((string)($complementary['reunion_fecha'] ?? ''));
            $hora = trim((string)($complementary['reunion_hora'] ?? ''));
            $lugar = trim((string)($complementary['reunion_lugar'] ?? 'Sede Fundación Esperanza de Luz, Barrio A-4, Posadas, Misiones'));
            $ordenDia = $this->sanitizeNoPiiForPrompt(trim((string)($complementary['orden_dia'] ?? '')));
            $periodBlock .= "Datos de reunión institucional:\n" .
                "- Fecha prevista: " . ($fecha !== '' ? date('d/m/Y', strtotime($fecha)) : '[A definir por Dirección]') . "\n" .
                "- Horario: " . ($hora !== '' ? $hora . ' hs' : '[A definir]') . "\n" .
                "- Lugar / Modalidad: {$lugar}\n" .
                ($ordenDia !== '' ? "- Orden del Día / Temario:\n{$ordenDia}\n" : '') .
                "Recordatorio legal Art. 9°, Disposición N° 25/2025 DGPJRP Misiones: convocatoria previa con 15 días hábiles vía Portal Web a distancia y presentación posterior del acta dentro de los 15 días hábiles.";
            if ($tpl['needs_attendees']) {
                $asistentes = $this->sanitizeNoPiiForPrompt(trim((string)($complementary['nomina_asistentes'] ?? '')));
                $periodBlock .= "\n- Nómina institucional de miembros del Consejo presentes:\n" . ($asistentes !== '' ? $asistentes : '[Registrar cargos y asistencia según Libro de Actas rubricado]');
            }
        }
        $parts[] = trim($periodBlock);

        $parts[] = "(C) NOTAS CRUDAS / RELATO LIBRE DE DIRECCIÓN (ANONIMIZADO)\n" .
            ($cleanNotes !== '' ? $cleanNotes : 'Sin notas libres cargadas; estructurar el documento formal según la plantilla oficial y los bloques habilitados.');

        $parts[] = "(D) GLOSARIO COMUNITARIO BARRIO A-4 (REFERENCIA OBLIGATORIA)\n" . implode("\n", $glossaryLines);

        $optionalBlocks = [];
        if ($includeDdjj && $policiesSnapshot !== null) {
            $optionalBlocks[] = "Bloque habilitado 1 — " . $policiesSnapshot['ddjj_text'];
        }
        if ($includeMetrics) {
            $extLines = [
                "- Infantes matriculados en el ciclo: {$metrics['infantes_matriculados']} (pendientes de sala: " . (int)($metrics['infantes_sin_sala'] ?? 0) . ", en lista de espera FIFO: " . (int)($metrics['lista_espera_pendiente'] ?? 0) . ")",
                "- Espacios formativos activos: " . (int)($metrics['espacios_activos'] ?? 0) . " (cupo total: " . (int)($metrics['cupo_total_activo'] ?? 0) . ")" . (!empty($metrics['espacios_resumen']) ? " [{$metrics['espacios_resumen']}]" : ''),
                (!empty($metrics['espacios_detalle']) ? "- Detalle de salas, talleres y horarios vigentes: " . implode(' | ', $metrics['espacios_detalle']) : ''),
                "- Asistencia en período: " . (int)($metrics['asistencias_presentes'] ?? 0) . " presentes sobre " . (int)($metrics['asistencias_totales'] ?? 0) . " registros (" . ($metrics['presentismo_pct'] ?? 0) . "% presentismo; retiros anticipados: " . (int)($metrics['retiros_anticipados'] ?? 0) . ")",
                "- Horas netas de servicio voluntario y cuidado: {$metrics['horas_voluntarias']} horas (personal activo: " . (int)($metrics['voluntarios_activos'] ?? 0) . "; coberturas de sala: " . (int)($metrics['coberturas_turno'] ?? 0) . "; liquidaciones emitidas: " . (int)($metrics['liquidaciones_emitidas'] ?? 0) . ")",
                "- Raciones de comedor escolar servidas: {$metrics['raciones_comedor']} (incluyendo {$metrics['raciones_especiales']} menús especiales por alergias; alergias activas registradas: " . (int)($metrics['alergias_activas'] ?? 0) . ")",
                "- Salud preventiva y pedagogía: " . (int)($metrics['fichas_medicas'] ?? 0) . " fichas médicas, " . (int)($metrics['derivaciones_caps23'] ?? 0) . " derivaciones CAPS N° 23, " . (int)($metrics['vacunas_aplicadas'] ?? 0) . " vacunas aplicadas / " . (int)($metrics['vacunas_pendientes'] ?? 0) . " pendientes, " . (int)($metrics['aptos_vigentes'] ?? 0) . " aptos vigentes / " . (int)($metrics['aptos_vencidos'] ?? 0) . " vencidos, " . (int)($metrics['cardiogramas'] ?? 0) . " cardiogramas y " . (int)($metrics['observaciones_pedagogicas'] ?? 0) . " observaciones pedagógicas",
            ];
            $optionalBlocks[] = "Bloque habilitado 2 — CUADROS ESTADÍSTICOS OPERATIVOS ANÓNIMOS ({$periodLabel}):\n" . implode("\n", $extLines);
        }
        if ($optionalBlocks !== []) {
            $parts[] = "(E) BLOQUES COMPLEMENTARIOS HABILITADOS\n" . implode("\n\n", $optionalBlocks);
        } else {
            $parts[] = "(E) BLOQUES COMPLEMENTARIOS HABILITADOS\nSolo redacción narrativa institucional; no se incluyeron cuadros estadísticos ni DDJJ automática.";
        }

        return implode("\n\n", $parts);
    }

    /**
     * @return array{0: string|false, 1: string, 2: int, 3: int, 4: string}
     */
    private function callOllamaGenerate(string $payload, int $timeout, ?string $forcedOrigin = null): array
    {
        $origins = $forcedOrigin !== null ? [$forcedOrigin] : ['http://127.0.0.1:11434', 'http://localhost:11434'];
        $last = [false, 'No se pudo inicializar cURL.', 0, 0, $origins[0]];

        foreach ($origins as $origin) {
            $ch = curl_init($origin . '/api/generate');
            if ($ch === false) {
                continue;
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            ]);
            $response = curl_exec($ch);
            $err = curl_error($ch);
            $errno = curl_errno($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $last = [$response, $err, $errno, $httpCode, $origin];
            if ($errno !== 7 && $response !== false) {
                break;
            }
        }
        return $last;
    }

    /**
     * @param list<array{name: string}> $installed
     */
    private function pickInstalledOllamaModel(string $requested, array $installed): ?string
    {
        if ($installed === []) {
            return null;
        }
        $names = array_values(array_filter(array_map(static fn(array $m): string => (string)($m['name'] ?? ''), $installed)));
        if ($names === []) {
            return null;
        }
        if (in_array($requested, $names, true)) {
            return $requested;
        }
        $base = explode(':', $requested, 2)[0];
        foreach ($names as $name) {
            if ($base !== '' && str_starts_with($name, $base)) {
                return $name;
            }
        }
        return $names[0];
    }

    private function describeOllamaFailure(string $model, int $timeout, string|false $response, string $err, int $errno, int $httpCode): string
    {
        if ($errno === 28 || stripos($err, 'timed out') !== false) {
            return "Ollama excedió el tiempo límite de {$timeout}s generando con '{$model}'. Probá subir el tiempo máximo en Configuración o elegir un modelo más liviano (ej. llama3.2:3b).";
        }
        if ($errno === 7 || ($response === false && $httpCode === 0)) {
            return 'No se detectó el servicio de Ollama encendido en el puerto 11434 (iniciá Ollama en Windows antes de generar).';
        }
        if ($httpCode >= 400) {
            $errJson = is_string($response) ? json_decode($response, true) : null;
            $apiError = is_array($errJson) && is_string($errJson['error'] ?? null) ? trim($errJson['error']) : '';
            if ($httpCode === 404 || stripos($apiError, 'not found') !== false) {
                return "El modelo '{$model}' no está descargado en Ollama. Ejecutá 'ollama pull {$model}' o seleccioná un modelo instalado.";
            }
            return 'Ollama respondió HTTP ' . $httpCode . ($apiError !== '' ? " ({$apiError})" : '') . '.';
        }
        if ($err !== '') {
            return 'Error de comunicación con Ollama: ' . $err;
        }
        return 'Ollama devolvió una respuesta vacía o inválida.';
    }

    private function buildOfflineFallbackDraft(
        int $year,
        string $templateKey,
        string $periodLabel,
        string $rawNotes,
        bool $includeDdjj,
        bool $includeMetrics,
        array $metrics,
        ?array $policiesSnapshot,
        array $complementary,
        bool $isLegacyCall
    ): string {
        if ($isLegacyCall) {
            return "FUNDACIÓN 'ESPERANZA DE LUZ' — POSADAS, MISIONES\n" .
                "MEMORIA ANUAL INSTITUCIONAL (EJERCICIO {$year})\n\n" .
                "1. INTRODUCCIÓN Y PROPÓSITO\n" .
                "Durante el ciclo {$year}, la Fundación 'Esperanza de Luz' continuó su labor de contención social, educativa y nutricional en el Barrio A-4 de Posadas, Misiones, brindando un entorno seguro bajo estricta cadena de custodia para los niños y sus familias.\n\n" .
                "2. LOGROS Y GESTIÓN OPERATIVA\n" .
                "A lo largo del período se registraron {$metrics['infantes_matriculados']} infantes matriculados en nuestras salitas y talleres. El cuerpo de voluntariado y auxiliares dedicó un total de {$metrics['horas_voluntarias']} horas netas de servicio comprometido.\n\n" .
                "3. SEGURIDAD ALIMENTARIA Y NUTRICIÓN\n" .
                "Se elaboraron y sirvieron {$metrics['raciones_comedor']} raciones de comedor escolar, de las cuales {$metrics['raciones_especiales']} correspondieron a dietas adaptadas por alergias e intolerancias alimentarias conforme a los protocolos médicos institucionales.\n\n" .
                "4. AGRADECIMIENTOS Y CIERRE\n" .
                "Agradecemos a la comunidad, a las familias y al personal por hacer posible otro año de esperanza y dedicación.";
        }

        $tpl = self::TEMPLATES[$templateKey];
        $cleanNotes = $this->sanitizeNoPiiForPrompt($rawNotes);
        $sections = [];
        $sections[] = "FUNDACIÓN \"ESPERANZA DE LUZ\" — POSADAS, MISIONES (PERSONERÍA JURÍDICA A-3288)\n" .
            mb_strtoupper($tpl['pdf_title'], 'UTF-8') . " — {$periodLabel}\n" .
            "Destinatario: {$tpl['destinatario']}\n" .
            "Marco normativo: {$tpl['normativa']}";

        switch ($templateKey) {
            case 'eby_mensual_jardin':
                $sections[] = "1. OBJETO DEL INFORME Y ARTICULACIÓN TERRITORIAL\n" .
                    "Por la presente se eleva al Sector Reasentamiento de la Entidad Binacional Yacyretá (EBY) la rendición mensual correspondiente a {$periodLabel} del Jardín Maternal \"Rayito de Luz\" y su Huerta Educativa en el Barrio A-4 de Posadas, Misiones, con articulación comunitaria junto a CAPS N° 23, NENI 2007, Escuela N° 809, Escuela Especial N° 45 e INTA.";
                $sections[] = "2. DESGLOSE CRONOLÓGICO DE ACTIVIDADES (SEMANAS 1 A 5)\n" .
                    ($cleanNotes !== ''
                        ? "Relato administrativo del período organizado para revisión de Dirección:\n{$cleanNotes}"
                        : "- Semana 1: Recepción, control de asistencia y acompañamiento pedagógico inicial.\n- Semana 2: Talleres educativos, alimentación cuidada y huerta comunitaria.\n- Semana 3: Seguimiento sanitario preventivo en articulación con CAPS N° 23 y NENI 2007.\n- Semana 4: Actividades lúdicas, contención familiar y mantenimiento preventivo de salas.\n- Semana 5: Cierre mensual de registros operativos y evaluación institucional.");
                break;

            case 'eby_mensual_cooperacion':
                $sections[] = "1. INFORME DE COOPERACIÓN MUTUA — DESMALEZAMIENTO Y LIMPIEZA\n" .
                    "En cumplimiento del Convenio de Cooperación Mutua suscripto con el Sector Reasentamiento de la Entidad Binacional Yacyretá (EBY), se informa el cumplimiento de las tareas de desmalezamiento, limpieza, higiene perimetral y mantenimiento preventivo correspondientes a {$periodLabel} en el predio institucional de Barrio A-4, Posadas, Misiones.";
                $sections[] = "2. CRONOGRAMA OPERATIVO SEMANAL (SEMANAS 1 A 5)\n" .
                    ($cleanNotes !== ''
                        ? "Detalle de frentes de trabajo ejecutados según reporte interno:\n{$cleanNotes}"
                        : "- Semana 1: Desmalezamiento y limpieza de acceso principal y patios.\n- Semana 2: Mantenimiento de perímetro, cunetas y sector de Huerta Educativa (articulación INTA).\n- Semana 3: Higienización integral de áreas comunes y disposición segura de residuos verdes.\n- Semana 4: Control preventivo de plagas, reposición de limpieza y verificación edilicia.\n- Semana 5: Cierre de jornada e inspección final de condiciones de salubridad.");
                break;

            case 'acta_convocatoria_dgpjrp':
                $fecha = trim((string)($complementary['reunion_fecha'] ?? ''));
                $hora = trim((string)($complementary['reunion_hora'] ?? '18:00'));
                $lugar = trim((string)($complementary['reunion_lugar'] ?? 'Sede Social Barrio A-4, Posadas, Misiones'));
                $orden = trim((string)($complementary['orden_dia'] ?? "1. Lectura y consideración del acta anterior.\n2. Consideración de la Memoria Anual Institucional y Estados Contables del ejercicio {$year}.\n3. Renovación o ratificación de autoridades según Estatuto.\n4. Designación de miembros para firma del acta."));
                $fechaTxt = $fecha !== '' ? date('d/m/Y', strtotime($fecha)) : '[Fecha a definir respetando 15 días hábiles previos]';
                $sections[] = "ACTA DE CONVOCATORIA DEL CONSEJO DE ADMINISTRACIÓN\n" .
                    "En la ciudad de Posadas, Provincia de Misiones, se reúne el Consejo de Administración de la Fundación \"Esperanza de Luz\" (Personería Jurídica A-3288) a efectos de convocar formalmente a Reunión Anual para el día {$fechaTxt} a las {$hora} hs, en {$lugar}.\n" .
                    "De conformidad con el Art. 9° de la Disposición N° 25/2025 de la Dirección General de Personas Jurídicas y Registro Público (DGPJRP Misiones), la presente convocatoria deberá notificarse mediante el Portal Web a distancia con al menos quince (15) días hábiles de anticipación.";
                $sections[] = "ORDEN DEL DÍA\n" . $this->sanitizeNoPiiForPrompt($orden);
                if ($cleanNotes !== '') {
                    $sections[] = "CONSIDERACIONES COMPLEMENTARIAS\n{$cleanNotes}";
                }
                break;

            case 'circular_notificacion_dgpjrp':
                $fecha = trim((string)($complementary['reunion_fecha'] ?? ''));
                $hora = trim((string)($complementary['reunion_hora'] ?? '18:00'));
                $lugar = trim((string)($complementary['reunion_lugar'] ?? 'Sede Social Barrio A-4, Posadas, Misiones'));
                $orden = trim((string)($complementary['orden_dia'] ?? "1. Consideración de Memoria Anual e Inventario/Balance {$year}.\n2. Plan de acción institucional y convenios vigentes (EBY)."));
                $fechaTxt = $fecha !== '' ? date('d/m/Y', strtotime($fecha)) : '[Fecha a confirmar]';
                $sections[] = "POSADAS, MISIONES — CIRCULAR DE NOTIFICACIÓN FEHACIENTE\n" .
                    "Sres. Miembros del Consejo de Administración y Miembros Fundadores de la Fundación \"Esperanza de Luz\" (Personería Jurídica A-3288):\n" .
                    "Por medio de la presente circular se notifica formalmente la realización de la Reunión Anual correspondiente al ejercicio {$year}, fijada para el día {$fechaTxt} a las {$hora} hs, en {$lugar}.";
                $sections[] = "TEMARIO / ORDEN DEL DÍA\n" . $this->sanitizeNoPiiForPrompt($orden);
                if ($cleanNotes !== '') {
                    $sections[] = "NOTAS DE DIRECCIÓN\n{$cleanNotes}";
                }
                break;

            case 'acta_reunion_especial_dgpjrp':
                $fecha = trim((string)($complementary['reunion_fecha'] ?? ''));
                $hora = trim((string)($complementary['reunion_hora'] ?? '18:00'));
                $lugar = trim((string)($complementary['reunion_lugar'] ?? 'Sede Social Barrio A-4, Posadas, Misiones'));
                $orden = trim((string)($complementary['orden_dia'] ?? "1. Apertura y constatación de quórum estatutario.\n2. Lectura y aprobación de la Memoria Anual Institucional {$year} y rendiciones ante EBY y DGPJRP.\n3. Cierre del acta y autorización de trámite digital."));
                $asistentes = trim((string)($complementary['nomina_asistentes'] ?? "Presidencia del Consejo de Administración\nSecretaría del Consejo de Administración\nTesorería del Consejo de Administración"));
                $fechaTxt = $fecha !== '' ? date('d/m/Y', strtotime($fecha)) : date('d/m/Y');
                $sections[] = "ACTA DE REUNIÓN ANUAL ESPECIAL — LIBRO DE ACTAS RUBRICADO\n" .
                    "En la ciudad de Posadas, Provincia de Misiones, siendo las {$hora} hs del día {$fechaTxt}, en {$lugar}, se reúnen los integrantes del Consejo de Administración de la Fundación \"Esperanza de Luz\" (Personería Jurídica A-3288) para tratar el Orden del Día establecido.";
                $sections[] = "NÓMINA DE ASISTENTES\n" . $this->sanitizeNoPiiForPrompt($asistentes);
                $sections[] = "DESARROLLO DEL ORDEN DEL DÍA Y RESOLUCIONES\n" . $this->sanitizeNoPiiForPrompt($orden) .
                    ($cleanNotes !== '' ? "\n\nSíntesis de deliberaciones y resoluciones adoptadas:\n{$cleanNotes}" : '');
                $sections[] = "CONSTANCIA NORMATIVA DGPJRP MISIONES\n" .
                    "Se instruye la transcripción al Libro de Actas rubricado y la presentación digital del presente instrumento dentro de los quince (15) días hábiles posteriores a la celebración ante la DGPJRP Misiones (Art. 9°, Disposición N° 25/2025).";
                break;

            case 'memoria_anual_dgpjrp':
            default:
                $sections[] = "1. INTRODUCCIÓN Y PROPÓSITO INSTITUCIONAL\n" .
                    "Durante el ejercicio {$year}, la Fundación \"Esperanza de Luz\" (Personería Jurídica A-3288) consolidó su labor educativa, social y nutricional en el Jardín Maternal \"Rayito de Luz\" y su Huerta Educativa en el Barrio A-4 de Posadas, Misiones, en articulación permanente con EBY, CAPS N° 23, NENI 2007, Escuela N° 809, Escuela Especial N° 45 e INTA.";
                if ($cleanNotes !== '') {
                    $sections[] = "2. SÍNTESIS DE GESTIÓN Y RELATO DEL PERÍODO\n{$cleanNotes}";
                }
                $sections[] = "3. CONTRIBUCIÓN A LOS OBJETIVOS DE DESARROLLO SOSTENIBLE (ODS AGENDA 2030 — DISPOSICIÓN N° 664/2022 DGPJRP)\n" .
                    "- ODS 2 (Hambre Cero): Asistencia alimentaria planificada y menús adaptados en comedor comunitario junto con prácticas de Huerta Educativa (articulación INTA).\n" .
                    "- ODS 3 (Salud y Bienestar): Promoción de controles preventivos, calendario de salud y derivación temprana junto a CAPS N° 23.\n" .
                    "- ODS 4 (Educación de Calidad): Estimulación temprana, contención socioeducativa e inclusión junto a NENI 2007, Escuela N° 809 y Escuela Especial N° 45.\n" .
                    "- ODS 17 (Alianzas para Lograr los Objetivos): Articulación institucional sostenida mediante Convenio con la Entidad Binacional Yacyretá (EBY) y redes comunitarias locales.";
                break;
        }

        if ($includeDdjj && $policiesSnapshot !== null) {
            $sections[] = $policiesSnapshot['ddjj_text'];
        }
        if ($includeMetrics) {
            $sections[] = "CUADROS ESTADÍSTICOS OPERATIVOS ANÓNIMOS ({$periodLabel})\n" .
                "- Infantes matriculados en el ciclo: {$metrics['infantes_matriculados']}\n" .
                "- Horas netas de servicio voluntario y cuidado: {$metrics['horas_voluntarias']} horas\n" .
                "- Raciones de comedor escolar servidas: {$metrics['raciones_comedor']} (incluyendo {$metrics['raciones_especiales']} menús especiales por alergias)";
        }

        $sections[] = "CIERRE INSTITUCIONAL\n" .
            "Documento emitido para revisión y validación humana obligatoria por Dirección General, bajo estricta confidencialidad conforme Ley Nacional N° 25.326.";

        return implode("\n\n", $sections);
    }

    public function approve(
        int $year,
        string $editedText,
        int $directoraUserId,
        bool $humanReviewDeclared,
        ?string $templateKey = null,
        ?int $month = null,
        ?int $id = null
    ): void {
        if (!$humanReviewDeclared) {
            throw new InvalidArgumentException('Debés confirmar la declaración jurada de validación humana antes de aprobar la memoria.');
        }

        $hasLevel1 = $this->hasLevel1Columns();
        $resolvedTemplate = self::normalizeTemplate($templateKey);
        $resolvedMonth = self::normalizeMonth($resolvedTemplate, (int)($month ?? 0));

        $this->db->beginTransaction();
        try {
            $this->lockDirectorActor($directoraUserId, 'Solo Dirección activa puede aprobar memorias.');
            $this->assertNoDiscardedReport($year, true, $resolvedTemplate, $resolvedMonth);
            if ($id !== null && $id > 0) {
                $report = $this->getDocumentById($id);
            } elseif ($hasLevel1) {
                $report = $this->getDocument($year, $resolvedTemplate, $resolvedMonth);
            } else {
                $report = $this->getReport($year);
            }

            if ($report && $report['estado_documento'] === 'Aprobado Oficial') {
                throw new DomainException('La memoria oficial requiere reapertura auditada.');
            }
            $now = date('Y-m-d H:i:s');
            if ($id !== null && $id > 0) {
                $upd = $this->db->prepare(
                    'UPDATE memoria_anual_ia
                     SET texto_final_editado = ?, estado_documento = "Aprobado Oficial", declaracion_revision_humana = 1,
                         aprobado_por_directora = ?, fecha_hora_aprobacion = ?
                     WHERE id_memoria = ? AND anio_ejercicio = ?'
                );
                $upd->execute([$editedText, $directoraUserId, $now, $id, $year]);
            } elseif ($hasLevel1) {
                $upd = $this->db->prepare(
                    'UPDATE memoria_anual_ia
                     SET texto_final_editado = ?, estado_documento = "Aprobado Oficial", declaracion_revision_humana = 1,
                         aprobado_por_directora = ?, fecha_hora_aprobacion = ?
                     WHERE anio_ejercicio = ? AND tipo_plantilla = ? AND periodo_mes = ?'
                );
                $upd->execute([$editedText, $directoraUserId, $now, $year, $resolvedTemplate, $resolvedMonth]);
            } else {
                $upd = $this->db->prepare(
                    'UPDATE memoria_anual_ia
                     SET texto_final_editado = ?, estado_documento = "Aprobado Oficial", declaracion_revision_humana = 1,
                         aprobado_por_directora = ?, fecha_hora_aprobacion = ?
                     WHERE anio_ejercicio = ?'
                );
                $upd->execute([$editedText, $directoraUserId, $now, $year]);
            }

            $auditRecordId = $report ? (int)$report['id_memoria'] : $year;
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([
                $directoraUserId,
                'Aprobar Memoria Anual',
                'memoria_anual_ia',
                $auditRecordId,
                "Documento {$resolvedTemplate} ({$year}) aprobado con supervisión humana.",
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function lockSuffix(): string
    {
        if (class_exists('Database')) {
            return Database::forUpdateClause($this->db);
        }
        return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }

    private function assertNoDiscardedReport(int $year, bool $lock = false, string $templateKey = 'memoria_anual_dgpjrp', int $month = 0): void
    {
        if ($this->hasLevel1Columns()) {
            $q = $this->db->prepare('SELECT estado_documento FROM memoria_anual_ia WHERE anio_ejercicio = ? AND tipo_plantilla = ? AND periodo_mes = ?' . ($lock ? $this->lockSuffix() : ''));
            $q->execute([$year, $templateKey, $month]);
        } else {
            $q = $this->db->prepare('SELECT estado_documento FROM memoria_anual_ia WHERE anio_ejercicio = ?' . ($lock ? $this->lockSuffix() : ''));
            $q->execute([$year]);
        }
        foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $state) {
            if ($state === 'Descartado') {
                throw new DomainException('La memoria descartada se conserva; no puede regenerarse ni aprobarse.');
            }
        }
    }

    public static function discardSnapshot(array $report): string
    {
        return hash('sha256', json_encode($report, JSON_THROW_ON_ERROR));
    }

    public function saveDraft(int $id, int $year, string $text, string $snapshot, int $actorId): void
    {
        if (trim($text) === '' || preg_match('//u', $text) !== 1) {
            throw new InvalidArgumentException('El texto de la memoria debe ser UTF-8 válido y no puede estar vacío.');
        }
        $this->db->beginTransaction();
        try {
            $this->lockDirectorActor($actorId, 'Solo Dirección activa puede guardar borradores.');
            $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE id_memoria = ? AND anio_ejercicio = ?' . $this->lockSuffix());
            $q->execute([$id, $year]);
            $report = $q->fetch(PDO::FETCH_ASSOC);
            if (!$report || $report['estado_documento'] !== 'Borrador Preliminar'
                || !hash_equals(self::discardSnapshot($report), $snapshot)) {
                throw new DomainException('El borrador cambió o no está disponible para guardar.');
            }
            if ($report['texto_final_editado'] !== $text) {
                $q = $this->db->prepare('UPDATE memoria_anual_ia SET texto_final_editado = ? WHERE id_memoria = ? AND anio_ejercicio = ? AND estado_documento = ?');
                $q->execute([$text, $id, $year, 'Borrador Preliminar']);
                if ($q->rowCount() !== 1) {
                    throw new DomainException('El borrador cambió o no está disponible para guardar.');
                }
                $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
                $audit->execute([$actorId, 'Guardar Borrador Memoria Anual', 'memoria_anual_ia', $id, "Memoria anual $year: edición de borrador guardada sin aprobación.", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function lockDirectorActor(int $actorId, string $error): void
    {
        // Same source rows and ordering as discard; never trust request role claims.
        foreach (['usuario' => 'id_usuario', 'personal_voluntario' => 'id_usuario'] as $table => $key) {
            $q = $this->db->prepare("SELECT * FROM $table WHERE $key = ?" . $this->lockSuffix());
            $q->execute([$actorId]);
            $q->fetchAll(PDO::FETCH_ASSOC);
        }
        $q = $this->db->prepare('SELECT r.* FROM rol r JOIN usuario u ON u.id_rol = r.id_rol WHERE u.id_usuario = ?' . $this->lockSuffix());
        $q->execute([$actorId]);
        $q->fetchAll(PDO::FETCH_ASSOC);
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($actorId)) {
            throw new DomainException($error);
        }
    }

    public function discard(int $id, int $year, int $actorId, string $reason, string $snapshot): void
    {
        $reason = trim($reason);
        $length = preg_match_all('/./us', $reason);
        if ($length === false || $length < 1 || $length > 255) {
            throw new InvalidArgumentException('El motivo debe contener entre 1 y 255 caracteres.');
        }
        $this->db->beginTransaction();
        try {
            $this->lockDirectorActor($actorId, 'Solo Dirección activa puede descartar borradores.');
            $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE id_memoria = ? AND anio_ejercicio = ?' . $this->lockSuffix());
            $q->execute([$id, $year]);
            $report = $q->fetch(PDO::FETCH_ASSOC);
            if (!$report || $report['estado_documento'] !== 'Borrador Preliminar'
                || !hash_equals(self::discardSnapshot($report), $snapshot)) {
                throw new DomainException('El borrador cambió o no está disponible para descarte.');
            }
            $q = $this->db->prepare('UPDATE memoria_anual_ia SET estado_documento = ?, fecha_hora_descarte = ?, descartado_por_directora = ?, motivo_descarte = ? WHERE id_memoria = ? AND anio_ejercicio = ? AND estado_documento = ?');
            $q->execute(['Descartado', date('Y-m-d H:i:s'), $actorId, $reason, $id, $year, 'Borrador Preliminar']);
            if ($q->rowCount() !== 1) {
                throw new DomainException('El borrador cambió o no está disponible para descarte.');
            }
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$actorId, 'Descartar Memoria Anual', 'memoria_anual_ia', $id, "Memoria anual $year descartada. Motivo: $reason", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function reopen(int $id, int $year, int $actorId, bool $confirmed, string $reason, string $snapshot): void
    {
        $reason = trim($reason);
        $length = preg_match_all('/./us', $reason);
        if (!$confirmed || $length === false || $length < 1 || $length > 255) {
            throw new InvalidArgumentException('Confirmá la reapertura e ingresá un motivo de 1 a 255 caracteres.');
        }
        $this->db->beginTransaction();
        try {
            $this->lockDirectorActor($actorId, 'Solo Dirección activa puede reabrir memorias.');
            $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE id_memoria = ? AND anio_ejercicio = ?' . $this->lockSuffix());
            $q->execute([$id, $year]);
            $report = $q->fetch(PDO::FETCH_ASSOC);
            if (!$report || $report['estado_documento'] !== 'Aprobado Oficial' || !hash_equals(self::discardSnapshot($report), $snapshot)) {
                throw new DomainException('La memoria cambió o no está disponible para reapertura.');
            }
            if (!$this->hasTable('annual_report_reopenings')) {
                throw new AnnualReportHistoryMissing('Falta la tabla de historial de reaperturas.');
            }
            $q = $this->db->prepare('SELECT COALESCE(MAX(version), 0) FROM annual_report_reopenings WHERE year = ?');
            $q->execute([$year]);
            $version = (int)$q->fetchColumn() + 1;
            $q = $this->db->prepare('INSERT INTO annual_report_reopenings (report_id, year, version, report_json, reason, actor_id, reopened_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $q->execute([$id, $year, $version, json_encode($report, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $reason, $actorId, date('Y-m-d H:i:s')]);
            $q = $this->db->prepare('UPDATE memoria_anual_ia SET estado_documento = ?, declaracion_revision_humana = 0, aprobado_por_directora = NULL, fecha_hora_aprobacion = NULL WHERE id_memoria = ? AND anio_ejercicio = ? AND estado_documento = ?');
            $q->execute(['Borrador Preliminar', $id, $year, 'Aprobado Oficial']);
            if ($q->rowCount() !== 1) throw new DomainException('La memoria cambió o no está disponible para reapertura.');
            (new LogAuditoria($this->db))->record($actorId, 'Reabrir Memoria Anual', 'memoria_anual_ia', $id, "Memoria anual $year reabierta. Motivo: $reason");
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function listReopenings(int $year): array
    {
        if (!$this->hasTable('annual_report_reopenings')) {
            throw new AnnualReportHistoryMissing('Falta la tabla de historial de reaperturas.');
        }
        $q = $this->db->prepare('SELECT * FROM annual_report_reopenings WHERE year = ? ORDER BY version');
        $q->execute([$year]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReopening(int $year, int $version): ?array
    {
        $q = $this->db->prepare('SELECT * FROM annual_report_reopenings WHERE year = ? AND version = ?');
        $q->execute([$year, $version]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getReopeningById(int $id): ?array
    {
        $q = $this->db->prepare('SELECT * FROM annual_report_reopenings WHERE id = ?');
        $q->execute([$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function ensureDraftPlaceholder(int $year, string $templateKey, int $month): int
    {
        $existing = $this->getDocument($year, $templateKey, $month);
        if ($existing) {
            return (int)$existing['id_memoria'];
        }
        $normalizedTpl = self::normalizeTemplate($templateKey);
        $normalizedMonth = self::normalizeMonth($normalizedTpl, $month);
        $periodLabel = self::formatPeriodLabel($year, $normalizedTpl, $normalizedMonth);
        if ($this->hasLevel1Columns()) {
            $ins = $this->db->prepare(
                'INSERT INTO memoria_anual_ia
                 (anio_ejercicio, tipo_plantilla, periodo_mes, periodo_etiqueta, prompt_metricas_anonimas,
                  generado_fallback, borrador_generado_ollama, estado_documento)
                 VALUES (?, ?, ?, ?, "", 1, "", "Borrador Preliminar")'
            );
            $ins->execute([$year, $normalizedTpl, $normalizedMonth, $periodLabel]);
        } else {
            $ins = $this->db->prepare(
                'INSERT INTO memoria_anual_ia (anio_ejercicio, prompt_metricas_anonimas, borrador_generado_ollama, estado_documento)
                 VALUES (?, "", "", "Borrador Preliminar")'
            );
            $ins->execute([$year]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function getDocument(int $year, string $templateKey = 'memoria_anual_dgpjrp', int $month = 0): ?array
    {
        if (!$this->hasLevel1Columns()) {
            return $this->getReport($year);
        }
        $normalizedTpl = self::normalizeTemplate($templateKey);
        $normalizedMonth = self::normalizeMonth($normalizedTpl, $month);
        $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ? AND tipo_plantilla = ? AND periodo_mes = ? LIMIT 1');
        $q->execute([$year, $normalizedTpl, $normalizedMonth]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getDocumentById(int $id): ?array
    {
        $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE id_memoria = ?');
        $q->execute([$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function listDocumentsByYear(int $year): array
    {
        if (!$this->hasLevel1Columns()) {
            $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ?');
            $q->execute([$year]);
            return $q->fetchAll(PDO::FETCH_ASSOC);
        }
        $q = $this->db->prepare('SELECT id_memoria, anio_ejercicio, tipo_plantilla, periodo_mes, periodo_etiqueta, estado_documento, generado_fallback, fecha_hora_aprobacion FROM memoria_anual_ia WHERE anio_ejercicio = ? ORDER BY periodo_mes ASC, id_memoria DESC');
        $q->execute([$year]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReport(int $year): ?array
    {
        if ($this->hasLevel1Columns()) {
            $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ? AND tipo_plantilla = ? AND periodo_mes = 0 LIMIT 1');
            $q->execute([$year, 'memoria_anual_dgpjrp']);
            return $q->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ?');
        $q->execute([$year]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Encola la generación de un borrador en estado 'En Cola Asincrona' para
     * procesamiento diferido (vía cron o worker).
     */
    public function enqueueAsyncGeneration(int $year, ?int $actorUserId = null, array $options = []): int
    {
        $hasLevel1 = $this->hasLevel1Columns();
        $templateKey = self::normalizeTemplate($options['tipo_plantilla'] ?? null);
        $tpl = self::TEMPLATES[$templateKey];
        $month = self::normalizeMonth($templateKey, (int)($options['periodo_mes'] ?? 0));
        $periodLabel = self::formatPeriodLabel($year, $templateKey, $month);

        $this->assertNoDiscardedReport($year, false, $templateKey, $month);
        $existing = $hasLevel1
            ? $this->getDocument($year, $templateKey, $month)
            : $this->getReport($year);

        if ($existing && $existing['estado_documento'] === 'Aprobado Oficial') {
            throw new DomainException('La memoria oficial requiere reapertura auditada.');
        }

        $rawNotes = trim((string)($options['notas_crudas'] ?? ''));
        $includeDdjj = array_key_exists('incluir_ddjj_polizas', $options)
            ? (bool)$options['incluir_ddjj_polizas']
            : (bool)$tpl['default_ddjj'];
        $includeMetrics = (bool)($options['incluir_cuadros_estadisticos'] ?? false);
        $complementary = is_array($options['datos_complementarios'] ?? null)
            ? $options['datos_complementarios']
            : [];
        $complementaryJson = $complementary !== []
            ? json_encode($complementary, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            : null;

        if ($existing) {
            $idMemoria = (int)$existing['id_memoria'];
            if ($hasLevel1) {
                $upd = $this->db->prepare(
                    'UPDATE memoria_anual_ia
                     SET periodo_etiqueta = ?, notas_crudas = ?, incluir_ddjj_polizas = ?,
                         incluir_cuadros_estadisticos = ?, datos_complementarios_json = ?,
                         estado_documento = "En Cola Asincrona", declaracion_revision_humana = 0,
                         aprobado_por_directora = NULL, fecha_hora_aprobacion = NULL
                     WHERE id_memoria = ? AND estado_documento <> "Descartado"'
                );
                $upd->execute([
                    $periodLabel,
                    $rawNotes !== '' ? $rawNotes : null,
                    $includeDdjj ? 1 : 0,
                    $includeMetrics ? 1 : 0,
                    $complementaryJson,
                    $idMemoria,
                ]);
            } else {
                $upd = $this->db->prepare(
                    'UPDATE memoria_anual_ia
                     SET estado_documento = "En Cola Asincrona", declaracion_revision_humana = 0
                     WHERE id_memoria = ? AND estado_documento <> "Descartado"'
                );
                $upd->execute([$idMemoria]);
            }
        } else {
            if ($hasLevel1) {
                $ins = $this->db->prepare(
                    'INSERT INTO memoria_anual_ia
                     (anio_ejercicio, tipo_plantilla, periodo_mes, periodo_etiqueta, prompt_metricas_anonimas,
                      notas_crudas, incluir_ddjj_polizas, incluir_cuadros_estadisticos, datos_complementarios_json,
                      generado_fallback, borrador_generado_ollama, estado_documento)
                     VALUES (?, ?, ?, ?, "", ?, ?, ?, ?, 0, "", "En Cola Asincrona")'
                );
                $ins->execute([
                    $year,
                    $templateKey,
                    $month,
                    $periodLabel,
                    $rawNotes !== '' ? $rawNotes : null,
                    $includeDdjj ? 1 : 0,
                    $includeMetrics ? 1 : 0,
                    $complementaryJson,
                ]);
            } else {
                $ins = $this->db->prepare(
                    'INSERT INTO memoria_anual_ia (anio_ejercicio, prompt_metricas_anonimas, borrador_generado_ollama, estado_documento)
                     VALUES (?, "", "", "En Cola Asincrona")'
                );
                $ins->execute([$year]);
            }
            $idMemoria = (int)$this->db->lastInsertId();
        }

        if ($actorUserId !== null && $actorUserId > 0) {
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $audit->execute([
                $actorUserId,
                'Encolar Borrador Memoria IA',
                'memoria_anual_ia',
                $idMemoria,
                json_encode([
                    'anio' => $year,
                    'tipo_plantilla' => $templateKey,
                    'periodo_mes' => $month,
                    'estado_documento' => 'En Cola Asincrona',
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);
        }

        return $idMemoria;
    }

    /**
     * Procesa documentos pendientes en 'En Cola Asincrona' y los transiciona a 'Borrador Preliminar'.
     *
     * @return array{processed: int, completed_ids: list<int>, failed: array<int, string>}
     */
    public function processAsyncQueue(int $limit = 5, ?string $modelOverride = null): array
    {
        $limit = max(1, min(50, $limit));
        $hasLevel1 = $this->hasLevel1Columns();
        $q = $this->db->prepare(
            'SELECT * FROM memoria_anual_ia WHERE estado_documento = ? ORDER BY id_memoria ASC LIMIT ' . $limit
        );
        $q->execute(['En Cola Asincrona']);
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);

        $completedIds = [];
        $failed = [];

        foreach ($rows as $row) {
            $idMemoria = (int)$row['id_memoria'];
            $year = (int)$row['anio_ejercicio'];
            $options = [];
            if ($hasLevel1) {
                $complementary = [];
                if (!empty($row['datos_complementarios_json'])) {
                    $decoded = json_decode((string)$row['datos_complementarios_json'], true);
                    if (is_array($decoded)) {
                        $complementary = $decoded;
                    }
                }
                $options = [
                    'tipo_plantilla' => (string)($row['tipo_plantilla'] ?? 'memoria_anual_dgpjrp'),
                    'periodo_mes' => (int)($row['periodo_mes'] ?? 0),
                    'notas_crudas' => (string)($row['notas_crudas'] ?? ''),
                    'incluir_ddjj_polizas' => (int)($row['incluir_ddjj_polizas'] ?? 0) === 1,
                    'incluir_cuadros_estadisticos' => (int)($row['incluir_cuadros_estadisticos'] ?? 0) === 1,
                    'datos_complementarios' => $complementary,
                ];
            }

            try {
                $this->generateDraftWithOllama($year, $modelOverride, null, $options);
                $completedIds[] = $idMemoria;
            } catch (Throwable $e) {
                $failed[$idMemoria] = $e->getMessage();
            }
        }

        return [
            'processed' => count($completedIds),
            'completed_ids' => $completedIds,
            'failed' => $failed,
        ];
    }
}
