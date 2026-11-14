<?php
declare(strict_types=1);

final class PedagogicalObservationController
{
    public function __construct(private PedagogicalObservation $observations) {}

    public function handle(array $user, bool $save = false): void
    {
        $author = (int) $user['id_usuario'];
        if (!$this->observations->canAccess($author)) {
            http_response_code(403); echo 'Solo la Directora o una auxiliar de sala activa puede acceder a observaciones.'; return;
        }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $raw = ($save ? $_POST : $_GET)['id'] ?? null;
        if (!is_string($raw) || !preg_match('/^[1-9][0-9]{0,9}$/D', $raw) || (float) $raw > 2147483647) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }
        $id = (int) $raw;
        $infant = $this->observations->infant($id);
        if (!$infant) { http_response_code(404); echo 'Infante no encontrado.'; return; }
        if ($save) {
            try {
                $this->observations->create($id, $author, $_POST['observacion'] ?? null);
                redirectTo('/infantes/observaciones?id=' . $id);
            } catch (InvalidArgumentException) {
                http_response_code(422); echo 'Observación inválida.'; return;
            }
        }
        $rawPage = $_GET['pagina'] ?? '1';
        $page = is_string($rawPage) && preg_match('/^[1-9][0-9]{0,5}$/D', $rawPage) ? (int) $rawPage : 1;
        $limit = $this->observations->pageSize();
        $rows = $this->observations->history($id, $page, $limit);
        $more = count($rows) > $limit;
        if ($more) array_pop($rows);
        renderView('infants/observations', compact('infant', 'rows', 'page', 'more'));
    }
}
