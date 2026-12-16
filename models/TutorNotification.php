<?php
declare(strict_types=1);

require_once __DIR__ . '/DirectorPolicy.php';

final class TutorNotification
{
    public function __construct(
        private PDO $db,
        private ?Closure $sender = null,
        private ?string $foundationEmail = null,
        private ?string $baseUrl = null
    ) {}

    public static function hasEmailColumn(PDO $db): bool
    {
        static $cache = [];
        $key = spl_object_id($db);
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        try {
            $db->query('SELECT email FROM tutor_responsable WHERE 1 = 0');
            return $cache[$key] = true;
        } catch (Throwable) {
            return $cache[$key] = false;
        }
    }

    public function sendEmail(array $input, int $actor): array
    {
        if ($actor <= 0 || !(new DirectorPolicy($this->db))->isDirector($actor)) {
            throw new UnexpectedValueException('Solo la Directora activa puede enviar correos a tutores.');
        }

        $tutorId = filter_var($input['id_tutor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $infantId = filter_var($input['id_infante'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $waitlistId = filter_var($input['id_espera'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        if ($tutorId === false) {
            throw new InvalidArgumentException('Tutor inválido.');
        }

        $hasEmailCol = self::hasEmailColumn($this->db);
        $cols = 'id_tutor, nombre, apellido, telefono_whatsapp' . ($hasEmailCol ? ', email' : '');
        $qTutor = $this->db->prepare("SELECT $cols FROM tutor_responsable WHERE id_tutor = ?");
        $qTutor->execute([$tutorId]);
        $tutor = $qTutor->fetch(PDO::FETCH_ASSOC);
        if (!$tutor) {
            throw new OutOfBoundsException('Tutor no encontrado.');
        }

        $recipientRaw = $input['destinatario'] ?? ($tutor['email'] ?? '');
        if (!is_string($recipientRaw)) {
            throw new InvalidArgumentException('Correo electrónico inválido.');
        }
        $recipient = trim($recipientRaw);
        if (
            $recipient === ''
            || strlen($recipient) > 120
            || preg_match('/[\r\n\x00-\x1F\x7F]/', $recipient) === 1
            || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new InvalidArgumentException('Ingresá una dirección de correo electrónico válida para el tutor.');
        }

        $subjectRaw = $input['asunto'] ?? '';
        $messageRaw = $input['mensaje'] ?? '';
        if (!is_string($subjectRaw) || !is_string($messageRaw)) {
            throw new InvalidArgumentException('Asunto o mensaje inválido.');
        }
        $subject = trim($subjectRaw);
        $message = trim(str_replace(["\r\n", "\r"], "\n", $messageRaw));
        if (
            $subject === ''
            || mb_strlen($subject) > 150
            || preg_match('/[\r\n\x00-\x1F\x7F]/', $subject) === 1
        ) {
            throw new InvalidArgumentException('El asunto es obligatorio y no puede superar 150 caracteres.');
        }
        if (
            $message === ''
            || mb_strlen($message) > 2000
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $message) === 1
        ) {
            throw new InvalidArgumentException('El mensaje es obligatorio y no puede superar 2000 caracteres.');
        }

        $tutorFullName = trim((string)$tutor['nombre'] . ' ' . (string)$tutor['apellido']);
        $vacancyActions = $waitlistId !== null ? $this->buildVacancyEmailActions($waitlistId, $tutorFullName) : null;

        $plainExtra = '';
        if ($vacancyActions !== null) {
            $plainExtra = "\n\n---\nRESPUESTA SOBRE LA VACANTE:\n";
            if ($vacancyActions['system_url'] !== '') {
                $plainExtra .= "Confirmar o rechazar en el sistema: " . $vacancyActions['system_url'] . "\n";
            }
            if ($vacancyActions['accept_mailto'] !== '' && $vacancyActions['reject_mailto'] !== '') {
                $plainExtra .= "O respondé directamente a este correo (" . $vacancyActions['reply_email'] . ") indicando si ACEPTÁS o RECHAZÁS la vacante.\n";
            }
        }

        $plainBody = "Estimado/a {$tutorFullName}:\n\n"
            . $message
            . $plainExtra
            . "\n\n--\n"
            . "Fundación \"Esperanza de Luz\" — Jardín Maternal \"Rayito de Luz\"\n"
            . "Posadas, Misiones";
        $htmlBody = self::buildHtmlTemplate($tutorFullName, $subject, $message, $vacancyActions);

        if ($this->sender !== null) {
            ($this->sender)($recipient, $subject, $plainBody, $htmlBody);
        } else {
            mailTransport()->send($recipient, $subject, $plainBody, $htmlBody);
        }

        $saveEmail = ($input['guardar_email'] ?? '') === '1' || empty($tutor['email']);
        if ($hasEmailCol && $saveEmail && ($tutor['email'] ?? '') !== $recipient) {
            $upd = $this->db->prepare('UPDATE tutor_responsable SET email = ? WHERE id_tutor = ?');
            $upd->execute([$recipient, $tutorId]);
        }

        $detail = [
            'destinatario' => $recipient,
            'asunto' => $subject,
            'id_infante' => $infantId,
            'id_espera' => $waitlistId,
        ];
        $audit = $this->db->prepare(
            'INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $audit->execute([
            $actor,
            'Notificar Tutor por Correo',
            'tutor_responsable',
            $tutorId,
            json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);

        return [
            'id_tutor' => $tutorId,
            'destinatario' => $recipient,
            'tutor' => $tutorFullName,
        ];
    }

