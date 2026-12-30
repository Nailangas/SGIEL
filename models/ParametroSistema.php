<?php
declare(strict_types=1);

final class ParametroSistema
{
    public const VACANTE_HORAS = 72;
    public const TEMPORAL_CODE_DEFAULT_MINUTES = 10;
    public const SESSION_IDLE_DEFAULT_MINUTES = 60;
    public const BASE_OLLAMA_MODELS = [
        'llama3.1:8b' => 'Redacción y asistencia general (Recomendado)',
        'qwen2.5:7b' => 'Análisis numérico y estadísticas',
        'llama3.2:3b' => 'Respuestas rápidas y livianas',
        'mistral:7b' => 'Redacción precisa y síntesis',
    ];
    public const FIELDS = ['vacante_horas', 'disponibilidad_horas', 'manana_inicio', 'manana_fin', 'tarde_inicio', 'tarde_fin', 'faltas_limite', 'tarifa_hora', 'alerta_seguro_dias', 'comedor_corte_turno_hora', 'kiosco_token_dias', 'ia_modelo', 'ia_timeout_segundos', 'paginacion_filas'];
    public function __construct(private PDO $db) {}

    /**
     * Consulta /api/tags en Ollama local (timeout 2s) y combina modelos descargados con el catálogo base de 16 GB RAM.
     *
     * @return array{online: bool, installed: list<array{name: string, parameter_size: string, size_gb: ?float}>, models: array<string, array{label: string, installed: bool, parameter_size: string, size_gb: ?float}>, error: string}
     */
    public static function detectOllamaModels(string $tagsUrl = 'http://127.0.0.1:11434/api/tags', int $timeoutSeconds = 2): array
    {
        $timeout = max(1, min(5, $timeoutSeconds));
        $installed = [];
        $online = false;
        $error = '';

        $ch = curl_init($tagsUrl);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => $timeout,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $raw = curl_exec($ch);
            $curlErr = curl_error($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($raw !== false && $curlErr === '' && $httpCode >= 200 && $httpCode < 300) {
                $decoded = json_decode((string) $raw, true);
                if (is_array($decoded) && is_array($decoded['models'] ?? null)) {
                    $online = true;
                    foreach ($decoded['models'] as $entry) {
                        if (!is_array($entry)) {
                            continue;
                        }
                        $name = trim((string) ($entry['name'] ?? ($entry['model'] ?? '')));
                        if ($name === '' || preg_match('~^[A-Za-z0-9][A-Za-z0-9._:/-]{0,99}$~D', $name) !== 1) {
                            continue;
                        }
                        $details = is_array($entry['details'] ?? null) ? $entry['details'] : [];
                        $paramSize = trim((string) ($details['parameter_size'] ?? ''));
                        $sizeBytes = isset($entry['size']) && is_numeric($entry['size']) ? (float) $entry['size'] : null;
                        $sizeGb = $sizeBytes !== null && $sizeBytes > 0 ? round($sizeBytes / (1024 * 1024 * 1024), 1) : null;
                        $installed[$name] = [
                            'name' => $name,
                            'parameter_size' => $paramSize,
                            'size_gb' => $sizeGb,
                        ];
                    }
                } else {
                    $error = 'Respuesta inválida de Ollama /api/tags.';
                }
            } else {
                $error = $curlErr !== '' ? $curlErr : "HTTP {$httpCode}";
            }
        } else {
            $error = 'No se pudo inicializar cURL.';
        }

        $models = [];
        foreach ($installed as $name => $meta) {
            $baseDesc = self::BASE_OLLAMA_MODELS[$name] ?? 'Modelo local';
            $specs = array_filter([
                $meta['parameter_size'] !== '' ? $meta['parameter_size'] : null,
                $meta['size_gb'] !== null ? number_format($meta['size_gb'], 1) . ' GB' : null,
            ]);
            $specSuffix = $specs !== [] ? ' (' . implode(' · ', $specs) . ')' : '';
            $models[$name] = [
                'label' => $baseDesc . $specSuffix . ' · Instalado',
                'installed' => true,
                'parameter_size' => $meta['parameter_size'],
                'size_gb' => $meta['size_gb'],
            ];
        }

        foreach (self::BASE_OLLAMA_MODELS as $baseName => $baseDesc) {
            if (!isset($models[$baseName])) {
                $models[$baseName] = [
                    'label' => $baseDesc . ($online ? ' · No descargado' : ' · Catálogo base'),
                    'installed' => false,
                    'parameter_size' => '',
                    'size_gb' => null,
                ];
            }
        }

        return [
            'online' => $online,
            'installed' => array_values($installed),
            'models' => $models,
            'error' => $error,
        ];
    }

