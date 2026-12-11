<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/AdminAccessPolicy.php';
require_once __DIR__ . '/../models/ConsultantData.php';
require_once __DIR__ . '/../services/ConsultantAssistant.php';
require_once __DIR__ . '/../services/ConsultantOllama.php';

final class ConsultantController
{
    /** Factory is trusted server code only, never request input. */
    public function __construct(private PDO $db, private ?Closure $factory = null) {}

    public function consult(array $user): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        if (!validCsrf()) { $this->error(403, 'forbidden', 'Acceso denegado.'); return; }
        $id = $_SESSION['user_id'] ?? null;
        $role = $user['role'] ?? null;
        if (!is_int($id) || $id <= 0 || (int)($user['id_usuario'] ?? 0) !== $id ||
            (int)($user['activo'] ?? 0) !== 1 || !is_string($role) ||
            !AdminAccessPolicy::isAdministrativeRole($role) || isset($user['real_role'])) {
            $this->error(403, 'forbidden', 'Acceso denegado.'); return;
        }
        $question = $_POST['question'] ?? null;
        $contextRaw = $_POST['context'] ?? '[]';
        if (!is_string($contextRaw) || strlen($contextRaw) > 12000) { $this->error(400, 'invalid_request', 'Contexto inválido.'); return; }
        try {
            $decoded = json_decode($contextRaw, false, 16, JSON_THROW_ON_ERROR);
            if (!is_array($decoded)) { $this->error(400, 'invalid_request', 'Contexto inválido.'); return; }
            $context = json_decode($contextRaw, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) { $this->error(400, 'invalid_request', 'Contexto inválido.'); return; }
        if (!is_string($question) || !$this->validText($question, 4000) || count($context) > 6) {
            $this->error(422, 'invalid_request', 'Consulta o contexto inválido.'); return;
        }
        foreach ($context as $item) {
            if (!is_array($item) || count($item) !== 2 || !isset($item['role'], $item['content']) ||
                !in_array($item['role'], ['user', 'assistant'], true) || !is_string($item['content']) || !$this->validText($item['content'], 1000)) {
                $this->error(422, 'invalid_request', 'Consulta o contexto inválido.'); return;
            }
        }
        try {
            if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($id)) { $this->error(403, 'forbidden', 'Acceso denegado.'); return; }
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            if ($this->factory !== null) {
                $assistant = ($this->factory)($this->db);
            } else {
                $settings = (new ParametroSistema($this->db))->current();
                $timeout = min(120, max(1, (int)$settings['ia_timeout_segundos']));
                $assistant = new ConsultantAssistant(new ConsultantData($this->db), new ConsultantOllama((string)$settings['ia_modelo'], $timeout));
            }
            $result = $assistant->answer($question, $context, $id, $role);
            http_response_code($result['status'] === 'unavailable' ? 503 : 200);
            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        } catch (Throwable) { $this->error(503, 'unavailable', 'No disponible.'); }
    }

    private function validText(string $text, int $limit): bool
    {
        return trim($text) !== '' && strlen($text) <= $limit && (bool)preg_match('//u', $text);
    }

    private function error(int $code, string $status, string $message): void
    {
        http_response_code($code);
        echo json_encode(['status'=>$status, 'answer'=>$message, 'rows'=>[], 'sources'=>[], 'consulted_at'=>null], JSON_UNESCAPED_UNICODE);
    }
}
