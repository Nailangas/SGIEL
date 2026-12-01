<?php
declare(strict_types=1);

/** Isolated SMTP adapter. Does not load configuration, autoloaders or bootstrap. */
final class MailTransport
{
    /** @param null|Closure(array): object $factory Fresh PHPMailer-compatible adapter per send (offline tests). */
    public function __construct(#[SensitiveParameter] private array $config = [], #[SensitiveParameter] private ?Closure $factory = null, private ?string $outbox = null)
    {
    }

    public function fromAddress(): string
    {
        $addr = $this->config['from_address'] ?? ($this->config['from_email'] ?? '');
        return is_string($addr) && self::email($addr) ? $addr : '';
    }

    /** Fixed, selectable OTP template. No account information, links or client-side scripts. */
    public function sendRecoveryCode(#[SensitiveParameter] string $recipient, #[SensitiveParameter] string $code): void
    {
        if (preg_match('/\A[0-9]{6}\z/', $code) !== 1) {
            throw new InvalidArgumentException('Invalid recovery code.');
        }
        $html = '<!DOCTYPE html>'
            . '<html lang="es">'
            . '<head>'
            . '<meta charset="UTF-8">'
            . '<title>Recuperar contraseña — SGIEL</title>'
            . '</head>'
            . '<body style="margin:0;padding:24px;background-color:#F6F4F9;font-family:Arial,Helvetica,sans-serif;color:#1E293B;">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;margin:0 auto;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;">'
            . '<tr>'
            . '<td style="background-color:#1E4D2B;padding:18px 24px;color:#FFFFFF;">'
            . '<div style="font-size:12px;letter-spacing:0.06em;text-transform:uppercase;color:#FDE047;font-weight:bold;">'
            . 'S.G.I.E.L. · Fundación Esperanza de Luz'
            . '</div>'
            . '<div style="font-size:18px;font-weight:bold;margin-top:4px;">'
            . 'Recuperar contraseña'
            . '</div>'
            . '</td>'
            . '</tr>'
            . '<tr>'
            . '<td style="padding:24px;">'
            . '<p style="margin:0 0 14px 0;font-size:14px;line-height:1.5;color:#334155;">'
            . 'Código de verificación:'
            . '</p>'
            . '<div style="margin:16px 0;padding:16px 20px;background-color:#F5EEF8;border:1px solid #D8B4FE;border-radius:10px;text-align:center;">'
            . '<span style="font-family:\'Courier New\',Courier,monospace;font-size: 36px;font-weight:bold;letter-spacing:8px;color:#4A235A;user-select:all;">'
            . $code
            . '</span>'
            . '</div>'
            . '<p style="margin:14px 0 6px 0;font-size:13px;line-height:1.5;color:#334155;">'
            . 'Seleccione y copie los seis dígitos en la pantalla de restablecimiento. Válido por 15 minutos.'
            . '</p>'
            . '<p style="margin:0;font-size:13px;line-height:1.5;color:#64748B;">'
            . 'Si no lo solicitó, ignore este mensaje.'
            . '</p>'
            . '</td>'
            . '</tr>'
            . '<tr>'
            . '<td style="background-color:#F8FAFC;padding:14px 24px;border-top:1px solid #E2E8F0;font-size:11px;color:#64748B;">'
            . 'Jardín Maternal "Rayito de Luz" y Huerta Educativa · Posadas, Misiones'
            . '</td>'
            . '</tr>'
            . '</table>'
            . '</body>'
            . '</html>';

        $plain = "Código de verificación:\n"
            . $code . "\n"
            . "Seleccione y copie los seis dígitos en la pantalla de restablecimiento. Válido por 15 minutos.\n"
            . "Si no lo solicitó, ignore este mensaje.";

        $this->send($recipient, 'Recuperar contraseña — SGIEL', $plain, $html);
    }

    /** Código temporal (PIN), QR temporal y enlace opcional "Sí, soy yo" para terminal de fichaje. */
    public function sendKioskVerificationCode(#[SensitiveParameter] string $recipient, #[SensitiveParameter] string $code, int $windowMinutes = 10, string $confirmUrl = '', string $qrPayload = ''): void
    {
        if (preg_match('/\A[0-9]{6}\z/', $code) !== 1) {
            throw new InvalidArgumentException('Invalid verification code.');
        }
        $mins = max(1, min(60, $windowMinutes));
        $safeUrl = $confirmUrl !== '' ? htmlspecialchars($confirmUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
        $qrBlockHtml = '';
        if ($qrPayload !== '') {
            if (!class_exists('QrCode') && is_file(__DIR__ . '/QrCode.php')) {
                require_once __DIR__ . '/QrCode.php';
            }
            if (class_exists('QrCode')) {
                $qrTable = QrCode::toEmailTableHtml($qrPayload, 5);
                $qrBlockHtml = '<div style="margin:14px 0;padding:14px;background-color:#F8FAFC;border:1px solid #CBD5E1;border-radius:10px;text-align:center;">'
                    . '<div style="font-size:12px;font-weight:bold;color:#1E4D2B;margin-bottom:10px;">OPCIÓN 1 · ESCANEAR QR TEMPORAL EN LA TERMINAL</div>'
                    . $qrTable
                    . '<div style="font-size:11px;color:#64748B;margin-top:8px;">Acercá este QR al lector o cámara de la terminal de fichaje.</div>'
                    . '</div>';
            }
        }
        $confirmBlockHtml = $safeUrl !== ''
            ? '<div style="margin:14px 0 12px;text-align:center;">'
                . '<a href="' . $safeUrl . '" style="display:inline-block;background-color:#1E4D2B;color:#FFFFFF;text-decoration:none;font-weight:bold;font-size:15px;padding:12px 24px;border-radius:10px;">Sí, soy yo — Confirmar fichaje</a>'
                . '</div>'
                . '<p style="margin:0 0 12px 0;font-size:12px;line-height:1.45;color:#475569;text-align:center;">También podés confirmar desde tu celular tocando el botón de arriba.</p>'
            : '';
        $html = '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Acceso temporal de fichaje — SGIEL</title></head>'
            . '<body style="margin:0;padding:24px;background-color:#F6F4F9;font-family:Arial,Helvetica,sans-serif;color:#1E293B;">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;margin:0 auto;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;">'
            . '<tr><td style="background-color:#1E4D2B;padding:18px 24px;color:#FFFFFF;">'
            . '<div style="font-size:12px;letter-spacing:0.06em;text-transform:uppercase;color:#FDE047;font-weight:bold;">S.G.I.E.L. · Terminal de Fichaje</div>'
            . '<div style="font-size:18px;font-weight:bold;margin-top:4px;">QR y PIN temporal para fichar</div>'
            . '</td></tr>'
            . '<tr><td style="padding:24px;">'
            . $qrBlockHtml
            . '<p style="margin:0 0 10px 0;font-size:13px;font-weight:bold;color:#4A235A;text-align:center;">OPCIÓN 2 · INGRESAR PIN TEMPORAL DE UN SOLO USO</p>'
            . '<div style="margin:8px 0 16px;padding:16px 20px;background-color:#F5EEF8;border:1px solid #D8B4FE;border-radius:10px;text-align:center;">'
            . '<span style="font-family:\'Courier New\',Courier,monospace;font-size:36px;font-weight:bold;letter-spacing:8px;color:#4A235A;user-select:all;">' . $code . '</span>'
            . '</div>'
            . $confirmBlockHtml
            . '<p style="margin:14px 0 6px 0;font-size:13px;line-height:1.5;color:#334155;">Vigencia: <strong>' . $mins . ' minutos</strong> (un solo uso).</p>'
            . '<p style="margin:0;font-size:13px;line-height:1.5;color:#64748B;">Si no solicitaste este fichaje, ignorá este correo e informá a Dirección.</p>'
            . '</td></tr></table></body></html>';
        $plain = "QR y PIN temporal de fichaje SGIEL:\nPIN temporal: " . $code . "\nVigencia: " . $mins . " minutos (un solo uso)."
            . ($qrPayload !== '' ? "\nCódigo QR: " . $qrPayload : '')
            . ($confirmUrl !== '' ? "\nConfirmar desde tu celular (Sí, soy yo): " . $confirmUrl : '')
            . "\nNo lo compartas con terceros.";
        $this->send($recipient, 'QR y PIN temporal de fichaje — SGIEL', $plain, $html);
    }

    /** Plain-text callers are unchanged; optional trusted HTML adds a plain-text alternative. */
    public function send(#[SensitiveParameter] string $recipient, #[SensitiveParameter] string $subject, #[SensitiveParameter] string $body, #[SensitiveParameter] ?string $html = null): void
    {
        if (($this->config['enabled'] ?? false) !== true) {
            throw new RuntimeException('Mail transport is disabled.');
        }
        $this->validateConfig();
        if (!self::email($recipient) || self::hasNewline($subject)) {
            throw new InvalidArgumentException('Invalid mail message.');
        }
        $local = $this->localEnabled();
        if (!$local && $this->factory === null && !class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            throw new RuntimeException('Mail transport is unavailable.');
        }

        try {
            $mail = $this->factory !== null
                ? ($this->factory)($this->config)
                : new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $enc = strtolower((string)($this->config['encryption'] ?? 'starttls'));
            $isSmtps = !$local && in_array($enc, ['smtps', 'tls'], true) && ($this->config['port'] ?? 587) === 465;
            $mail->Port = $local ? 1025 : ($isSmtps ? 465 : 587);
            $mail->SMTPAuth = !$local;
            if ($local) $mail->SMTPAutoTLS = false;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->SMTPSecure = $local ? '' : ($isSmtps ? $mail::ENCRYPTION_SMTPS : $mail::ENCRYPTION_STARTTLS);
            $mail->Timeout = $local ? 2 : 15;
            $mail->getSMTPInstance()->Timelimit = 30;
            $mail->SMTPDebug = 0;
            $mail->CharSet = 'UTF-8';
            // Leave PHPMailer/PHP certificate verification defaults intact.
            if (!$mail->setFrom($this->config['from_address'], $this->config['from_name'])
                || !$mail->addAddress($recipient)) {
                throw new RuntimeException();
            }
            $mail->isHTML($html !== null);
            $mail->Subject = $subject;
            $mail->Body = $html ?? $body;
            if ($html !== null) $mail->AltBody = $body;
            if (!$mail->send()) {
                throw new RuntimeException();
            }
        } catch (Throwable) {
            // Never retain upstream messages, ErrorInfo or an exception chain containing secrets.
            if ($local) {
                try { $this->writeOutbox($recipient, $subject, $body, $html); return; } catch (Throwable) {}
            }
            throw new RuntimeException('Mail delivery failed.');
        }
    }

    private function validateConfig(): void
    {
        foreach (['host', 'encryption', 'username', 'password', 'from_address', 'from_name'] as $key) {
            if (!isset($this->config[$key]) || !is_string($this->config[$key])) {
                throw new InvalidArgumentException('Invalid mail configuration.');
            }
        }
        if (($this->config['local'] ?? false) === true) {
            if (!$this->localEnabled() || $this->config['host'] !== '127.0.0.1'
                || ($this->config['port'] ?? null) !== 1025 || $this->config['encryption'] !== 'none'
                || $this->config['username'] !== '' || $this->config['password'] !== ''
                || !self::email($this->config['from_address']) || self::hasNewline($this->config['from_name'])) {
                throw new InvalidArgumentException('Invalid mail configuration.');
            }
            return;
        }
        $enc = strtolower($this->config['encryption']);
        $port = $this->config['port'] ?? null;
        $validTls = ($port === 587 && $enc === 'starttls') || ($port === 465 && in_array($enc, ['smtps', 'tls'], true));
        if ($this->config['host'] === '' || self::hasNewline($this->config['host'])
            || filter_var($this->config['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || !$validTls
            || !self::email($this->config['username']) || $this->config['password'] === ''
            || !self::email($this->config['from_address']) || self::hasNewline($this->config['from_name'])) {
            throw new InvalidArgumentException('Invalid mail configuration.');
        }
    }

    /** Direct peer and host only: forwarded headers never enable local delivery. */
    public function localEnabled(): bool
    {
        if (($this->config['enabled'] ?? false) !== true || ($this->config['local'] ?? false) !== true) return false;
        if (PHP_SAPI === 'cli' && !isset($_SERVER['REMOTE_ADDR'])) return true;
        return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
            && (!isset($_SERVER['SERVER_ADDR']) || in_array($_SERVER['SERVER_ADDR'], ['127.0.0.1','::1'], true))
            && preg_match('/^(?:localhost|127\\.0\\.0\\.1|\\[::1\\])(?::[0-9]{1,5})?$/Di', $_SERVER['HTTP_HOST'] ?? '') === 1;
    }

    private function writeOutbox(#[SensitiveParameter] string $recipient, #[SensitiveParameter] string $subject, #[SensitiveParameter] string $body, #[SensitiveParameter] ?string $html): void
    {
        $dir = $this->outbox ?? dirname(__DIR__).'/storage/mail_outbox';
        // Overrides are only for isolated tests; never route messages into another project store.
        if ($this->outbox !== null && (!str_starts_with(str_replace('\\', '/', $dir), rtrim(str_replace('\\', '/', sys_get_temp_dir()), '/').'/')
            || basename($dir) !== 'mail_outbox' || str_contains($dir, '..'))) throw new RuntimeException();
        if (is_link($dir) || (!is_dir($dir) && !@mkdir($dir, 0700, true))) throw new RuntimeException();
        if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($dir,0700)) throw new RuntimeException();
        $name = $dir.'/'.bin2hex(random_bytes(32));
        $file = @fopen($name.'.tmp', 'x+b');
        if ($file === false) throw new RuntimeException();
        $content = "To: $recipient\nSubject: $subject\n\n$body";
        if ($html !== null) {
            $boundary = 'sgiel_'.bin2hex(random_bytes(24));
            $content = "To: $recipient\r\nSubject: =?UTF-8?B?".base64_encode($subject)."?=\r\n"
                ."MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$boundary\"\r\n\r\n";
            foreach (['text/plain'=>$body, 'text/html'=>$html] as $type=>$part) {
                $content .= "--$boundary\r\nContent-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
                    .quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $part))."\r\n";
            }
            $content .= "--$boundary--\r\n";
        }
        try {
            if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($name.'.tmp',0600)) throw new RuntimeException();
            if (@fwrite($file,$content) !== strlen($content) || !@fflush($file)) throw new RuntimeException();
            fclose($file); $file = null;
            if (!@rename($name.'.tmp',$name.'.eml')) throw new RuntimeException();
        } finally {
            if (is_resource($file)) fclose($file);
            if (is_file($name.'.tmp')) @unlink($name.'.tmp');
        }
    }

    private static function email(string $value): bool
    {
        return !self::hasNewline($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    private static function hasNewline(string $value): bool
    {
        return str_contains($value, "\r") || str_contains($value, "\n");
    }
}
