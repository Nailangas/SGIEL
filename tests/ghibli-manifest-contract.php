<?php
declare(strict_types=1);
/**
 * Unified contract test for GhibliManifest:
 * Consolidates assignment, clinical, policy state, waiting-list policy, and reference date extraction.
 * Synthetic data only; zero production DB or private dataset file access.
 */
require_once __DIR__ . '/../lib/Seed/GhibliManifest.php';

if (($argv[1] ?? '') === '--probe') {
    $kind = $argv[2] ?? '';
    try {
        $d = json_decode(stream_get_contents(STDIN), true, 32, JSON_THROW_ON_ERROR);
        if ($kind === 'assignment') {
            $r = GhibliManifest::extractAssignment($d['line'], $d['rooms'], $d['staff']);
        } elseif ($kind === 'clinical') {
            $r = GhibliManifest::extractClinical($d['line'], 'f0', 'i0');
        } elseif ($kind === 'policy') {
            $r = ['state' => GhibliManifest::extractPolicyState($d['state'])];
        } else {
            throw new InvalidArgumentException('unknown_probe');
        }
        echo json_encode($r, JSON_THROW_ON_ERROR) . "\n";
        exit(0);
    } catch (Throwable) {
        $err = match ($kind) {
            'assignment' => 'dataset_assignment_reference',
            'clinical' => 'dataset_clinical_reference',
            'policy' => 'dataset_policy_state',
            default => 'unknown_probe',
        };
        fwrite(STDERR, json_encode(['error' => $err]) . "\n");
        exit(2);
    }
}

$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void {
    if (!$ok) {
        throw new RuntimeException($label);
    }
    ++$checks;
};

$probeCli = static function (string $kind, array $payload): array {
    $p = proc_open(
        [PHP_BINARY, __FILE__, '--probe', $kind],
        [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
        $pipes,
        null,
        null,
        ['bypass_shell' => true]
    );
    fwrite($pipes[0], json_encode($payload, JSON_THROW_ON_ERROR));
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($p), $out, $err];
};

$narrative = static function (int $capacity = 15): string {
    $tag = bin2hex(random_bytes(6));
    $s = "Fecha: 2026-11-16\n";
    for ($i = 0; $i < 6; $i++) {
        $s .= "- DNI: " . (70000000 + $i) . " | Nombre: Staff$i | Apellido: Generic$tag | WhatsApp: 000\n";
        if ($i < 3) {
            $s .= "- Función Operativa: Auxiliar de Sala | Especialidad: Generic\n"
                . "- Usuario web: user$tag$i | Email: user$tag$i@example.invalid | Contraseña web: " . bin2hex(random_bytes(8)) . " | Rol: Personal Pedagogico\n"
                . "- PIN Fichaje: " . sprintf('%04d', random_int(0, 9999)) . " | Valor Hora: 10 | Estado: Activo\n";
        } else {
            $s .= "- Función Operativa: Cocina y Comedor | PIN Fichaje: " . sprintf('%04d', random_int(0, 9999)) . " | Valor Hora: 10 | Estado: Activo\n";
        }
    }
    for ($i = 0; $i < 3; $i++) {
        $s .= "- Sala: Room$i | Tipo: Salita Maternal | Turno: Manana | Cupo Máximo: " . ($i === 0 ? $capacity : 5) . " | Ratio Auxiliar: 10\n";
    }
    for ($i = 0; $i < 6; $i++) {
        if ($i !== 1) {
            $s .= "- Tutor: Responsible Generic$i | DNI: " . (60000000 + $i) . " | Parentesco: Responsable | WhatsApp: 000 | Domicilio: Generic\n";
        }
        $s .= "- DNI: " . (80000000 + $i) . " | Nombre: Child$i | Apellido: Generic | Fecha Nac: 2020-01-01 | Estado: " . ($i === 5 ? 'Aspirante' : 'Activo') . "\n";
        if ($i < 5) {
            $room = $i < 2 ? 0 : ($i < 4 ? 1 : 2);
            $s .= "- Matrícula: Room$room | Turno: Manana | Ciclo: 2026 | Fecha Alta: 2026-11-02 | Estado: Vigente\n"
                . "- Ficha Médica (Actualizada: 2026-11-16): Grupo O | Factor + | Peso: 20 kg | Talla: 100 cm\n"
                . "- Cardiograma: 2026-11-10 | Cardiólogo: Generic | Matrícula: Generic | Resultado: Normal | Indicaciones: Ninguna\n";
        } else {
            $s .= "- Lista Espera: Room0 | Turno: Manana | Inscripción: 2026-11-03 08:00:00 | Estado: En Cola FIFO\n";
        }
    }
    foreach (['Edilicio EBY', 'Responsabilidad Civil', 'Accidentes Personales Voluntariado'] as $i => $coverage) {
        $s .= "- Póliza: Policy$tag$i | Aseguradora: Generic | Cobertura: $coverage | Vigencia: 2026-01-01 a 2027-01-01 | Estado: Vigente\n";
    }
    return $s;
};

