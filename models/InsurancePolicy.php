<?php
declare(strict_types=1);

final class InsurancePolicy
{
    public const COVERAGES = ['Edilicio EBY', 'Responsabilidad Civil', 'Accidentes Personales Voluntariado'];

    public function __construct(private PDO $db) {}

    public function list(): array
    {
        $q = $this->db->query('SELECT * FROM poliza_seguro ORDER BY fecha_vencimiento ASC');
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save(array $data, int $userId): int
    {
        $num = trim($data['numero_poliza'] ?? '');
        $cia = trim($data['compania_aseguradora'] ?? '');
        $tipo = trim($data['tipo_cobertura'] ?? '');
        $desde = trim($data['fecha_vigencia_desde'] ?? '');
        $hasta = trim($data['fecha_vencimiento'] ?? '');

        if ($num === '' || $cia === '' || !in_array($tipo, self::COVERAGES, true)) {
            throw new InvalidArgumentException('Datos de póliza incompletos o tipo inválido.');
        }
        if (!preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/D', $desde) ||
            !preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/D', $hasta) ||
            $desde > $hasta) {
            throw new InvalidArgumentException('Rango de fechas de vigencia inválido.');
        }

        $ins = $this->db->prepare(
            'INSERT INTO poliza_seguro (numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vigencia_desde, fecha_vencimiento, estado_poliza)
             VALUES (?, ?, ?, ?, ?, "Vigente")'
        );
        $ins->execute([$num, $cia, $tipo, $desde, $hasta]);
        $id = (int)$this->db->lastInsertId();

        $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
        $audit->execute([$userId, 'Registrar Poliza Seguro', 'poliza_seguro', $id, "Póliza $num ($tipo) - $cia", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

        return $id;
    }
}
