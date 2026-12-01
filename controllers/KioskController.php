<?php
declare(strict_types=1);

final class KioskController
{
    private const VERIFICATION_WINDOW_SECONDS = 240; // Ventana estricta de 4 minutos (3-5 min)
    private const MAX_VERIFICATION_ATTEMPTS = 5;

    /** @param null|Closure(): MailTransport $mailFactory */
    public function __construct(
        private KioskAttendance $model,
        private KioskTerminal $terminal,
        private DirectorPolicy $directors,
        private ?Closure $mailFactory = null,
        private ?Closure $clock = null
    ) {}

    private function nowTs(): int
    {
        return $this->clock !== null ? (int)($this->clock)() : time();
    }

    public function manage(array $user, bool $post = false): void
    {
        if (!$this->directors->isDirector((int) $user['id_usuario'])) {
            $this->manageError('Solo la Directora activa puede habilitar la terminal.'); return;
        }
        if (!$post) {
            renderView('kiosk/terminal', [
                'terminals' => $this->terminal->recentTerminals(10),
                'currentValid' => $this->terminal->valid(),
            ]);
            return;
        }
        if (!validCsrf()) { $this->manageError('Solicitud inválida.'); return; }
        if (!$this->terminal->transportAllowed()) {
            http_response_code(403);
            if ($this->wantsHtml()) {
                renderView('kiosk/status', [
                    'statusHeading' => 'Conexión Segura Requerida (CU-13)',
                    'statusMessage' => 'Se requiere HTTPS para habilitar la terminal.',
                    'statusDetail' => 'Para resguardar el token criptográfico de la terminal única, la habilitación solo se permite sobre HTTPS o en entorno local autorizado (localhost / 127.0.0.1).',
                    'statusIcon' => 'fa-solid fa-lock',
                ]);
                return;
            }
            echo 'Se requiere HTTPS para habilitar la terminal.';
            return;
        }
        $this->terminal->enable((int) $user['id_usuario']);
        destroyWebSession();
        redirectTo('/fichaje?terminal_habilitada=1');
    }

    private function manageError(string $message): void
    {
        http_response_code(403);
        if ($this->wantsHtml()) {
            renderView('kiosk/status', ['statusMessage' => $message, 'statusDetail' => 'Volvé al inicio e ingresá nuevamente para continuar.']);
            return;
        }
        echo $message;
    }

    private function wantsHtml(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')
            && is_file(dirname(__DIR__) . '/views/kiosk/status.php');
    }

    private function authorized(): bool
    {
        if ($this->terminal->valid()) return true;
        http_response_code(403);
        if ($this->wantsHtml()) {
            renderView('kiosk/status', [
                'statusHeading' => 'Terminal Quiosco No Habilitada',
                'statusMessage' => 'Terminal no habilitada.',
                'statusDetail' => 'Este navegador aún no posee una credencial institucional activa para fichaje. Ingresá como Dirección en /terminal para autorizar el equipo.',
                'statusIcon' => 'fa-solid fa-desktop',
            ]);
            return false;
        }
        echo 'Terminal no habilitada.';
        return false;
    }

    public function show(): void
    {
        if (!$this->authorized()) return;
        $message = $_SESSION['kiosk_message'] ?? null;
        $error = $_SESSION['kiosk_error'] ?? null;
        unset($_SESSION['kiosk_message'], $_SESSION['kiosk_error']);

        $pending = $_SESSION['kiosk_pending_verification'] ?? null;
        $remainingSeconds = 0;
        if (is_array($pending)) {
            $remainingSeconds = (int)($pending['expires_at'] ?? 0) - $this->nowTs();
            if ($remainingSeconds <= 0) {
                unset($_SESSION['kiosk_pending_verification']);
                $pending = null;
                $remainingSeconds = 0;
            }
        }

        renderView('kiosk/index', [
            'message' => $message,
            'error' => $error,
            'terminalEnabled' => ($_GET['terminal_habilitada'] ?? '') === '1',
            'pendingVerification' => is_array($pending) ? [
                'masked_email' => (string)($pending['masked_email'] ?? ''),
                'nombre' => (string)($pending['nombre'] ?? ''),
                'remaining_seconds' => $remainingSeconds,
                'expires_time' => date('H:i:s', (int)$pending['expires_at']),
                'attempts_left' => max(0, self::MAX_VERIFICATION_ATTEMPTS - (int)($pending['attempts'] ?? 0)),
                'open_session' => !empty($pending['open_session']),
                'can_open_session' => !empty($pending['can_open_session']),
            ] : null,
        ]);
    }

