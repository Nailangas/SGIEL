<?php
declare(strict_types=1);

final class SpaceController
{
    public function __construct(private SpaceRegistry $registry, private DirectorPolicy $directors) {}

    public function handle(array $user, bool $save = false): void
    {
        if (!$this->directors->isDirector((int) $user['id_usuario'])) {
            require_once __DIR__ . '/../middleware/AuthMiddleware.php'; AuthMiddleware::renderAccessDenied('Solo la Directora activa puede registrar salas.');
            return;
        }
        if ($save) {
            if (!validCsrf()) {
                http_response_code(403);
                echo 'Solicitud inválida.';
                return;
            }
            $action = $_POST['accion'] ?? 'crear';
            try {
                if ($action === 'editar') {
                    $summary = $this->registry->update($_POST, (int) $user['id_usuario']);
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        if ($summary['inactivated']) {
                            $released = (int) $summary['released_infants'];
                            $_SESSION['space_flash'] = [
                                'type' => 'warning',
                                'room' => $summary['room_name'],
                                'released' => $released,
                                'message' => $released > 0
                                    ? "Sala \"{$summary['room_name']}\" inactivada. {$released} infante(s) pasaron a condición de \"Falta asignar sala\" en el padrón (conservando su historial y ficha médica)."
                                    : "Sala \"{$summary['room_name']}\" inactivada. No había infantes con matrícula vigente en este espacio.",
                            ];
                        } else {
                            $_SESSION['space_flash'] = [
                                'type' => 'success',
                                'room' => $summary['room_name'],
                                'released' => 0,
                                'message' => "Cambios guardados en \"{$summary['room_name']}\".",
                            ];
                        }
                    }
                } elseif ($action === 'crear') {
                    $this->registry->create(SpaceRegistry::validate($_POST), (int) $user['id_usuario']);
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['space_flash'] = [
                            'type' => 'success',
                            'room' => trim((string) ($_POST['nombre'] ?? '')),
                            'released' => 0,
                            'message' => 'Espacio formativo registrado correctamente.',
                        ];
                    }
                } elseif ($action === 'lote_inactivar') {
                    $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
                    $res = $this->registry->batchInactivate($ids, (int) $user['id_usuario']);
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['space_flash'] = [
                            'type' => 'warning',
                            'released' => $res['released_infants'],
                            'message' => "Se inactivaron {$res['count']} sala(s). {$res['released_infants']} infante(s) quedaron en condición de \"Falta asignar sala\".",
                        ];
                    }
                } elseif ($action === 'lote_reactivar') {
                    $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
                    $count = $this->registry->batchReactivate($ids, (int) $user['id_usuario']);
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['space_flash'] = [
                            'type' => 'success',
                            'released' => 0,
                            'message' => "Se reactivaron {$count} sala(s) correctamente.",
                        ];
                    }
                } elseif ($action === 'lote_eliminar') {
                    $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
                    $count = $this->registry->batchDelete($ids, (int) $user['id_usuario']);
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['space_flash'] = [
                            'type' => 'success',
                            'released' => 0,
                            'message' => "Se eliminaron {$count} sala(s) sin historial.",
                        ];
                    }
                } elseif ($action === 'designar_habitual' || $action === 'cubrir_hoy') {
                    $idEspacio = filter_var($_POST['id_espacio'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $idAuxiliar = filter_var($_POST['id_auxiliar'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $turno = $_POST['turno'] ?? '';
                    if (!$idEspacio || !$idAuxiliar || !in_array($turno, ['Manana', 'Tarde'], true)) {
                        throw new InvalidArgumentException();
                    }
                    if (!class_exists('RoomShiftAssignment')) {
                        $modelPath = dirname(__DIR__) . '/models/RoomShiftAssignment.php';
                        if (is_file($modelPath)) {
                            require_once $modelPath;
                        }
                    }
                    $assignments = new RoomShiftAssignment($this->registry->db());
                    if ($action === 'designar_habitual') {
                        $assignments->setHabitual((int) $idEspacio, $turno, (int) $idAuxiliar, (int) $user['id_usuario']);
                        $msg = 'Auxiliar habitual designado correctamente para la sala.';
                    } else {
                        $forzar = ($_POST['forzar'] ?? '') === '1';
                        $assignments->assign((int) $idEspacio, date('Y-m-d'), $turno, (int) $idAuxiliar, (int) $user['id_usuario'], $forzar);
                        $msg = 'Cobertura temporal para hoy asignada correctamente.';
                    }
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['space_flash'] = [
                            'type' => 'success',
                            'released' => 0,
                            'message' => $msg,
                        ];
                    }
                } else {
                    throw new InvalidArgumentException();
                }
            } catch (InvalidArgumentException) {
                http_response_code(422);
                echo 'Datos inválidos. Revisá los campos.';
                return;
            } catch (DomainException $error) {
                $isBatchOrCustody = in_array($action, ['lote_inactivar', 'lote_reactivar', 'lote_eliminar', 'designar_habitual', 'cubrir_hoy'], true);
                if ($isBatchOrCustody && session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['space_flash'] = [
                        'type' => 'danger',
                        'released' => 0,
                        'message' => $error->getMessage(),
                    ];
                    redirectTo('/salas/alta');
                }
                http_response_code(422);
                echo $error->getMessage();
                return;
            }
            redirectTo('/salas/alta');
        }
        $flash = null;
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['space_flash'])) {
            $flash = $_SESSION['space_flash'];
            unset($_SESSION['space_flash']);
        }
        renderView('spaces/create', [
            'spaces' => $this->registry->all(),
            'details' => $this->registry->operationalDetails(),
            'flash' => $flash,
        ]);
    }
}