try {
    // 1. Assignment reference
    $tag = bin2hex(random_bytes(6));
    $room = 'Sala' . $tag;
    $name = 'Auxiliar' . $tag . ' Apellido' . $tag;
    $d = ['line' => "$room | Fecha: 2026-11-16 | Turno: Manana -> $name", 'rooms' => [['name' => $room, 'key' => 's0']], 'staff' => [['name' => $name, 'key' => 'p0']]];
    $expected = ['room' => 's0', 'staff' => 'p0', 'date' => '2026-11-16', 'shift' => 'Manana'];
    $check(GhibliManifest::extractAssignment($d['line'], $d['rooms'], $d['staff']) === $expected, 'assignment exact extraction');
    $check($probeCli('assignment', $d) === [0, json_encode($expected) . "\n", ''], 'assignment CLI exact');
    $annotated = $d;
    $annotated['line'] .= ' (Titular, Activa)';
    $check(GhibliManifest::extractAssignment($annotated['line'], $annotated['rooms'], $annotated['staff']) === $expected, 'assignment coverage annotation stripped');
    foreach ([
        str_replace(' -> ', ' => ', $d['line']),
        str_replace('2026-11-16', '2026-02-30', $d['line']),
        str_replace('Manana', 'Mañana', $d['line']),
    ] as $badLine) {
        $caught = false;
        try { GhibliManifest::extractAssignment($badLine, $d['rooms'], $d['staff']); }
        catch (InvalidArgumentException $e) { $caught = $e->getMessage() === 'dataset_assignment_reference'; }
        $check($caught, 'assignment invalid rejected');
        $check($probeCli('assignment', ['line' => $badLine, 'rooms' => $d['rooms'], 'staff' => $d['staff']]) === [2, '', "{\"error\":\"dataset_assignment_reference\"}\n"], 'assignment invalid CLI sanitized');
    }

    // 2. Clinical reference
    $cLine = '- Ficha Médica (Actualizada: 2026-11-16): Grupo O | Factor + | Peso: 21.25 | Talla: 110.50 | Derivación CAPS 23: Sí';
    $cExp = ['key' => 'f0', 'id_infante' => 'i0', 'grupo_sanguineo' => 'O', 'factor_rh' => '+', 'peso_kg' => 21.25, 'talla_cm' => 110.5, 'derivacion_caps23' => 1, 'seguimiento_escuela45' => null, 'ultima_actualizacion' => '2026-11-16'];
    $check(GhibliManifest::extractClinical($cLine, 'f0', 'i0') === $cExp, 'clinical exact mapping');
    $check($probeCli('clinical', ['line' => $cLine]) === [0, json_encode($cExp) . "\n", ''], 'clinical CLI exact');
    $cUnits = str_replace(['Peso: 21.25', 'Talla: 110.50'], ['Peso: 21.25 kg', 'Talla: 110.50 cm'], $cLine);
    $check(GhibliManifest::extractClinical($cUnits, 'f0', 'i0') === $cExp, 'clinical units canonical');
    foreach ([str_replace('Grupo O', 'Grupo X', $cLine), str_replace('2026-11-16', '2026-02-30', $cLine), str_replace('Peso: 21.25 kg', 'Peso: 21.25 cm', $cUnits)] as $badC) {
        $caught = false;
        try { GhibliManifest::extractClinical($badC, 'f0', 'i0'); }
        catch (InvalidArgumentException $e) { $caught = $e->getMessage() === 'dataset_clinical_reference'; }
        $check($caught, 'clinical invalid rejected');
        $check($probeCli('clinical', ['line' => $badC]) === [2, '', "{\"error\":\"dataset_clinical_reference\"}\n"], 'clinical invalid CLI sanitized');
    }

    // 3. Policy state reference
    foreach (['Vigente', 'Proxima a Vencer', 'Vencida'] as $state) {
        foreach ([$state, $state . ' (vence en días desde 2030-01-01)'] as $text) {
            $check(GhibliManifest::extractPolicyState($text) === $state, "policy state $state");
            $check($probeCli('policy', ['state' => $text]) === [0, json_encode(['state' => $state]) . "\n", ''], "policy CLI $state");
        }
    }
    foreach (['Próxima a Vencer', 'vigente', 'Vigente (nested (note))', 'Unknown (note)'] as $badP) {
        $caught = false;
        try { GhibliManifest::extractPolicyState($badP); }
        catch (InvalidArgumentException $e) { $caught = $e->getMessage() === 'dataset_policy_state'; }
        $check($caught, 'policy invalid rejected');
        $check($probeCli('policy', ['state' => $badP]) === [2, '', "{\"error\":\"dataset_policy_state\"}\n"], 'policy invalid CLI sanitized');
    }

    // 4. Reference date extraction & adjustment
    foreach (['Fecha: 2026-11-17', 'FECHA DE REFERENCIA DEL SEED: 2026-11-17 (Lunes)', 'Fecha: 2024-02-29'] as $heading) {
        $check(GhibliManifest::extractReference($heading) === substr($heading, strpos($heading, ':') + 2, 10), 'valid reference date');
    }
    foreach (['', 'Fecha: 2026-02-29', 'Fecha: 2026-13-01', "Fecha: 2026-11-17\nFecha: 2026-11-18", 'FECHA DE REFERENCIA DEL SEED: desconocida'] as $badR) {
        $caught = false;
        try { GhibliManifest::extractReference($badR); }
        catch (InvalidArgumentException $e) { $caught = $e->getMessage() === 'dataset_reference_date'; }
        $check($caught, 'invalid reference date rejected');
    }

    // 5. Waiting-list policy & date swap invariance
    $text = $narrative();
    $m = GhibliManifest::parse($text, omitWaitingList: true);
    $f = $m->data['families'];
    $check($f['lista_espera'] === [] && count($f['infante']) === 6 && $f['infante'][5]['estado_expediente'] === 'Aspirante', 'omitWaitingList keeps aspirant unenrolled');
    $check($f['espacio_formativo'][0]['cupo_maximo'] === 15 && $f['espacio_formativo'][0]['cupo_disponible'] === 13, 'capacity preserved');
    $strict = GhibliManifest::parse($narrative(2));
    $check(count($strict->data['families']['lista_espera']) === 1, 'strict default preserves valid FIFO');
    $newRef = GhibliManifest::parse(str_replace('Fecha: 2026-11-16', 'FECHA DE REFERENCIA DEL SEED: 2026-11-17 (Lunes)', $text), omitWaitingList: true);
    $check($m->data['as_of'] === '2026-11-16' && $newRef->data['as_of'] === '2026-11-17', 'date adjustment updates as_of cleanly');
    $check($m->data['families']['infante'] === $newRef->data['families']['infante'] && $m->data['secrets'] === $newRef->data['secrets'], 'date adjustment preserves families and secrets');

    echo "PASS $checks checks\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: ' . $e->getMessage() . "\n");
    exit(1);
}
