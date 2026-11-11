<?php
declare(strict_types=1);

final class MedicalRecord
{
    public function __construct(private PDO $db) {}

    public function getFullRecord(int $idInfante): ?array
    {
        $qInf = $this->db->prepare('SELECT id_infante, dni, nombre, apellido FROM infante WHERE id_infante = ?');
        $qInf->execute([$idInfante]);
        $inf = $qInf->fetch(PDO::FETCH_ASSOC);
        if (!$inf) return null;

        // Ficha básica
        $qFicha = $this->db->prepare('SELECT * FROM ficha_medica WHERE id_infante = ?');
        $qFicha->execute([$idInfante]);
        $ficha = $qFicha->fetch(PDO::FETCH_ASSOC) ?: null;

        $vacunas = [];
        $alergias = [];
        $aptos = [];
        $cardio = [];

        if ($ficha) {
            $idFicha = (int)$ficha['id_ficha'];

            $qVac = $this->db->prepare('SELECT * FROM vacuna_infante WHERE id_ficha = ? ORDER BY id_vacuna ASC');
            $qVac->execute([$idFicha]);
            $vacunas = $qVac->fetchAll(PDO::FETCH_ASSOC);

            $qAle = $this->db->prepare('SELECT * FROM alergia_infante WHERE id_ficha = ? ORDER BY id_alergia ASC');
            $qAle->execute([$idFicha]);
            $alergias = $qAle->fetchAll(PDO::FETCH_ASSOC);

            $qApto = $this->db->prepare('SELECT * FROM apto_fisico WHERE id_ficha = ? ORDER BY id_apto DESC');
            $qApto->execute([$idFicha]);
            $aptos = $qApto->fetchAll(PDO::FETCH_ASSOC);

            $qCar = $this->db->prepare('SELECT * FROM estudio_cardiograma WHERE id_ficha = ? ORDER BY id_cardiograma DESC');
            $qCar->execute([$idFicha]);
            $cardio = $qCar->fetchAll(PDO::FETCH_ASSOC);
        }

        return [
            'infante' => $inf,
            'ficha' => $ficha,
            'vacunas' => $vacunas,
            'alergias' => $alergias,
            'aptos' => $aptos,
            'cardio' => $cardio,
        ];
    }

    public function saveBasic(int $idInfante, array $data, int $userId): int
    {
        $grupo = trim($data['grupo_sanguineo'] ?? 'O');
        $factor = trim($data['factor_rh'] ?? '+');
        $peso = (float)($data['peso_kg'] ?? 0);
        $talla = (float)($data['talla_cm'] ?? 0);
        $caps23 = !empty($data['derivacion_caps23']) ? 1 : 0;
        $escuela45 = trim($data['seguimiento_escuela45'] ?? '');

        if (!in_array($grupo, ['A', 'B', 'AB', 'O'], true) || !in_array($factor, ['+', '-'], true)) {
            throw new InvalidArgumentException('Grupo sanguíneo o factor RH inválido.');
        }

        $this->db->beginTransaction();
        try {
            $qCheck = $this->db->prepare('SELECT id_ficha FROM ficha_medica WHERE id_infante = ?');
            $qCheck->execute([$idInfante]);
            $idFicha = $qCheck->fetchColumn();

            $today = date('Y-m-d');
            if ($idFicha) {
                $upd = $this->db->prepare(
                    'UPDATE ficha_medica
                     SET grupo_sanguineo = ?, factor_rh = ?, peso_kg = ?, talla_cm = ?, derivacion_caps23 = ?, seguimiento_escuela45 = ?, ultima_actualizacion = ?
                     WHERE id_ficha = ?'
                );
                $upd->execute([$grupo, $factor, $peso, $talla, $caps23, $escuela45 ?: null, $today, $idFicha]);
                $finalId = (int)$idFicha;
            } else {
                $ins = $this->db->prepare(
                    'INSERT INTO ficha_medica (id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, seguimiento_escuela45, ultima_actualizacion)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$idInfante, $grupo, $factor, $peso, $talla, $caps23, $escuela45 ?: null, $today]);
                $finalId = (int)$this->db->lastInsertId();
            }

            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$userId, 'Actualizar Ficha Basica', 'ficha_medica', $finalId, "Grupo $grupo$factor, Peso $peso kg, Talla $talla cm", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

            $this->db->commit();
            return $finalId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function addVaccine(int $idFicha, string $nombre, string $dosis, string $estado, ?string $fecha, int $userId): void
    {
        $nombre = trim($nombre);
        $dosis = trim($dosis);
        if ($nombre === '' || $dosis === '') throw new InvalidArgumentException('Nombre y dosis son obligatorios.');

        $ins = $this->db->prepare('INSERT INTO vacuna_infante (id_ficha, nombre_vacuna, dosis, estado_vacunacion, fecha_aplicacion) VALUES (?, ?, ?, ?, ?)');
        $ins->execute([$idFicha, $nombre, $dosis, $estado, $fecha ?: null]);
    }

    public function addAllergy(int $idFicha, string $alergeno, string $dieta, string $gravedad, int $userId): void
    {
        $alergeno = trim($alergeno);
        $dieta = trim($dieta);
        if ($alergeno === '' || $dieta === '') throw new InvalidArgumentException('Alérgeno y dieta sustituta obligatorios.');

        $ins = $this->db->prepare('INSERT INTO alergia_infante (id_ficha, alergeno_prohibido, dieta_sustituta, nivel_gravedad, activa) VALUES (?, ?, ?, ?, 1)');
        $ins->execute([$idFicha, $alergeno, $dieta, $gravedad]);
    }

    public function addCardio(int $idFicha, string $fecha, string $cardiologo, string $matricula, string $resultado, string $indicaciones, int $userId): void
    {
        $cardiologo = trim($cardiologo);
        $matricula = trim($matricula);
        $indicaciones = trim($indicaciones);

        // Check constraint rule: if Patológico, indicaciones are mandatory
        if ($resultado === 'Patologico' && $indicaciones === '') {
            throw new DomainException('Restricción cardiológica: Ante un resultado Patológico es obligatorio asentar las indicaciones médicas de cuidado.');
        }

        $ins = $this->db->prepare(
            'INSERT INTO estudio_cardiograma (id_ficha, fecha_estudio, cardiologo_firmante, matricula_profesional, resultado_diagnostico, indicaciones_cuidado)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$idFicha, $fecha, $cardiologo, $matricula, $resultado, $indicaciones ?: null]);
    }
}
