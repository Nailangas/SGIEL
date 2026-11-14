<?php
declare(strict_types=1);

final class ParametroSistema
{
    public const FIELDS = ['vacante_horas', 'disponibilidad_horas', 'manana_inicio', 'manana_fin', 'tarde_inicio', 'tarde_fin', 'faltas_limite', 'tarifa_hora', 'alerta_seguro_dias', 'comedor_corte_turno_hora'];
    public function __construct(private PDO $db) {}

    public function current(): array
    {
        $row = $this->db->query('SELECT * FROM parametro_sistema WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new RuntimeException('System settings missing.');
        $row['alerta_seguro_dias'] = isset($row['alerta_seguro_dias']) ? (int) $row['alerta_seguro_dias'] : 7;
        $row['comedor_corte_turno_hora'] ??= '13:00';
        if ($row['tarifa_hora'] !== null) $row['tarifa_hora'] = number_format((float) $row['tarifa_hora'], 2, '.', '');
        return $row;
    }

    public static function validate(array $input): array
    {
        $values = [];
        foreach (self::FIELDS as $key) {
            if (in_array($key, ['alerta_seguro_dias', 'comedor_corte_turno_hora'], true) && !array_key_exists($key, $input)) continue;
            $value = $input[$key] ?? null;
            if (!is_string($value) || strlen($value) > 20) throw new InvalidArgumentException();
            $values[$key] = trim($value) === '' ? null : trim($value);
        }
        foreach (['vacante_horas', 'disponibilidad_horas', 'faltas_limite'] as $key) {
            if ($key === 'faltas_limite' && $values[$key] === null) continue;
            if (!preg_match('/^[1-9][0-9]{0,3}$/D', $values[$key] ?? '')) throw new InvalidArgumentException();
            $values[$key] = (int) $values[$key];
        }
        if (array_key_exists('alerta_seguro_dias', $values)) {
            if (!preg_match('/^[1-9][0-9]{0,2}$/D', (string) ($values['alerta_seguro_dias'] ?? '')) || (int) $values['alerta_seguro_dias'] > 365) throw new InvalidArgumentException();
            $values['alerta_seguro_dias'] = (int) $values['alerta_seguro_dias'];
        }
        if (array_key_exists('comedor_corte_turno_hora', $values) && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $values['comedor_corte_turno_hora'] ?? '')) throw new InvalidArgumentException();
        if ($values['tarifa_hora'] !== null) {
            if (!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D', $values['tarifa_hora']) || (float) $values['tarifa_hora'] <= 0) throw new InvalidArgumentException();
            $values['tarifa_hora'] = number_format((float) $values['tarifa_hora'], 2, '.', '');
        }
        foreach (['manana', 'tarde'] as $shift) {
            $start = $values[$shift . '_inicio']; $end = $values[$shift . '_fin'];
            if ($start === null && $end === null) continue;
            if (!$start || !$end || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $start) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $end) || $start >= $end) throw new InvalidArgumentException();
        }
        if ($values['manana_fin'] !== null && $values['tarde_inicio'] !== null && $values['manana_fin'] > $values['tarde_inicio']) throw new InvalidArgumentException();
        return $values;
    }

    public function save(array $values, int $version, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $old = $this->current();
            if ((int) $old['version'] !== $version) { $this->db->rollBack(); return false; }
            $this->db->query('SELECT alerta_seguro_dias FROM parametro_sistema WHERE id=1');
            $this->db->query('SELECT comedor_corte_turno_hora FROM parametro_sistema WHERE id=1');
            $values['alerta_seguro_dias'] ??= (int) $old['alerta_seguro_dias'];
            if (!is_int($values['alerta_seguro_dias']) || $values['alerta_seguro_dias'] < 1 || $values['alerta_seguro_dias'] > 365) throw new InvalidArgumentException();
            $values['comedor_corte_turno_hora'] ??= $old['comedor_corte_turno_hora'];
            if (!is_string($values['comedor_corte_turno_hora']) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $values['comedor_corte_turno_hora'])) throw new InvalidArgumentException();
            $changed = false;
            foreach ($values as $key => $value) {
                $before = $old[$key] === null ? null : (string) $old[$key];
                if ($key === 'tarifa_hora' && $before !== null) $before = number_format((float) $before, 2, '.', '');
                if ($before !== ($value === null ? null : (string) $value)) $changed = true;
            }
            if (!$changed) { $this->db->commit(); return true; }
            $assign = implode(', ', array_map(static fn($key) => "$key=:$key", self::FIELDS));
            $update = $this->db->prepare('UPDATE parametro_sistema SET ' . $assign . ', version=version+1 WHERE id=1 AND version=:version');
            $update->execute($values + ['version' => $version]);
            if ($update->rowCount() !== 1) { $this->db->rollBack(); return false; }
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?, ?, ?, 1, ?, ?)');
            $audit->execute([$userId, 'Modificar Parametros', 'parametro_sistema', json_encode(['antes' => array_intersect_key($old, $values), 'despues' => $values], JSON_THROW_ON_ERROR), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
