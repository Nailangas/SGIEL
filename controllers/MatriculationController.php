<?php
declare(strict_types=1);

final class MatriculationController
{
    public function __construct(private InfantMatriculation $model, private PDO $db) {}

    public function form(array $user): void
    {
        $idInfante = filter_input(INPUT_GET, 'id_infante', FILTER_VALIDATE_INT);
        $infante = null;
        if ($idInfante) {
            $q = $this->db->prepare('SELECT id_infante, dni, nombre, apellido FROM infante WHERE id_infante = ?');
            $q->execute([$idInfante]);
            $infante = $q->fetch(PDO::FETCH_ASSOC);
        }

        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio, cupo_maximo, cupo_disponible FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);

        $error = $_SESSION['mat_error'] ?? '';
        $success = $_SESSION['mat_success'] ?? '';
        unset($_SESSION['mat_error'], $_SESSION['mat_success']);

        renderView('infants/matriculate', [
            'infante' => $infante,
            'spaces' => $spaces,
            'currentYear' => (int)date('Y'),
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function matriculate(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        $idInfante = filter_input(INPUT_POST, 'id_infante', FILTER_VALIDATE_INT);
        $idEspacio = filter_input(INPUT_POST, 'id_espacio', FILTER_VALIDATE_INT);
        $cicloLectivo = filter_input(INPUT_POST, 'ciclo_lectivo', FILTER_VALIDATE_INT) ?: (int)date('Y');

        if (!$idInfante || !$idEspacio) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }

        try {
            $idMatricula = $this->model->matriculate($idInfante, $idEspacio, $cicloLectivo, (int)$user['id_usuario']);
            $_SESSION['mat_success'] = '¡Matriculación confirmada exitosamente!';
            redirectTo('/infantes/legajo?id=' . $idInfante);
        } catch (DomainException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            echo escape($e->getMessage());
            return;
        }
    }

    public function dossier(array $user): void
    {
        $idInfante = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$idInfante) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }

        $dossier = $this->model->dossier($idInfante);
        if (!$dossier) {
            http_response_code(404); echo 'Infante no encontrado.'; return;
        }

        $success = $_SESSION['mat_success'] ?? '';
        unset($_SESSION['mat_success']);

        renderView('infants/dossier', [
            'd' => $dossier,
            'userRole' => $user['role'],
            'success' => $success,
        ]);
    }
}
