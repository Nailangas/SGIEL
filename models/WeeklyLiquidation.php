<?php
declare(strict_types=1);

final class WeeklyLiquidation
{
    public function __construct(private PDO $db) {}

    /**
     * Resumen semanal en una sola consulta SQL por colaborador activo:
     * horas listas pendientes de liquidar (Cerrada/Regularizada) y conteo de jornadas Inconclusas/Abiertas.
     *
     * @return list<array<string, mixed>>
     */
    public function weeklySummary(string $dateFrom, string $dateTo): array
    {
        $this->validateRange($dateFrom, $dateTo);
        $hasMembership = $this->hasMembershipStorage();

        if ($hasMembership) {
            $sql = "SELECT p.id_voluntario, p.nombre, p.apellido, p.dni, p.funcion_operativa, p.valor_hora,
                           COALESCE(SUM(CASE
                               WHEN j.estado_jornada IN ('Cerrada', 'Regularizada')
                                    AND NOT EXISTS (SELECT 1 FROM liquidacion_jornada lj WHERE lj.id_jornada = j.id_jornada)
                                    AND NOT EXISTS (
                                        SELECT 1 FROM liquidacion l
                                        WHERE l.id_voluntario = j.id_voluntario
                                          AND j.fecha BETWEEN l.fecha_desde AND l.fecha_hasta
                                          AND NOT EXISTS (SELECT 1 FROM liquidacion_jornada own WHERE own.id_liquidacion = l.id_liquidacion)
                                    )
                               THEN j.horas_trabajadas ELSE 0 END), 0) AS horas_listas,
                           COALESCE(SUM(CASE
                               WHEN j.estado_jornada IN ('Cerrada', 'Regularizada')
                                    AND (
                                        EXISTS (SELECT 1 FROM liquidacion_jornada lj WHERE lj.id_jornada = j.id_jornada)
                                        OR EXISTS (
                                            SELECT 1 FROM liquidacion l
                                            WHERE l.id_voluntario = j.id_voluntario
                                              AND j.fecha BETWEEN l.fecha_desde AND l.fecha_hasta
                                              AND NOT EXISTS (SELECT 1 FROM liquidacion_jornada own WHERE own.id_liquidacion = l.id_liquidacion)
                                        )
                                    )
                               THEN j.horas_trabajadas ELSE 0 END), 0) AS horas_ya_liquidadas,
                           COALESCE(SUM(CASE WHEN j.estado_jornada = 'Inconclusa' THEN 1 ELSE 0 END), 0) AS cant_inconclusas,
                           COALESCE(SUM(CASE WHEN j.estado_jornada = 'Abierta' THEN 1 ELSE 0 END), 0) AS cant_abiertas
                    FROM personal_voluntario p
                    LEFT JOIN jornada j
                      ON j.id_voluntario = p.id_voluntario
                     AND j.fecha BETWEEN ? AND ?
                    WHERE p.activo = 1
                    GROUP BY p.id_voluntario, p.nombre, p.apellido, p.dni, p.funcion_operativa, p.valor_hora
                    ORDER BY p.apellido ASC, p.nombre ASC";
        } else {
            $sql = "SELECT p.id_voluntario, p.nombre, p.apellido, p.dni, p.funcion_operativa, p.valor_hora,
                           COALESCE(SUM(CASE WHEN j.estado_jornada IN ('Cerrada', 'Regularizada') THEN j.horas_trabajadas ELSE 0 END), 0) AS horas_listas,
                           0 AS horas_ya_liquidadas,
                           COALESCE(SUM(CASE WHEN j.estado_jornada = 'Inconclusa' THEN 1 ELSE 0 END), 0) AS cant_inconclusas,
                           COALESCE(SUM(CASE WHEN j.estado_jornada = 'Abierta' THEN 1 ELSE 0 END), 0) AS cant_abiertas
                    FROM personal_voluntario p
                    LEFT JOIN jornada j
                      ON j.id_voluntario = p.id_voluntario
                     AND j.fecha BETWEEN ? AND ?
                    WHERE p.activo = 1
                    GROUP BY p.id_voluntario, p.nombre, p.apellido, p.dni, p.funcion_operativa, p.valor_hora
                    ORDER BY p.apellido ASC, p.nombre ASC";
        }

        $q = $this->db->prepare($sql);
        $q->execute([$dateFrom, $dateTo]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function preview(int $volunteerId, string $dateFrom, string $dateTo): array
    {
        $this->validateRange($dateFrom, $dateTo);
        $this->requireMembershipStorage();

        $qVol = $this->db->prepare(
            'SELECT id_voluntario, nombre, apellido, dni, funcion_operativa, valor_hora, activo
             FROM personal_voluntario
             WHERE id_voluntario = ?'
        );
        $qVol->execute([$volunteerId]);
        $vol = $qVol->fetch(PDO::FETCH_ASSOC);

        if (!$vol) {
            throw new OutOfBoundsException('Colaborador no encontrado.');
        }

        // 1. Precondition RN-03: Check for inconclusive jornadas in period
        $qInc = $this->db->prepare(
            "SELECT COUNT(*) FROM jornada
             WHERE id_voluntario = ? AND fecha BETWEEN ? AND ? AND estado_jornada = 'Inconclusa'"
        );
        $qInc->execute([$volunteerId, $dateFrom, $dateTo]);
        if ((int)$qInc->fetchColumn() > 0) {
            throw new DomainException('No es posible liquidar el período porque existen fichajes inconclusos sin resolver. Diríjase primero a la sección de Regularización de Jornadas (CU-15).');
        }

        // 2. Fetch valid closed/regularized jornadas in period not already liquidated
        $qJornadas = $this->db->prepare(
            "SELECT j.id_jornada, j.fecha, j.hora_entrada, j.hora_salida, j.horas_trabajadas, j.estado_jornada
             FROM jornada j
             WHERE j.id_voluntario = ?
               AND j.fecha BETWEEN ? AND ?
               AND j.estado_jornada IN ('Cerrada', 'Regularizada')
               AND NOT EXISTS (SELECT 1 FROM liquidacion_jornada lj WHERE lj.id_jornada = j.id_jornada)
               AND NOT EXISTS (
                   SELECT 1 FROM liquidacion l
                   WHERE l.id_voluntario = j.id_voluntario
                     AND j.fecha BETWEEN l.fecha_desde AND l.fecha_hasta
                     AND NOT EXISTS (SELECT 1 FROM liquidacion_jornada own WHERE own.id_liquidacion = l.id_liquidacion)
               )
             ORDER BY j.fecha ASC, j.hora_entrada ASC" .
             ($this->db->inTransaction() && $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '')
        );
        $qJornadas->execute([$volunteerId, $dateFrom, $dateTo]);
        $jornadas = $qJornadas->fetchAll(PDO::FETCH_ASSOC);

        $totalHoras = 0.00;
        foreach ($jornadas as $j) {
            $totalHoras += (float)$j['horas_trabajadas'];
        }
        $totalHoras = round($totalHoras, 2);

        $tarifa = (float)$vol['valor_hora'];
        $montoTotal = round($totalHoras * $tarifa, 2);

        return [
            'voluntario' => $vol,
            'fecha_desde' => $dateFrom,
            'fecha_hasta' => $dateTo,
            'jornadas' => $jornadas,
            'total_horas' => $totalHoras,
            'tarifa_hora' => $tarifa,
            'monto_total' => $montoTotal,
        ];
    }

    public function emit(int $volunteerId, string $dateFrom, string $dateTo, int $directoraUserId, float $ajusteMonto = 0.0, string $ajusteConcepto = ''): int
    {
        $this->requireMembershipStorage();
        $ajusteMonto = round($ajusteMonto, 2);
        $ajusteConcepto = trim($ajusteConcepto);
        if (mb_strlen($ajusteConcepto) > 120) {
            throw new InvalidArgumentException('El concepto del ajuste no puede superar los 120 caracteres.');
        }
        $hasAdjustment = ($ajusteMonto !== 0.0 || $ajusteConcepto !== '');
        $supportsAdj = $this->hasAdjustmentColumns();
        if ($hasAdjustment && !$supportsAdj) {
            throw new DomainException('La base de datos requiere la migración 039 para registrar ajustes puntuales.');
        }

        $this->db->beginTransaction();
        try {
            $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';

            // Lock volunteer
            $qLock = $this->db->prepare('SELECT valor_hora FROM personal_voluntario WHERE id_voluntario = ?' . ($mysql ? ' FOR UPDATE' : ''));
            $qLock->execute([$volunteerId]);
            $tarifaVigente = (float)$qLock->fetchColumn();

            // Re-evaluate eligibility under the volunteer lock, never use a stale preview.
            $preview = $this->preview($volunteerId, $dateFrom, $dateTo);
            if ($preview['total_horas'] <= 0 || empty($preview['jornadas'])) {
                throw new DomainException('El colaborador no registra horas pendientes de liquidación en el período seleccionado.');
            }

            $totalHoras = $preview['total_horas'];
            $subtotal = round($totalHoras * $tarifaVigente, 2);
            if ($subtotal + $ajusteMonto < 0) {
                throw new DomainException('El ajuste negativo no puede superar el subtotal de horas ($' . number_format($subtotal, 2) . ').');
            }
            $montoTotal = round($subtotal + $ajusteMonto, 2);

            if ($hasAdjustment) {
                $ins = $this->db->prepare(
                    'INSERT INTO liquidacion (id_voluntario, fecha_desde, fecha_hasta, total_horas_liquidadas, tarifa_hora_congelada, ajuste_monto, ajuste_concepto, monto_total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $volunteerId,
                    $dateFrom,
                    $dateTo,
                    $totalHoras,
                    $tarifaVigente,
                    $ajusteMonto,
                    $ajusteConcepto === '' ? null : $ajusteConcepto,
                    $montoTotal,
                ]);
            } else {
                $ins = $this->db->prepare(
                    'INSERT INTO liquidacion (id_voluntario, fecha_desde, fecha_hasta, total_horas_liquidadas, tarifa_hora_congelada, monto_total)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $volunteerId,
                    $dateFrom,
                    $dateTo,
                    $totalHoras,
                    $tarifaVigente,
                    $montoTotal,
                ]);
            }
            $idLiq = (int)$this->db->lastInsertId();
            $snapshot = $this->db->prepare(
                'INSERT INTO liquidacion_jornada
                 (id_liquidacion, id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($preview['jornadas'] as $j) {
                $snapshot->execute([$idLiq, $j['id_jornada'], $j['fecha'], $j['hora_entrada'],
                    $j['hora_salida'], $j['horas_trabajadas'], $j['estado_jornada']]);
            }

            // Audit
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $detailPayload = [
                'id_voluntario' => $volunteerId,
                'periodo' => "{$dateFrom} al {$dateTo}",
                'total_horas' => $totalHoras,
                'tarifa_congelada' => $tarifaVigente,
                'monto_total' => $montoTotal,
            ];
            if ($hasAdjustment) {
                $detailPayload['subtotal_horas'] = $subtotal;
                $detailPayload['ajuste_monto'] = $ajusteMonto;
                $detailPayload['ajuste_concepto'] = $ajusteConcepto;
            }
            $detail = json_encode($detailPayload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $audit->execute([
                $directoraUserId,
                'Emitir Liquidacion',
                'liquidacion',
                $idLiq,
                $detail,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
            return $idLiq;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function receipt(int $idLiq): ?array
    {
        $adjCols = $this->hasAdjustmentColumns() ? ', l.ajuste_monto, l.ajuste_concepto' : '';
        $q = $this->db->prepare(
            "SELECT l.id_liquidacion, l.id_voluntario, l.fecha_desde, l.fecha_hasta,
                    l.total_horas_liquidadas, l.tarifa_hora_congelada{$adjCols}, l.monto_total, l.fecha_emision,
                    p.nombre, p.apellido, p.dni, p.funcion_operativa
             FROM liquidacion l
             JOIN personal_voluntario p ON p.id_voluntario = l.id_voluntario
             WHERE l.id_liquidacion = ?"
        );
        $q->execute([$idLiq]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        if (!array_key_exists('ajuste_monto', $row)) {
            $row['ajuste_monto'] = 0.0;
            $row['ajuste_concepto'] = null;
        }

        // Unknown historical membership remains unknown, including before deployment of 022.
        $row['desglose'] = [];
        if ($this->hasMembershipStorage()) {
            $qJ = $this->db->prepare(
                'SELECT id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada
                 FROM liquidacion_jornada WHERE id_liquidacion = ?
                 ORDER BY fecha ASC, hora_entrada ASC, id_jornada ASC'
            );
            $qJ->execute([$idLiq]);
            $row['desglose'] = $qJ->fetchAll(PDO::FETCH_ASSOC);
        }

        return $row;
    }

    private function hasAdjustmentColumns(): bool
    {
        try {
            $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'mysql') {
                $q = $this->db->query("SHOW COLUMNS FROM `liquidacion` LIKE 'ajuste_monto'");
                return (bool)$q->fetch(PDO::FETCH_ASSOC);
            }
            $cols = $this->db->query("PRAGMA table_info(`liquidacion`)")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === 'ajuste_monto') {
                    return true;
                }
            }
        } catch (Throwable) {
            return false;
        }
        return false;
    }

    /** Recent issued liquidations for browsing and re-opening receipts (read-only). */
    public function recentLiquidations(int $limit = 30): array
    {
        try {
            $limit = max(1, min(100, $limit));
            $q = $this->db->query(
                "SELECT l.id_liquidacion, l.id_voluntario, l.fecha_desde, l.fecha_hasta,
                        l.total_horas_liquidadas, l.tarifa_hora_congelada, l.monto_total, l.fecha_emision,
                        p.nombre, p.apellido, p.dni, p.funcion_operativa
                 FROM liquidacion l
                 JOIN personal_voluntario p ON p.id_voluntario = l.id_voluntario
                 ORDER BY l.fecha_emision DESC, l.id_liquidacion DESC
                 LIMIT {$limit}"
            );
            return $q->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            return [];
        }
    }

    /** Map volunteer ID => latest liquidation ID overlapping the given week range. */
    public function periodLiquidationsByVolunteer(string $dateFrom, string $dateTo): array
    {
        try {
            $q = $this->db->prepare(
                'SELECT id_voluntario, MAX(id_liquidacion) AS id_liquidacion
                 FROM liquidacion
                 WHERE fecha_desde <= ? AND fecha_hasta >= ?
                 GROUP BY id_voluntario'
            );
            $q->execute([$dateTo, $dateFrom]);
            $map = [];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $map[(int)$row['id_voluntario']] = (int)$row['id_liquidacion'];
            }
            return $map;
        } catch (Throwable) {
            return [];
        }
    }

    /** Optional director justifications for previewed jornadas when column exists. */
    public function shiftJustifications(array $jornadaIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $jornadaIds), static fn($v) => $v > 0)));
        if ($ids === []) return [];
        try {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $q = $this->db->prepare("SELECT id_jornada, justificacion_directora FROM jornada WHERE id_jornada IN ($ph)");
            $q->execute($ids);
            $out = [];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $txt = trim((string)($r['justificacion_directora'] ?? ''));
                if ($txt !== '') $out[(int)$r['id_jornada']] = $txt;
            }
            return $out;
        } catch (Throwable) {
            return [];
        }
    }

    private function hasMembershipStorage(): bool
    {
        try {
            $this->db->query('SELECT id_liquidacion, id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada FROM liquidacion_jornada WHERE 1 = 0');
            return true;
        } catch (PDOException $e) {
            // Only a genuinely missing table permits the historical-summary fallback.
            if (($e->errorInfo[1] ?? null) === 1146 ||
                ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' &&
                 str_contains($e->getMessage(), 'no such table: liquidacion_jornada'))) return false;
            throw $e;
        }
    }

    private function requireMembershipStorage(): void
    {
        if (!$this->hasMembershipStorage()) {
            throw new RuntimeException('La emisión requiere la migración 022 de jornadas de liquidación.');
        }
    }

    private function validateRange(string $from, string $to): void
    {
        if (!preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/D', $from) ||
            !preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/D', $to)) {
            throw new InvalidArgumentException('Fechas con formato inválido. Use YYYY-MM-DD.');
        }
        if ($from > $to) {
            throw new InvalidArgumentException('La fecha de inicio debe ser anterior o igual a la fecha de fin.');
        }
    }
}