    /**
     * @return null|array{infant: string, space: string, reply_email: string, accept_mailto: string, reject_mailto: string, system_url: string}
     */
    private function buildVacancyEmailActions(int $waitlistId, string $tutorName): ?array
    {
        try {
            $q = $this->db->prepare(
                'SELECT le.id_espera, le.estado_espera, le.token_confirmacion_tutor,
                        i.nombre AS infante_nombre, i.apellido AS infante_apellido,
                        e.nombre_espacio
                 FROM lista_espera le
                 JOIN infante i ON i.id_infante = le.id_infante
                 JOIN espacio_formativo e ON e.id_espacio = le.id_espacio_solicitado
                 WHERE le.id_espera = ?'
            );
            $q->execute([$waitlistId]);
            $row = $q->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            return null;
        }
        if (!$row || $row['estado_espera'] !== 'Vacante Notificada') {
            return null;
        }

        $token = is_string($row['token_confirmacion_tutor'] ?? null) ? trim($row['token_confirmacion_tutor']) : '';
        if (preg_match('/^[a-f0-9]{32}$/D', $token) !== 1) {
            $token = bin2hex(random_bytes(16));
            try {
                $upd = $this->db->prepare("UPDATE lista_espera SET token_confirmacion_tutor = ? WHERE id_espera = ? AND estado_espera = 'Vacante Notificada'");
                $upd->execute([$token, $waitlistId]);
            } catch (Throwable) {
                $token = '';
            }
        }

        $replyEmail = $this->resolveFoundationEmail();
        $infant = trim((string)$row['infante_nombre'] . ' ' . (string)$row['infante_apellido']);
        $space = (string)$row['nombre_espacio'];

        $acceptMailto = '';
        $rejectMailto = '';
        if ($replyEmail !== '') {
            $acceptSubject = "ACEPTO Vacante: {$infant} — {$space}";
            $acceptBody = "Estimada Dirección de Fundación Esperanza de Luz:\n\nConfirmo que ACEPTO la vacante asignada para {$infant} en {$space}.\n\nTutor responsable: {$tutorName}";
            $rejectSubject = "RECHAZO Vacante: {$infant} — {$space}";
            $rejectBody = "Estimada Dirección de Fundación Esperanza de Luz:\n\nInformo que RECHAZO la vacante asignada para {$infant} en {$space}, liberando el cupo para el siguiente postulante.\n\nTutor responsable: {$tutorName}";
            $acceptMailto = 'mailto:' . rawurlencode($replyEmail) . '?subject=' . rawurlencode($acceptSubject) . '&body=' . rawurlencode($acceptBody);
            $rejectMailto = 'mailto:' . rawurlencode($replyEmail) . '?subject=' . rawurlencode($rejectSubject) . '&body=' . rawurlencode($rejectBody);
        }

        $origin = $this->resolveBaseUrl();
        $systemUrl = ($origin !== '' && $token !== '') ? ($origin . '/vacante/responder?token=' . $token) : '';

        if ($acceptMailto === '' && $systemUrl === '') {
            return null;
        }

        return [
            'infant' => $infant,
            'space' => $space,
            'reply_email' => $replyEmail,
            'accept_mailto' => $acceptMailto,
            'reject_mailto' => $rejectMailto,
            'system_url' => $systemUrl,
        ];
    }

    private function resolveFoundationEmail(): string
    {
        if (is_string($this->foundationEmail) && filter_var($this->foundationEmail, FILTER_VALIDATE_EMAIL) !== false) {
            return $this->foundationEmail;
        }
        if (function_exists('mailTransport')) {
            try {
                return mailTransport()->fromAddress();
            } catch (Throwable $e) {
                error_log('SGIEL TutorNotification resolveFoundationEmail: ' . $e->getMessage());
            }
        }
        return '';
    }

