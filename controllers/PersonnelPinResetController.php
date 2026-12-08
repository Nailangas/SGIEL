<?php
declare(strict_types=1);

final class PersonnelPinResetController
{
    public function __construct(private PersonnelPinReset $reset, private AdminAccessPolicy $admins) {}

    public function handle(array $user, bool $save = false): void
    {
        if (!$this->admins->actorCanAdmin((int) $user['id_usuario'])) {
            http_response_code(403); echo 'Solo administradores activos pueden regenerar PIN.'; return;
        }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $id = ($save ? $_POST : $_GET)['id'] ?? null;
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id)) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }
        $row = $this->reset->find((int) $id);
        if (!$row) { http_response_code(404); echo 'Personal no encontrado.'; return; }
        if (!(int) $row['activo']) { http_response_code(409); echo 'Personal inactivo.'; return; }
        $pin = null;
        $backupCode = null;
        $backupQrSvg = null;
        $resendEmail = null;
        $actionError = null;
        $temporalMinutes = $this->reset->temporalCodeMinutes();
        if ($save) {
            $mode = $_POST['modo'] ?? null;
            $entered = $_POST['pin'] ?? null;
            if ($mode === 'respaldo_temporal') {
                $tempCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $magicToken = bin2hex(random_bytes(12));
                $this->reset->createTemporaryCode((int)$id, (int)$user['id_usuario'], $tempCode, $magicToken, time() + ($temporalMinutes * 60), 'director_backup');
                $backupCode = $tempCode;
                if (!class_exists('QrCode') && is_file(dirname(__DIR__) . '/services/QrCode.php')) {
                    require_once dirname(__DIR__) . '/services/QrCode.php';
                }
                if (class_exists('QrCode')) {
                    $backupQrSvg = QrCode::toSvg('SGIEL-QR:' . $magicToken, 170);
                }
            } elseif ($mode === 'reenviar_codigo') {
                $email = trim((string)($row['email'] ?? ''));
                if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $actionError = 'El colaborador no tiene un correo electrónico válido registrado.';
                } else {
                    try {
                        $tempCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                        $magicToken = bin2hex(random_bytes(12));
                        $this->reset->createTemporaryCode((int)$id, (int)$user['id_usuario'], $tempCode, $magicToken, time() + ($temporalMinutes * 60), 'director_resend');
                        $confirmUrl = class_exists('KioskController') ? KioskController::buildMobileConfirmUrl($magicToken) : '';
                        $qrPayload = 'SGIEL-QR:' . $magicToken;
                        mailTransport()->sendKioskVerificationCode($email, $tempCode, $temporalMinutes, $confirmUrl, $qrPayload);
                        $resendEmail = $email;
                    } catch (Throwable) {
                        $actionError = 'No se pudo enviar el correo en este momento. Podés generar un QR y PIN temporal de respaldo.';
                    }
                }
            } else {
                if (($_POST['confirmar'] ?? null) !== '1' || !in_array($mode, ['ingresar', 'generar'], true)
                    || ($mode === 'ingresar' && (!is_string($entered) || !preg_match('/^[0-9]{4}$/D', $entered)))) {
                    http_response_code(422); echo 'PIN o modalidad inválidos.'; return;
                }
                $pin = $mode === 'generar' ? sprintf('%04d', random_int(0, 9999)) : $entered;
                try { $this->reset->reset((int) $id, (int) $user['id_usuario'], $pin); }
                catch (UnexpectedValueException) { http_response_code(409); echo 'Personal inactivo.'; return; }
            }
        }
        renderView('personnel/pin', [
            'row' => $row,
            'pin' => $pin,
            'backupCode' => $backupCode,
            'backupQrSvg' => $backupQrSvg,
            'temporalMinutes' => $temporalMinutes,
            'resendEmail' => $resendEmail,
            'actionError' => $actionError,
        ]);
    }
}
