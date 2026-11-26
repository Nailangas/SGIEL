<?php
declare(strict_types=1);

final class AnnualReportAI
{
    public function __construct(private PDO $db, private ?Closure $transport = null) {}

    public function getMetrics(int $year): array
    {
        $startDate = "{$year}-01-01";
        $endDate = "{$year}-12-31";

        // Total children matriculated in the year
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

        return [
            'anio' => $year,
            'infantes_matriculados' => $infantes,
            'horas_voluntarias' => round($horas, 2),
            'raciones_comedor' => $totalRaciones,
            'raciones_especiales' => $racionesEspeciales,
        ];
    }

    public function generateDraftWithOllama(int $year, ?string $model = null, ?int $actorUserId = null): string
    {
        $this->assertNoDiscardedReport($year);
        $initialReport = $this->getReport($year);
        if ($initialReport && $initialReport['estado_documento'] === 'Aprobado Oficial') {
            throw new DomainException('La memoria oficial requiere reapertura auditada.');
        }
        $settings = (new ParametroSistema($this->db))->current();
        $model ??= $settings['ia_modelo'];
        $metrics = $this->getMetrics($year);

        $prompt = "Actúa como redactor institucional para la Fundación 'Esperanza de Luz' (Barrio A-4, Posadas, Misiones). " .
            "Redacta un borrador profesional, formal y emotivo para la Memoria Anual {$year} basado en las siguientes métricas institucionales anónimas:\n" .
            "- Niños matriculados atendidos: {$metrics['infantes_matriculados']}\n" .
            "- Horas de servicio voluntario y cuidado brindadas: {$metrics['horas_voluntarias']} horas\n" .
            "- Raciones de almuerzo servidas: {$metrics['raciones_comedor']} (incluyendo {$metrics['raciones_especiales']} menús especiales por alergias)\n\n" .
            "Estructura el informe en: 1. Introducción y Misión, 2. Logros Pedagógicos y Comunitarios, 3. Seguridad Alimentaria y Cuidados, 4. Conclusión y Agradecimientos.";

        $payload = json_encode([
            'model' => $model,
            'prompt' => $prompt,
            'stream' => false,
        ], JSON_THROW_ON_ERROR);

        if ($this->transport !== null) {
            [$response, $err] = ($this->transport)($payload, (int)$settings['ia_timeout_segundos']);
        } else {
            $ch = curl_init('http://127.0.0.1:11434/api/generate');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => (int)$settings['ia_timeout_segundos'],
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            ]);
            $response = curl_exec($ch);
            $err = curl_error($ch);
            // curl_close is no-op in PHP 8.0+
        }

        if ($response === false || $err !== '') {
            // High reliability deterministic fallback if Ollama server daemon is off
            $draft = "FUNDACIÓN 'ESPERANZA DE LUZ' — POSADAS, MISIONES\n" .
                "MEMORIA ANUAL INSTITUCIONAL (EJERCICIO {$year})\n\n" .
                "1. INTRODUCCIÓN Y PROPÓSITO\n" .
                "Durante el ciclo {$year}, la Fundación 'Esperanza de Luz' continuó su labor de contención social, educativa y nutricional en el Barrio A-4 de Posadas, Misiones, brindando un entorno seguro bajo estricta cadena de custodia para los niños y sus familias.\n\n" .
                "2. LOGROS Y GESTIÓN OPERATIVA\n" .
                "A lo largo del período se registraron {$metrics['infantes_matriculados']} infantes matriculados en nuestras salitas y talleres. El cuerpo de voluntariado y auxiliares dedicó un total de {$metrics['horas_voluntarias']} horas netas de servicio comprometido.\n\n" .
                "3. SEGURIDAD ALIMENTARIA Y NUTRICIÓN\n" .
                "Se elaboraron y sirvieron {$metrics['raciones_comedor']} raciones de comedor escolar, de las cuales {$metrics['raciones_especiales']} correspondieron a dietas adaptadas por alergias e intolerancias alimentarias conforme a los protocolos médicos institucionales.\n\n" .
                "4. AGRADECIMIENTOS Y CIERRE\n" .
                "Agradecemos a la comunidad, a las familias y al personal por hacer posible otro año de esperanza y dedicación.";
        } else {
            $json = json_decode($response, true);
            $draft = $json['response'] ?? 'Borrador generado por Ollama.';
        }

        // Lock and compare the complete pre-transport row before writing.
        $this->db->beginTransaction();
        try {
        $lock = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ?' . $this->lockSuffix());
        $lock->execute([$year]);
        $current = $lock->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($current !== $initialReport) {
            throw new DomainException('La memoria cambió durante la generación.');
        }
        // Upsert into memoria_anual_ia
        $qCheck = $this->db->prepare('SELECT id_memoria FROM memoria_anual_ia WHERE anio_ejercicio = ?');
        $qCheck->execute([$year]);
        $idMemoria = $qCheck->fetchColumn();

        if ($idMemoria) {
            $upd = $this->db->prepare(
                'UPDATE memoria_anual_ia
                 SET prompt_metricas_anonimas = ?, borrador_generado_ollama = ?, texto_final_editado = NULL,
                     estado_documento = "Borrador Preliminar", declaracion_revision_humana = 0,
                     aprobado_por_directora = NULL, fecha_hora_aprobacion = NULL
                 WHERE id_memoria = ? AND estado_documento <> "Descartado"'
            );
            $upd->execute([$prompt, $draft, $idMemoria]);
            // The guard is repeated after transport; a concurrent discard must win.
            $this->assertNoDiscardedReport($year);
        } else {
            $ins = $this->db->prepare(
                'INSERT INTO memoria_anual_ia (anio_ejercicio, prompt_metricas_anonimas, borrador_generado_ollama, estado_documento)
                 VALUES (?, ?, ?, "Borrador Preliminar")'
            );
            $ins->execute([$year, $prompt, $draft]);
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
                'modelo' => $model,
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

    public function approve(int $year, string $editedText, int $directoraUserId, bool $humanReviewDeclared): void
    {
        if (!$humanReviewDeclared) {
            throw new InvalidArgumentException('Debés confirmar la declaración jurada de validación humana antes de aprobar la memoria.');
        }

        $this->db->beginTransaction();
        try {
            $this->assertNoDiscardedReport($year, true);
            $report = $this->getReport($year);
            if ($report && $report['estado_documento'] === 'Aprobado Oficial') {
                throw new DomainException('La memoria oficial requiere reapertura auditada.');
            }
            $now = date('Y-m-d H:i:s');
            $upd = $this->db->prepare(
                'UPDATE memoria_anual_ia
                 SET texto_final_editado = ?, estado_documento = "Aprobado Oficial", declaracion_revision_humana = 1,
                     aprobado_por_directora = ?, fecha_hora_aprobacion = ?
                 WHERE anio_ejercicio = ?'
            );
            $upd->execute([$editedText, $directoraUserId, $now, $year]);

            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$directoraUserId, 'Aprobar Memoria Anual', 'memoria_anual_ia', $year, "Memoria anual $year aprobada con supervisión humana.", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function lockSuffix(): string
    {
        return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }

    private function assertNoDiscardedReport(int $year, bool $lock = false): void
    {
        $q = $this->db->prepare('SELECT estado_documento FROM memoria_anual_ia WHERE anio_ejercicio = ?' . ($lock ? $this->lockSuffix() : ''));
        $q->execute([$year]);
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
        $actor = (new Usuario($this->db))->byId($actorId);
        if (!$actor || (int)$actor['activo'] !== 1 || $actor['role'] !== 'SuperAdmin'
            || !(new DirectorPolicy($this->db))->isDirector($actorId)) {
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

    public function getReport(int $year): ?array
    {
        $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ?');
        $q->execute([$year]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
