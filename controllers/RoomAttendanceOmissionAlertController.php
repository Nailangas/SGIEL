<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/RoomAttendanceOmissionAlert.php';
final class RoomAttendanceOmissionAlertController
{
    public function __construct(private RoomAttendanceOmissionAlert $alerts) {}
    public function show(array $user): void
    {
        try { $rows = $this->alerts->pendingForDirector((int)($user['id_usuario'] ?? 0)); }
        catch (DomainException $e) { AuthMiddleware::renderAccessDenied($e->getMessage()); return; }
        renderView('alerts/room-attendance-omissions', ['rows'=>$rows, 'user'=>$user]);
    }
}
