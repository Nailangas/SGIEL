<?php
declare(strict_types=1);

final class ProtectedEvidenceController
{
    public function __construct(private ProtectedEvidence $model) {}

    private function id(string $key): int
    {
        $value = $_GET[$key] ?? null;
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value) || (int)$value > 2147483647) throw new LengthException('Datos incompletos.');
        return (int)$value;
    }

    private function failure(Throwable $e): void
    {
        $status = match (true) {
            $e instanceof LengthException => 400,
            $e instanceof OutOfBoundsException => 404,
            $e instanceof UnexpectedValueException => 403,
            $e instanceof InvalidArgumentException, $e instanceof OverflowException => 422,
            default => 503,
        };
        http_response_code($status);
        echo $status === 503 ? 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.' : escape($e->getMessage());
    }

    public function list(array $user): void
    {
        try {
            $policy = $this->id('id');
            $attachments = $this->model->listMetadata($policy, (int)$user['id_usuario']);
            renderView('insurance/attachments', compact('policy', 'attachments'));
        } catch (Throwable $e) { $this->failure($e); }
    }

    public function upload(array $user): void
    {
        // PHP discards all fields when post_max_size is exceeded, including CSRF.
        $configured = trim((string)ini_get('post_max_size'));
        $limit = (float)$configured;
        $unit = strtolower(substr($configured, -1));
        if ($unit === 'g') $limit *= 1024;
        if ($unit === 'g' || $unit === 'm') $limit *= 1024;
        if (in_array($unit, ['g', 'm', 'k'], true)) $limit *= 1024;
        if ($limit > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
            http_response_code(413); echo 'La solicitud supera el tamaño permitido.'; return;
        }
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        try {
            $policy = $this->id('id');
            $file = $_FILES['archivo'] ?? null;
            if (!is_array($file) || !is_int($file['error'] ?? null) || $file['error'] !== UPLOAD_ERR_OK
                || !is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null)
                || !is_int($file['size'] ?? null) || $file['size'] < 1 || $file['size'] > 5242880
                || !is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('Archivo inválido.');
            $bytes = file_get_contents($file['tmp_name']);
            if (!is_string($bytes) || strlen($bytes) !== $file['size']) throw new InvalidArgumentException('Archivo inválido.');
            $this->model->store($policy, (int)$user['id_usuario'], $file['name'], $bytes);
            redirectTo('/seguros/adjuntos?id=' . $policy);
        } catch (Throwable $e) { $this->failure($e); }
    }

    public function download(array $user): void
    {
        try {
            $row = $this->model->get($this->id('id'), (int)$user['id_usuario'], $this->id('adjunto'));
            $name = (string)$row['filename'];
            $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
            header('X-Content-Type-Options: nosniff');
            header('Content-Type: ' . $row['mime']);
            header('Content-Length: ' . strlen($row['payload']));
            header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
            echo $row['payload'];
        } catch (Throwable $e) { $this->failure($e); }
    }
}