    public function current(): array
    {
        $row = $this->db->query('SELECT * FROM parametro_sistema WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new RuntimeException('System settings missing.');
        $row['paginacion_filas'] ??= 20;
        $row['ia_modelo'] ??= 'llama3';
        $row['ia_timeout_segundos'] ??= 45;
        $row['kiosco_token_dias'] ??= 30;
        $row['alerta_seguro_dias'] ??= 7;
        $row['comedor_corte_turno_hora'] ??= '13:00';
        $row['fichaje_codigo_vigencia_minutos'] = self::temporalCodeMinutes($this->db);
        $row['sesion_inactividad_minutos'] = self::sessionIdleMinutes($this->db);
        if ($row['tarifa_hora'] !== null) $row['tarifa_hora'] = number_format((float) $row['tarifa_hora'], 2, '.', '');
        return $row;
    }

    public static function temporalCodeMinutes(PDO $db): int
    {
        return self::extraInt($db, 'fichaje_codigo_vigencia_minutos', 1, 60, self::TEMPORAL_CODE_DEFAULT_MINUTES);
    }

    public static function sessionIdleMinutes(PDO $db): int
    {
        return self::extraInt($db, 'sesion_inactividad_minutos', 5, 1440, self::SESSION_IDLE_DEFAULT_MINUTES);
    }

    private static function extraInt(PDO $db, string $key, int $min, int $max, int $default): int
    {
        try {
            $stmt = $db->prepare('SELECT valor FROM parametro_operativo_extra WHERE clave = ?');
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            if ($val !== false && is_numeric($val)) {
                $intVal = (int)$val;
                if ($intVal >= $min && $intVal <= $max) {
                    return $intVal;
                }
            }
        } catch (Throwable) {
            // Tabla opcional aún no creada; usar valor por defecto sin fallar en esquemas previos.
        }
        return $default;
    }

    /**
     * Convierte horas enteras almacenadas en base de datos al formato HH:MM para <input type="time">.
     */
    public static function formatHoursAsTime(int|string|null $hours): string
    {
        if ($hours === null || $hours === '') {
            return '';
        }
        $intHours = (int) $hours;
        if ($intHours < 1) {
            return '';
        }
        if ($intHours > 23) {
            return '23:00';
        }
        return sprintf('%02d:00', $intHours);
    }

    /**
     * Convierte un valor HH:MM (ej. 12:00 / 09:00) o entero positivo a horas enteras para BD.
     */
    public static function parseDisponibilidadHoras(string $value): int
    {
        $trimmed = trim($value);
        if (preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/D', $trimmed, $matches)) {
            if ($matches[2] !== '00') {
                throw new InvalidArgumentException();
            }
            $hours = (int) $matches[1];
            if ($hours < 1) {
                throw new InvalidArgumentException();
            }
            return $hours;
        }
        if (preg_match('/^[1-9][0-9]{0,3}$/D', $trimmed)) {
            return (int) $trimmed;
        }
        throw new InvalidArgumentException();
    }

    public static function validate(array $input): array
    {
        $values = [];
        foreach (self::FIELDS as $key) {
            if (in_array($key, ['alerta_seguro_dias', 'comedor_corte_turno_hora', 'kiosco_token_dias', 'ia_modelo', 'ia_timeout_segundos', 'paginacion_filas'], true) && !array_key_exists($key, $input)) continue;
            $value = $input[$key] ?? null;
            if (!is_string($value) || strlen($value) > ($key === 'ia_modelo' ? 100 : 20)) throw new InvalidArgumentException();
            $values[$key] = trim($value) === '' ? null : trim($value);
        }
        if (array_key_exists('paginacion_filas', $values)) {
            if (!preg_match('/^[1-9][0-9]{0,2}$/D', $values['paginacion_filas'] ?? '') || (int)$values['paginacion_filas'] < 5 || (int)$values['paginacion_filas'] > 100) throw new InvalidArgumentException();
            $values['paginacion_filas'] = (int)$values['paginacion_filas'];
        }
        if (array_key_exists('ia_modelo', $values) && !preg_match('~^[A-Za-z0-9][A-Za-z0-9._:/-]{0,99}$~D', $values['ia_modelo'] ?? '')) throw new InvalidArgumentException();
        if (array_key_exists('ia_timeout_segundos', $values)) {
            if (!preg_match('/^[1-9][0-9]{0,2}$/D', $values['ia_timeout_segundos'] ?? '') || (int)$values['ia_timeout_segundos'] > 300) throw new InvalidArgumentException();
            $values['ia_timeout_segundos'] = (int)$values['ia_timeout_segundos'];
        }
        foreach (['vacante_horas', 'disponibilidad_horas', 'faltas_limite'] as $key) {
            if ($key === 'faltas_limite' && $values[$key] === null) continue;
            if ($key === 'disponibilidad_horas') {
                $values[$key] = self::parseDisponibilidadHoras($values[$key] ?? '');
                continue;
            }
            if (!preg_match('/^[1-9][0-9]{0,3}$/D', $values[$key] ?? '')) throw new InvalidArgumentException();
            $values[$key] = (int) $values[$key];
        }
        if (array_key_exists('kiosco_token_dias', $values)) {
            if (!preg_match('/^[1-9][0-9]{0,2}$/D', $values['kiosco_token_dias'] ?? '') || (int)$values['kiosco_token_dias'] > 365) throw new InvalidArgumentException();
            $values['kiosco_token_dias'] = (int)$values['kiosco_token_dias'];
        }
        if (array_key_exists('alerta_seguro_dias', $values)) {
            if (!preg_match('/^[1-9][0-9]{0,2}$/D', $values['alerta_seguro_dias'] ?? '') || (int)$values['alerta_seguro_dias'] > 365) throw new InvalidArgumentException();
            $values['alerta_seguro_dias'] = (int)$values['alerta_seguro_dias'];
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
        if (array_key_exists('fichaje_codigo_vigencia_minutos', $input)) {
            $rawMin = $input['fichaje_codigo_vigencia_minutos'];
            if (!is_string($rawMin) || !preg_match('/^[1-9][0-9]?$/D', trim($rawMin)) || (int)trim($rawMin) < 1 || (int)trim($rawMin) > 60) {
                throw new InvalidArgumentException();
            }
            $values['fichaje_codigo_vigencia_minutos'] = (int)trim($rawMin);
        }
        if (array_key_exists('sesion_inactividad_minutos', $input)) {
            $rawIdle = $input['sesion_inactividad_minutos'];
            if (!is_string($rawIdle) || !preg_match('/^[1-9][0-9]{0,3}$/D', trim($rawIdle)) || (int)trim($rawIdle) < 5 || (int)trim($rawIdle) > 1440) {
                throw new InvalidArgumentException();
            }
            $values['sesion_inactividad_minutos'] = (int)trim($rawIdle);
        }
        return $values;
    }

    public function isDirector(int $userId): bool
    {
        return (new DirectorPolicy($this->db))->isDirector($userId);
    }

    public function save(array $values, int $version, int $userId): bool
    {
        if (!isset($values['vacante_horas']) || !is_int($values['vacante_horas']) || $values['vacante_horas'] < 1 || $values['vacante_horas'] > 9999) throw new InvalidArgumentException();
        $extraMinutes = null;
        if (array_key_exists('fichaje_codigo_vigencia_minutos', $values)) {
            $extraMinutes = $values['fichaje_codigo_vigencia_minutos'];
            unset($values['fichaje_codigo_vigencia_minutos']);
            if (!is_int($extraMinutes) || $extraMinutes < 1 || $extraMinutes > 60) throw new InvalidArgumentException();
        }
        $sessionIdleMinutes = null;
        if (array_key_exists('sesion_inactividad_minutos', $values)) {
            $sessionIdleMinutes = $values['sesion_inactividad_minutos'];
            unset($values['sesion_inactividad_minutos']);
            if (!is_int($sessionIdleMinutes) || $sessionIdleMinutes < 5 || $sessionIdleMinutes > 1440) throw new InvalidArgumentException();
        }
        $this->db->beginTransaction();
        try {
            $old = $this->current();
            if ((int) $old['version'] !== $version) { $this->db->rollBack(); return false; }
            $this->db->query('SELECT paginacion_filas FROM parametro_sistema WHERE id=1');
            $values['paginacion_filas'] ??= (int)$old['paginacion_filas'];
            if (!is_int($values['paginacion_filas']) || $values['paginacion_filas'] < 5 || $values['paginacion_filas'] > 100) throw new InvalidArgumentException();
            $this->db->query('SELECT ia_modelo, ia_timeout_segundos FROM parametro_sistema WHERE id=1');
            $values['ia_modelo'] ??= $old['ia_modelo'];
            $values['ia_timeout_segundos'] ??= (int)$old['ia_timeout_segundos'];
            if (!is_string($values['ia_modelo']) || !preg_match('~^[A-Za-z0-9][A-Za-z0-9._:/-]{0,99}$~D', $values['ia_modelo']) || !is_int($values['ia_timeout_segundos']) || $values['ia_timeout_segundos'] < 1 || $values['ia_timeout_segundos'] > 300) throw new InvalidArgumentException();
            $this->db->query('SELECT kiosco_token_dias FROM parametro_sistema WHERE id=1');
            $values['kiosco_token_dias'] ??= (int)$old['kiosco_token_dias'];
            if (!is_int($values['kiosco_token_dias']) || $values['kiosco_token_dias'] < 1 || $values['kiosco_token_dias'] > 365) throw new InvalidArgumentException();
            $this->db->query('SELECT alerta_seguro_dias FROM parametro_sistema WHERE id=1');
            $this->db->query('SELECT comedor_corte_turno_hora FROM parametro_sistema WHERE id=1');
            $values['comedor_corte_turno_hora'] ??= $old['comedor_corte_turno_hora'];
            if (!is_string($values['comedor_corte_turno_hora']) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $values['comedor_corte_turno_hora'])) throw new InvalidArgumentException();
            $values['alerta_seguro_dias'] ??= (int)$old['alerta_seguro_dias'];
            if (!is_int($values['alerta_seguro_dias']) || $values['alerta_seguro_dias'] < 1 || $values['alerta_seguro_dias'] > 365) throw new InvalidArgumentException();
            $changed = false;
            foreach ($values as $key => $value) {
                $before = $old[$key] === null ? null : (string) $old[$key];
                if ($key === 'tarifa_hora' && $before !== null) $before = number_format((float) $before, 2, '.', '');
                if ($before !== ($value === null ? null : (string) $value)) $changed = true;
            }
            $extraChanged = ($extraMinutes !== null && $extraMinutes !== (int)($old['fichaje_codigo_vigencia_minutos'] ?? self::TEMPORAL_CODE_DEFAULT_MINUTES));
            $idleChanged = ($sessionIdleMinutes !== null && $sessionIdleMinutes !== (int)($old['sesion_inactividad_minutos'] ?? self::SESSION_IDLE_DEFAULT_MINUTES));
            if (!$changed && !$extraChanged && !$idleChanged) { $this->db->commit(); return true; }
            if ($extraChanged || $idleChanged) {
                $extraReady = false;
                try {
                    $this->db->query('SELECT 1 FROM parametro_operativo_extra LIMIT 1');
                    $extraReady = true;
                } catch (Throwable) {
                }
                if (!$extraReady) {
                    $this->db->exec('CREATE TABLE IF NOT EXISTS parametro_operativo_extra (clave VARCHAR(64) PRIMARY KEY, valor VARCHAR(64) NOT NULL)');
                }
                $saveExtra = function (string $clave, string $valor): void {
                    $del = $this->db->prepare('DELETE FROM parametro_operativo_extra WHERE clave = ?');
                    $del->execute([$clave]);
                    $ins = $this->db->prepare('INSERT INTO parametro_operativo_extra (clave, valor) VALUES (?, ?)');
                    $ins->execute([$clave, $valor]);
                };
                if ($extraChanged) {
                    $saveExtra('fichaje_codigo_vigencia_minutos', (string)$extraMinutes);
                }
                if ($idleChanged) {
                    $saveExtra('sesion_inactividad_minutos', (string)$sessionIdleMinutes);
                }
            }
            $assign = implode(', ', array_map(static fn($key) => "$key=:$key", self::FIELDS));
            $update = $this->db->prepare('UPDATE parametro_sistema SET ' . $assign . ', version=version+1 WHERE id=1 AND version=:version');
            $update->execute($values + ['version' => $version]);
            if ($update->rowCount() !== 1) { $this->db->rollBack(); return false; }
            $auditAntes = array_intersect_key($old, $values);
            $auditDespues = $values;
            if ($extraChanged) {
                $auditAntes['fichaje_codigo_vigencia_minutos'] = (int)($old['fichaje_codigo_vigencia_minutos'] ?? self::TEMPORAL_CODE_DEFAULT_MINUTES);
                $auditDespues['fichaje_codigo_vigencia_minutos'] = $extraMinutes;
            }
            if ($idleChanged) {
                $auditAntes['sesion_inactividad_minutos'] = (int)($old['sesion_inactividad_minutos'] ?? self::SESSION_IDLE_DEFAULT_MINUTES);
                $auditDespues['sesion_inactividad_minutos'] = $sessionIdleMinutes;
            }
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?, ?, ?, 1, ?, ?)');
            $audit->execute([$userId, 'Modificar Parametros', 'parametro_sistema', json_encode(['antes' => $auditAntes, 'despues' => $auditDespues], JSON_THROW_ON_ERROR), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