    public function punch(): void
    {
        if (!$this->authorized()) return;
        $dni = $_POST['dni'] ?? '';
        $pin = $_POST['pin'] ?? '';

        if (!is_string($dni) || !is_string($pin)) {
            $this->punchError(400, 'Parámetros inválidos.'); return;
        }

        $verifyByEmail = in_array($_POST['verify_email'] ?? '', ['1', 'on'], true);
        $openAuxSession = in_array($_POST['open_aux_session'] ?? '', ['1', 'on'], true);

        try {
            if (!$verifyByEmail && !$openAuxSession) {
                $res = $this->model->recordPunch($dni, $pin);
                $_SESSION['kiosk_message'] = $res;
                redirectTo('/fichaje');
            }

            $vol = $this->model->verifyIdentityForChallenge($dni, $pin);
            $email = trim((string)($vol['email'] ?? ''));
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $this->punchError(422, 'Tu cuenta no posee un correo electrónico válido para verificación anti-suplantación.');
                return;
            }

            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $transport = $this->mailFactory !== null ? ($this->mailFactory)() : mailTransport();
            $transport->sendKioskVerificationCode($email, $code, (int)(self::VERIFICATION_WINDOW_SECONDS / 60));

            $roleName = (string)($vol['nombre_rol'] ?? '');
            $canOpenAux = (int)($vol['usuario_activo'] ?? 0) === 1
                && $vol['id_usuario'] !== null
                && in_array($roleName, ['Auxiliar de Sala', 'Personal Pedagogico'], true);

            $expiresAt = $this->nowTs() + self::VERIFICATION_WINDOW_SECONDS;
            $_SESSION['kiosk_pending_verification'] = [
                'id_voluntario' => (int)$vol['id_voluntario'],
                'id_usuario' => $vol['id_usuario'] !== null ? (int)$vol['id_usuario'] : null,
                'nombre' => "{$vol['apellido']}, {$vol['nombre']}",
                'masked_email' => self::maskEmail($email),
                'otp_hash' => hash('sha256', $code),
                'expires_at' => $expiresAt,
                'attempts' => 0,
                'open_session' => $openAuxSession && $canOpenAux,
                'can_open_session' => $canOpenAux,
                'password_hash' => (string)($vol['password_hash'] ?? ''),
                'debe_cambiar_password' => (int)($vol['debe_cambiar_password'] ?? 0),
                'csrf' => bin2hex(random_bytes(16)),
            ];

            $this->model->recordAuditEvent(
                $vol['id_usuario'] !== null ? (int)$vol['id_usuario'] : null,
                'Fichaje Verificacion Solicitada',
                'personal_voluntario',
                (int)$vol['id_voluntario'],
                ['ventana_segundos' => self::VERIFICATION_WINDOW_SECONDS, 'solicita_sesion_auxiliar' => $openAuxSession && $canOpenAux]
            );
        } catch (DomainException $e) {
            $this->punchError(409, $e->getMessage());
            return;
        } catch (InvalidArgumentException $e) {
            $this->punchError(422, $e->getMessage());
            return;
        } catch (Throwable) {
            $this->punchError(503, 'No se pudo enviar el código de verificación por correo en este momento.');
            return;
        }
        redirectTo('/fichaje');
    }

    public function verifyEmailChallenge(): void
    {
        if (!$this->authorized()) return;
        $pending = $_SESSION['kiosk_pending_verification'] ?? null;
        if (!is_array($pending)) {
            $_SESSION['kiosk_error'] = 'No hay una verificación de fichaje pendiente.';
            redirectTo('/fichaje');
        }

        $csrf = (string)($_POST['kiosk_csrf'] ?? '');
        if ($csrf === '' || !hash_equals((string)($pending['csrf'] ?? ''), $csrf)) {
            $this->punchError(403, 'Solicitud de verificación inválida.');
            return;
        }

        $now = $this->nowTs();
        if ($now > (int)($pending['expires_at'] ?? 0)) {
            unset($_SESSION['kiosk_pending_verification']);
            $this->model->recordAuditEvent(
                $pending['id_usuario'] ?? null,
                'Fichaje Verificacion Expirada',
                'personal_voluntario',
                (int)$pending['id_voluntario'],
                ['expirado_en' => date('Y-m-d H:i:s', $now)]
            );
            $_SESSION['kiosk_error'] = 'La ventana de verificación (4 minutos) expiró. Volvé a ingresar DNI y PIN.';
            redirectTo('/fichaje');
        }

        $code = trim((string)($_POST['otp_code'] ?? ''));
        if (preg_match('/\A[0-9]{6}\z/', $code) !== 1 || !hash_equals((string)$pending['otp_hash'], hash('sha256', $code))) {
            $attempts = (int)($pending['attempts'] ?? 0) + 1;
            if ($attempts >= self::MAX_VERIFICATION_ATTEMPTS) {
                unset($_SESSION['kiosk_pending_verification']);
                $this->model->recordAuditEvent(
                    $pending['id_usuario'] ?? null,
                    'Fichaje Verificacion Fallida',
                    'personal_voluntario',
                    (int)$pending['id_voluntario'],
                    ['motivo' => 'Limite de intentos superado']
                );
                $_SESSION['kiosk_error'] = 'Superaste el límite de intentos de verificación. Volvé a iniciar el fichaje.';
            } else {
                $_SESSION['kiosk_pending_verification']['attempts'] = $attempts;
                $left = self::MAX_VERIFICATION_ATTEMPTS - $attempts;
                $_SESSION['kiosk_error'] = "Código incorrecto. Intentos restantes: {$left}.";
            }
            redirectTo('/fichaje');
        }

        unset($_SESSION['kiosk_pending_verification']);
        try {
            $res = $this->model->recordVerifiedPunch((int)$pending['id_voluntario']);
            $this->model->recordAuditEvent(
                $pending['id_usuario'] ?? null,
                'Fichaje Verificacion Confirmada',
                'personal_voluntario',
                (int)$pending['id_voluntario'],
                ['tipo' => $res['tipo']]
            );

            if (!empty($pending['open_session']) && !empty($pending['can_open_session']) && !empty($pending['id_usuario'])) {
                $uid = (int)$pending['id_usuario'];
                $this->model->recordAuditEvent($uid, 'Inicio de Sesion desde Terminal', 'usuario', $uid, ['origen' => '/fichaje']);
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }
                $_SESSION = [
                    'user_id' => $uid,
                    'csrf' => bin2hex(random_bytes(32)),
                    'password_binding' => hash('sha256', (string)($pending['password_hash'] ?? '')),
                    'kiosk_verified_at' => $now,
                ];
                redirectTo(((int)($pending['debe_cambiar_password'] ?? 0) === 1) ? '/cambiar-contrasena' : '/');
            }

            $_SESSION['kiosk_message'] = $res;
            redirectTo('/fichaje');
        } catch (DomainException $e) {
            $this->punchError(409, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            $this->punchError(422, $e->getMessage());
        }
    }

    public function cancelVerification(): void
    {
        if (!$this->authorized()) return;
        unset($_SESSION['kiosk_pending_verification']);
        $_SESSION['kiosk_error'] = 'Verificación cancelada.';
        redirectTo('/fichaje');
    }

    private static function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2);
        $prefix = substr($local, 0, min(2, strlen($local)));
        return $prefix . '***@' . $domain;
    }

    private function punchError(int $code, string $message): void
    {
        http_response_code($code);
        if ($this->wantsHtml()) {
            renderView('kiosk/status', [
                'statusHeading' => 'Estado del fichaje',
                'statusMessage' => $message,
                'statusDetail' => $message === 'Su jornada ya está cerrada.'
                    ? 'Ya existe una jornada finalizada para hoy. No se permite una segunda entrada el mismo día. Si necesitás ayuda, consultá a Dirección.'
                    : 'No se pudo registrar el fichaje. Revisá los datos o consultá a Dirección si necesitás ayuda.',
                'statusPunchReturn' => true,
            ]);
            return;
        }
        echo escape($message);
    }
}
