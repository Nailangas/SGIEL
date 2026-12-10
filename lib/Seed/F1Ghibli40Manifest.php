<?php
declare(strict_types=1);

final class F1Ghibli40Manifest
{
    /**
     * Parsea el archivo de datos determinísticos database/datos_prueba_sgiel.txt
     */
    public static function parseFile(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new InvalidArgumentException("Dataset file not found: $filePath");
        }
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException("Could not read file: $filePath");
        }
        return self::parse($content);
    }

    public static function parse(string $content): array
    {
        $lines = preg_split("/\r\n|\n|\r/", $content);
        $currentSection = '';
        $data = [
            'meta' => [],
            'personal_voluntario' => [],
            'espacios_formativos' => [],
            'asignaciones_custodia' => [],
            'jornadas_laborales' => [],
            'tutores_responsables' => [],
            'infantes' => [],
            'matriculas' => [],
            'lista_espera_fifo' => [],
            'fichas_medicas' => [],
            'alergias_infante' => [],
            'vacunas_infante' => [],
            'certificados_apto_fisico' => [],
            'estudios_cardiograma' => [],
            'asistencia_hoy' => [],
            'polizas_seguro_eby' => [],
            'liquidaciones' => [],
            'retiros_anticipados' => [],
            'avisos_inasistencia' => [],
            'reportes_memoria' => [],
            'incidencias_seguros' => [],
            'alertas_sistema' => [],
        ];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (preg_match('/^\[([A-Z0-9_]+)\]$/', $trimmed, $m)) {
                $currentSection = strtolower($m[1]);
                continue;
            }

            if ($currentSection === 'meta') {
                if (str_contains($trimmed, '=')) {
                    [$k, $v] = explode('=', $trimmed, 2);
                    $data['meta'][trim($k)] = trim($v);
                }
                continue;
            }

            if (!isset($data[$currentSection])) {
                continue;
            }

            $parts = array_map('trim', explode('|', $trimmed));
            $data[$currentSection][] = $parts;
        }

        return $data;
    }
}
