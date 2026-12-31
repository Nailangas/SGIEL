<?php
declare(strict_types=1);

final class PreventiveHealthController
{
    public function __construct(private PDO $db) {}

    public function show(array $user): void
    {
        $actor = (int)($user['id_usuario'] ?? 0);
        $preview = ($user['preview_role'] ?? '') === 'Auxiliar de Sala';
        if (!in_array($user['role'] ?? '', ['Personal Pedagogico', 'Auxiliar de Sala'], true) || $actor <= 0) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        if ($preview) {
            $allowed = (new DirectorPolicy($this->db))->isDirector($actor);
        } else {
            $q = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Auxiliar de Sala' AND activo = 1");
            $q->execute([$actor]);
            $allowed = (bool)$q->fetchColumn();
        }
        if (!$allowed) { http_response_code(403); echo 'Acceso denegado.'; return; }

        $id = $_GET['id'] ?? null;
        if ($id !== null && (!is_string($id) || !ctype_digit($id) || (int)$id <= 0)) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }
        $sql = 'SELECT id_infante, nombre, apellido FROM infante';
        if ($id !== null) $sql .= ' WHERE id_infante = ?';
        $sql .= ' ORDER BY apellido, nombre';
        $q = $this->db->prepare($sql);
        $q->execute($id === null ? [] : [(int)$id]);
        $infants = $q->fetchAll(PDO::FETCH_ASSOC);
        if ($id !== null && !$infants) { http_response_code(404); echo 'Infante no encontrado.'; return; }
        $record = null;
        if ($id !== null) {
            $q = $this->db->prepare('SELECT id_ficha, grupo_sanguineo, factor_rh FROM ficha_medica WHERE id_infante = ?');
            $q->execute([(int)$id]);
            $record = $q->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($record) {
                $q = $this->db->prepare('SELECT alergeno, severidad, menu_sustituto_indicado FROM alergia_infante WHERE id_ficha = ? AND activa = 1 ORDER BY id_alergia');
                $q->execute([(int)$record['id_ficha']]);
                $record['alergias'] = $q->fetchAll(PDO::FETCH_ASSOC);
                $q = $this->db->prepare("SELECT a.tipo_alerta FROM vacuna_infante v JOIN alerta_sistema a ON a.id_alerta = v.id_alerta_pendiente WHERE v.id_ficha = ? AND v.estado_vacunacion = 'Pendiente' AND a.tipo_alerta = 'Dosis Pendiente' AND a.leida = 0 ORDER BY v.id_vacuna");
                $q->execute([(int)$record['id_ficha']]);
                $record['alertas'] = $q->fetchAll(PDO::FETCH_ASSOC);
                $q = $this->db->prepare('SELECT fecha_vencimiento FROM apto_fisico WHERE id_ficha = ? ORDER BY id_apto DESC LIMIT 1');
                $q->execute([(int)$record['id_ficha']]);
                $record['apto_vencimiento'] = $q->fetchColumn() ?: null;
            }
        }
        renderView('medical/preventive-list', ['user' => $user, 'infants' => $infants, 'record' => $record, 'detail' => $id !== null]);
    }
}