    private function resolveBaseUrl(): string
    {
        if (is_string($this->baseUrl) && $this->baseUrl !== '') {
            return rtrim($this->baseUrl, '/');
        }
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if (!is_string($host) || $host === '' || preg_match('/[\r\n\x00-\x1F\x7F\/\\\\]/', $host) === 1) {
            return '';
        }
        $https = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
        $scheme = $https ? 'https' : 'http';
        $bp = defined('BASE_PATH') ? (string)BASE_PATH : '';
        return $scheme . '://' . $host . $bp;
    }

    /**
     * @param null|array{infant: string, space: string, reply_email: string, accept_mailto: string, reject_mailto: string, system_url: string} $vacancyActions
     */
    private static function buildHtmlTemplate(string $tutorName, string $subject, string $message, ?array $vacancyActions = null): string
    {
        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $paragraphs = array_filter(
            array_map('trim', explode("\n", $message)),
            static fn(string $line): bool => $line !== ''
        );
        $bodyHtml = '';
        foreach ($paragraphs as $line) {
            $bodyHtml .= '<p style="margin:0 0 12px 0;font-size:14px;line-height:1.55;color:#334155;">' . $esc($line) . '</p>';
        }

        $actionsHtml = '';
        if ($vacancyActions !== null) {
            $actionsHtml .= '<div style="margin:20px 0 8px 0;padding:16px;background-color:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;text-align:center;">'
                . '<p style="margin:0 0 12px 0;font-size:13px;font-weight:bold;color:#1E4D2B;">Confirmá o rechazá esta vacante:</p>';
            if ($vacancyActions['accept_mailto'] !== '' && $vacancyActions['reject_mailto'] !== '') {
                $actionsHtml .= '<div style="margin-bottom:10px;">'
                    . '<a href="' . $esc($vacancyActions['accept_mailto']) . '" style="display:inline-block;margin:4px 6px;padding:11px 18px;background-color:#1E4D2B;color:#FFFFFF;text-decoration:none;font-weight:bold;font-size:14px;border-radius:8px;">&#10003; Aceptar Vacante (Responder correo)</a>'
                    . '<a href="' . $esc($vacancyActions['reject_mailto']) . '" style="display:inline-block;margin:4px 6px;padding:11px 18px;background-color:#B91C1C;color:#FFFFFF;text-decoration:none;font-weight:bold;font-size:14px;border-radius:8px;">&#10005; Rechazar Vacante (Responder correo)</a>'
                    . '</div>';
            }
            if ($vacancyActions['system_url'] !== '') {
                $actionsHtml .= '<p style="margin:8px 0 0 0;font-size:12px;color:#475569;">'
                    . 'También podés registrar tu respuesta directo en el sistema: '
                    . '<a href="' . $esc($vacancyActions['system_url']) . '" style="color:#4A235A;font-weight:bold;text-decoration:underline;">Abrir confirmación en SGIEL</a>'
                    . '</p>';
            }
            $actionsHtml .= '</div>';
        }

        return '<!DOCTYPE html>'
            . '<html lang="es">'
            . '<head><meta charset="UTF-8"><title>' . $esc($subject) . '</title></head>'
            . '<body style="margin:0;padding:24px;background-color:#F6F4F9;font-family:Arial,Helvetica,sans-serif;color:#1E293B;">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;">'
            . '<tr><td style="background-color:#1E4D2B;padding:18px 24px;color:#FFFFFF;">'
            . '<div style="font-size:12px;letter-spacing:0.06em;text-transform:uppercase;color:#FDE047;font-weight:bold;">S.G.I.E.L. · Fundación Esperanza de Luz</div>'
            . '<div style="font-size:18px;font-weight:bold;margin-top:4px;">' . $esc($subject) . '</div>'
            . '</td></tr>'
            . '<tr><td style="padding:24px;">'
            . '<p style="margin:0 0 14px 0;font-size:14px;font-weight:bold;color:#1E4D2B;">Estimado/a ' . $esc($tutorName) . ':</p>'
            . $bodyHtml
            . $actionsHtml
            . '</td></tr>'
            . '<tr><td style="background-color:#F8FAFC;padding:14px 24px;border-top:1px solid #E2E8F0;font-size:11px;color:#64748B;">'
            . 'Jardín Maternal "Rayito de Luz" y Huerta Educativa · Posadas, Misiones'
            . '</td></tr>'
            . '</table>'
            . '</body>'
            . '</html>';
    }
}
