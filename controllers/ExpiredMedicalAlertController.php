<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ExpiredMedicalAlert.php';

final class ExpiredMedicalAlertController
{
    public function __construct(private ExpiredMedicalAlert $alerts) {}

    public function show(array $user): void
    {
        try {
            $rows = $this->alerts->pendingForDirector((int)($user['id_usuario'] ?? 0));
        } catch (DomainException $e) {
            http_response_code(403);
            echo $e->getMessage();
            return;
        }
        renderView('alerts/expired-medicals', ['rows' => $rows, 'user' => $user]);
    }
}
