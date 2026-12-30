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
        /** @phpstan-ignore property.onlyWritten */
        private DirectorPolicy $directors,
        private ?Closure $mailFactory = null,
        private ?Closure $clock = null,
        private ?AdminAccessPolicy $admins = null
    ) {}

    private function nowTs(): int
    {
        return $this->clock !== null ? (int)($this->clock)() : time();
    }

    public function manage(array $user, bool $post = false): void
    {
        if (!$this->admins?->actorCanAdmin((int) $user['id_usuario'])) {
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
                    'statusHeading' => 'Conexión Segura Requerida',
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
        $notice = $_SESSION['kiosk_notice'] ?? null;
        $codeDni = (string)($_SESSION['kiosk_code_dni'] ?? '');
        unset($_SESSION['kiosk_message'], $_SESSION['kiosk_error'], $_SESSION['kiosk_notice'], $_SESSION['kiosk_code_dni']);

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

        $activeTab = ($_GET['modo'] ?? '') === 'codigo' ? 'codigo' : 'pin';
        renderView('kiosk/index', [
            'message' => $message,
            'error' => $error,
            'notice' => $notice,
            'activeTab' => $activeTab,
            'codeDni' => $codeDni,
            'temporalMinutes' => $this->model->temporalCodeMinutes(),
            'terminalEnabled' => ($_GET['terminal_habilitada'] ?? '') === '1',
            'pendingVerification' => is_array($pending) ? [
                'masked_email' => (string)($pending['masked_email'] ?? ''),
                'nombre' => (string)($pending['nombre'] ?? ''),
                'remaining_seconds' => $remainingSeconds,
                'expires_time' => date('H:i:s', (int)$pending['expires_at']),
                'attempts_left' => max(0, self::MAX_VERIFICATION_ATTEMPTS - (int)($pending['attempts'] ?? 0)),
                'resend_cooldown' => max(0, 30 - ($this->nowTs() - (int)($pending['last_sent_at'] ?? 0))),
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

            $now = $this->nowTs();
            $expiresAt = $now + self::VERIFICATION_WINDOW_SECONDS;
            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $magicToken = bin2hex(random_bytes(24));
            $this->model->createVerificationToken((int)$vol['id_voluntario'], $code, $magicToken, $expiresAt, 'kiosk_otp');
            $confirmUrl = self::buildMobileConfirmUrl($magicToken);
            $transport = $this->mailFactory !== null ? ($this->mailFactory)() : mailTransport();
            $transport->sendKioskVerificationCode($email, $code, (int)(self::VERIFICATION_WINDOW_SECONDS / 60), $confirmUrl);

            $roleName = (string)($vol['nombre_rol'] ?? '');
            $canOpenAux = (int)($vol['usuario_activo'] ?? 0) === 1
                && $vol['id_usuario'] !== null
                && in_array($roleName, ['Auxiliar de Sala', 'Personal Pedagogico'], true);

            $_SESSION['kiosk_pending_verification'] = [
                'id_voluntario' => (int)$vol['id_voluntario'],
                'id_usuario' => $vol['id_usuario'] !== null ? (int)$vol['id_usuario'] : null,
                'nombre' => "{$vol['apellido']}, {$vol['nombre']}",
                'email' => $email,
                'masked_email' => self::maskEmail($email),
                'otp_hash' => hash('sha256', $code),
                'expires_at' => $expiresAt,
                'last_sent_at' => $now,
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
            $this->punchError(503, 'No se pudo confirmar el fichaje. Consultá al responsable antes de volver a intentar.');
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
            $this->model->markLatestTokenUsed((int)$pending['id_voluntario'], $now);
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

    public function resendEmailChallenge(): void
    {
        if (!$this->authorized()) return;
        $pending = $_SESSION['kiosk_pending_verification'] ?? null;
        if (!is_array($pending)) {
            $_SESSION['kiosk_error'] = 'No hay una verificación de fichaje pendiente.';
            redirectTo('/fichaje');
        }

        $csrf = (string)($_POST['kiosk_csrf'] ?? '');
        if ($csrf === '' || !hash_equals((string)($pending['csrf'] ?? ''), $csrf)) {
            $this->punchError(403, 'Solicitud de reenvío inválida.');
            return;
        }

        $now = $this->nowTs();
        $elapsed = $now - (int)($pending['last_sent_at'] ?? 0);
        if ($elapsed < 30) {
            $wait = 30 - $elapsed;
            $_SESSION['kiosk_error'] = "Esperá {$wait} segundos antes de volver a enviar el código.";
            redirectTo('/fichaje');
        }

        $email = trim((string)($pending['email'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            unset($_SESSION['kiosk_pending_verification']);
            $_SESSION['kiosk_error'] = 'No hay un correo electrónico válido asociado a esta verificación.';
            redirectTo('/fichaje');
        }

        try {
            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $magicToken = bin2hex(random_bytes(24));
            $expiresAt = $now + self::VERIFICATION_WINDOW_SECONDS;
            $this->model->createVerificationToken((int)$pending['id_voluntario'], $code, $magicToken, $expiresAt, 'kiosk_otp');
            $confirmUrl = self::buildMobileConfirmUrl($magicToken);

            $transport = $this->mailFactory !== null ? ($this->mailFactory)() : mailTransport();
            $transport->sendKioskVerificationCode($email, $code, (int)(self::VERIFICATION_WINDOW_SECONDS / 60), $confirmUrl);

            $_SESSION['kiosk_pending_verification']['otp_hash'] = hash('sha256', $code);
            $_SESSION['kiosk_pending_verification']['expires_at'] = $expiresAt;
            $_SESSION['kiosk_pending_verification']['last_sent_at'] = $now;
            $_SESSION['kiosk_pending_verification']['attempts'] = 0;

            $this->model->recordAuditEvent(
                $pending['id_usuario'] ?? null,
                'Fichaje Verificacion Reenviada',
                'personal_voluntario',
                (int)$pending['id_voluntario'],
                ['ventana_segundos' => self::VERIFICATION_WINDOW_SECONDS]
            );
            $_SESSION['kiosk_notice'] = 'Enviamos un nuevo código y enlace "Sí, soy yo" a ' . (string)($pending['masked_email'] ?? 'tu correo') . '.';
        } catch (Throwable) {
            $_SESSION['kiosk_error'] = 'No se pudo reenviar el código en este momento.';
        }
        redirectTo('/fichaje');
    }

    public function cancelVerification(): void
    {
        if (!$this->authorized()) return;
        $pending = $_SESSION['kiosk_pending_verification'] ?? null;
        if (is_array($pending)) {
            $csrf = (string)($_POST['kiosk_csrf'] ?? '');
            if ($csrf === '' || !hash_equals((string)($pending['csrf'] ?? ''), $csrf)) {
                $this->punchError(403, 'Solicitud inválida.');
                return;
            }
        }
        unset($_SESSION['kiosk_pending_verification']);
        $_SESSION['kiosk_notice'] = 'Terminal liberada para el próximo fichaje. Si ya pediste el correo, ingresá tu PIN en la terminal.';
        redirectTo('/fichaje');
    }

    /** Flujo B - Paso 1: Ingresar DNI y enviar código aleatorio + botón "Sí, soy yo" al correo sin trabar la terminal. */
    public function requestEmailCode(): void
    {
        if (!$this->authorized()) return;
        if (function_exists('validCsrf') && !validCsrf()) {
            $this->punchError(403, 'Solicitud inválida.');
            return;
        }
        $dni = trim((string)($_POST['dni'] ?? ''));
        try {
            $vol = $this->model->findActiveVolunteerByDni($dni);
            $email = trim((string)($vol['email'] ?? ''));
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new DomainException('Tu legajo no tiene un correo electrónico válido registrado. Consultá con Dirección.');
            }
            $transport = $this->mailFactory !== null ? ($this->mailFactory)() : KioskMailTransportFactory::fromRuntime()->forRecipient($email);
            $now = $this->nowTs();
            $minutes = $this->model->temporalCodeMinutes();
            $windowSeconds = $minutes * 60;
            $expiresAt = $now + $windowSeconds;
            $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $magicToken = bin2hex(random_bytes(24));

            $tokenId = $this->model->createVerificationToken((int)$vol['id_voluntario'], $code, $magicToken, $expiresAt, 'email_code');
            try {
                $transport->sendKioskVerificationCode($email, $code, $minutes);
            } catch (Throwable $e) {
                $this->model->revokeVerificationToken($tokenId, $now);
                throw $e;
            }

            $this->model->recordAuditEvent(
                $vol['id_usuario'] !== null ? (int)$vol['id_usuario'] : null,
                'Fichaje Codigo Solicitado',
                'personal_voluntario',
                (int)$vol['id_voluntario'],
                ['ventana_segundos' => $windowSeconds]
            );
            $_SESSION['kiosk_code_dni'] = $dni;
            $_SESSION['kiosk_notice'] = 'Enviamos tu PIN temporal (válido por ' . $minutes . ' min) a ' . self::maskEmail($email) . '. Ingresá el PIN abajo.';
        } catch (InvalidArgumentException|DomainException $e) {
            $_SESSION['kiosk_error'] = $e->getMessage();
            $_SESSION['kiosk_code_dni'] = $dni;
        } catch (Throwable) {
            $_SESSION['kiosk_error'] = 'No se pudo enviar el correo en este momento. Podés pedir un respaldo temporal a Dirección.';
            $_SESSION['kiosk_code_dni'] = $dni;
        }
        redirectTo('/fichaje?modo=codigo');
    }

    /** Flujo B - Paso 2 (Opción A): Escanear QR temporal en la terminal (cámara o lector USB). */
    public function punchWithQr(): void
    {
        if (!$this->authorized()) return;
        $qrPayload = (string)($_POST['qr_payload'] ?? '');
        try {
            $res = $this->model->verifyAndConsumeQrToken($qrPayload, $this->nowTs());
            $_SESSION['kiosk_message'] = $res;
            redirectTo('/fichaje');
        } catch (InvalidArgumentException|DomainException $e) {
            $_SESSION['kiosk_error'] = $e->getMessage();
            redirectTo('/fichaje?modo=codigo');
        }
    }

    /** Flujo B - Paso 2: Validar DNI + código temporal (recibido por correo o generado por Dirección) y fichar. */
    public function punchWithCode(): void
    {
        if (!$this->authorized()) return;
        if (function_exists('validCsrf') && !validCsrf()) {
            $this->punchError(403, 'Solicitud inválida.');
            return;
        }
        $dni = trim((string)($_POST['dni'] ?? ''));
        $code = trim((string)($_POST['otp_code'] ?? ''));
        try {
            $res = $this->model->verifyAndConsumeCodeByDni($dni, $code, $this->nowTs(), self::MAX_VERIFICATION_ATTEMPTS);
            $_SESSION['kiosk_message'] = $res;
            redirectTo('/fichaje');
        } catch (InvalidArgumentException|DomainException $e) {
            $_SESSION['kiosk_error'] = $e->getMessage();
            $_SESSION['kiosk_code_dni'] = $dni;
            redirectTo('/fichaje?modo=codigo');
        }
    }

    /** Confirmación "Sí, soy yo" desde el celular del colaborador (no requiere cookie de terminal). */
    public function mobileConfirmShow(): void
    {
        $token = trim((string)($_GET['token'] ?? ''));
        $info = $this->model->inspectMagicToken($token, $this->nowTs());
        renderView('kiosk/confirm_mobile', [
            'token' => $token,
            'info' => $info,
            'result' => null,
            'error' => $info === null ? 'El enlace de confirmación expiró, ya fue utilizado o es inválido.' : null,
        ]);
    }

    public function mobileConfirmPost(): void
    {
        if (function_exists('validCsrf') && !validCsrf()) {
            http_response_code(403);
            renderView('kiosk/confirm_mobile', [
                'token' => '',
                'info' => null,
                'result' => null,
                'error' => 'Solicitud inválida. Recargá el enlace desde tu correo e intentá nuevamente.',
            ]);
            return;
        }
        $token = trim((string)($_POST['token'] ?? ''));
        try {
            $confirmed = $this->model->confirmMobilePunch($token, $this->nowTs());
            renderView('kiosk/confirm_mobile', [
                'token' => '',
                'info' => null,
                'result' => $confirmed,
                'error' => null,
            ]);
        } catch (DomainException $e) {
            renderView('kiosk/confirm_mobile', [
                'token' => '',
                'info' => null,
                'result' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public static function buildMobileConfirmUrl(string $rawMagicToken): string
    {
        $https = function_exists('isHttpsRequest')
            ? isHttpsRequest()
            : (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
        $scheme = $https ? 'https' : 'http';
        $rawHost = trim((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $host = preg_match('/\A[a-z0-9.\-\[\]:]+(?::[0-9]{1,5})?\z/i', $rawHost) === 1 ? $rawHost : 'localhost';
        // Si se accede vía localhost/127.0.0.1, intentar resolver la IP LAN para que funcione en la misma red Wi-Fi.
        if (preg_match('/\A(?:localhost|127\.0\.0\.1)(:[0-9]+)?\z/i', $host, $m)) {
            $port = $m[1] ?? '';
            $lanIp = @gethostbyname((string)gethostname());
            if (filter_var($lanIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && !str_starts_with($lanIp, '127.')) {
                $host = $lanIp . $port;
            }
        }
        $base = defined('BASE_PATH') ? BASE_PATH : '';
        return "{$scheme}://{$host}{$base}/fichaje/confirmar-celular?token=" . rawurlencode($rawMagicToken);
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
                'statusDetail' => $code === 503
                    ? 'El resultado del fichaje es incierto. Consultá al responsable antes de volver a intentar.'
                    : ($message === 'Su jornada ya está cerrada.'
                        ? 'Ya existe una jornada finalizada para hoy. No se permite una segunda entrada el mismo día. Si necesitás ayuda, consultá a Dirección.'
                        : 'No se pudo registrar el fichaje. Revisá los datos o consultá a Dirección si necesitás ayuda.'),
                'statusPunchReturn' => true,
            ]);
            return;
        }
        echo escape($message);
    }
}
