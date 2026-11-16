<?php
declare(strict_types=1);

final class SpaceController
{
    public function __construct(private SpaceRegistry $registry, private DirectorPolicy $directors) {}

    public function handle(array $user, bool $save = false): void
    {
        if (!$this->directors->isDirector((int) $user['id_usuario'])) {
            http_response_code(403);
            echo 'Solo la Directora activa puede registrar salas.';
            return;
        }
        if ($save) {
            if (!validCsrf()) {
                http_response_code(403);
                echo 'Solicitud inválida.';
                return;
            }
            try {
                $action = $_POST['accion'] ?? 'crear';
                if ($action === 'editar') {
                    $this->registry->update($_POST, (int) $user['id_usuario']);
                } elseif ($action === 'crear') {
                    $this->registry->create(SpaceRegistry::validate($_POST), (int) $user['id_usuario']);
                } else {
                    throw new InvalidArgumentException();
                }
            } catch (InvalidArgumentException) {
                http_response_code(422);
                echo 'Datos inválidos. Revisá los campos.';
                return;
            } catch (DomainException $error) {
                http_response_code(422);
                echo $error->getMessage();
                return;
            }
            redirectTo('/salas/alta');
        }
        renderView('spaces/create', ['spaces' => $this->registry->all()]);
    }
}
