<?php
declare(strict_types=1);

/** Local JSON intent transport. The caller must supply ia_modelo and ia_timeout_segundos
 * from trusted server configuration, never from a user request.
 *
 * infer() accepts a nonempty UTF-8 prompt of at most 16384 bytes and returns the
 * decoded JSON object as an associative array. It does not validate intent fields
 * or execute tools: the assistant must validate every field before use.
 * Failures throw InvalidArgumentException (configuration/input) or RuntimeException
 * (transport/protocol), with sanitized Spanish messages.
 *
 * Test transport: Closure(array $request): array{status:int,body:string,error:string}.
 * Request contains url, body (JSON), timeout, connect_timeout, max_response_bytes,
 * follow_redirects and protocols. A nonempty error indicates transport failure.
 */
final class ConsultantOllama
{
    private const URL = 'http://127.0.0.1:11434/api/generate';
    private const MAX_RESPONSE = 65536;
    private string $model;
    private int $timeout;
    private ?Closure $transport;

    public function __construct(string $model, int $timeout, ?Closure $transport = null)
    {
        if (strlen($model) > 128 || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]*(?::[a-zA-Z0-9][a-zA-Z0-9_.-]*)?\z/D', $model) || $timeout < 1 || $timeout > 120) {
            throw new InvalidArgumentException('Configuración de Ollama inválida.');
        }
        $this->model = $model;
        $this->timeout = $timeout;
        $this->transport = $transport;
    }

    public function infer(string $prompt): array
    {
        if ($prompt === '' || strlen($prompt) > 16384 || !preg_match('//u', $prompt)) {
            throw new InvalidArgumentException('Consulta inválida o demasiado extensa.');
        }
        // Generation constraint only; ConsultantAssistant remains the authoritative validator.
        $schema = [
            'type'=>'object', 'additionalProperties'=>false, 'required'=>['kind'],
            'properties'=>[
                'kind'=>['type'=>'string', 'enum'=>['data','guide','clarify','unsupported']],
                'operation'=>['type'=>'string', 'enum'=>['children_presence','personnel_presence','children_lookup','personnel_lookup','medical_expiry','insurance_expiry','children_present_unique','personnel_present_unique']],
                'filters'=>['type'=>'object', 'additionalProperties'=>false, 'properties'=>[
                    'name'=>['type'=>'string'], 'from'=>['type'=>'string'], 'to'=>['type'=>'string'], 'sala'=>['type'=>'integer'],
                ]],
                'view'=>['type'=>'string', 'enum'=>['present','roster']],
                'topic'=>['type'=>'string'], 'question'=>['type'=>'string'],
            ],
        ];
        $body = json_encode(['model'=>$this->model, 'prompt'=>$prompt, 'format'=>$schema, 'stream'=>false,
            'options'=>['temperature'=>0, 'num_ctx'=>4096, 'num_predict'=>1024]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $request = ['url'=>self::URL, 'body'=>$body, 'timeout'=>$this->timeout,
            'connect_timeout'=>min(5, $this->timeout), 'max_response_bytes'=>self::MAX_RESPONSE,
            'follow_redirects'=>false, 'protocols'=>'http'];
        try {
            $response = $this->transport !== null ? ($this->transport)($request) : $this->send($request);
        } catch (Throwable $e) {
            throw new RuntimeException('No se pudo comunicar con Ollama.');
        }
        if (!is_array($response) || !isset($response['status'], $response['body'], $response['error']) ||
            !is_int($response['status']) || !is_string($response['body']) || !is_string($response['error']) ||
            $response['error'] !== '' || $response['status'] !== 200 || strlen($response['body']) > self::MAX_RESPONSE) {
            throw new RuntimeException('No se pudo comunicar con Ollama.');
        }
        try {
            $outer = json_decode($response['body'], false, 32, JSON_THROW_ON_ERROR);
            if (!is_object($outer) || !isset($outer->response) || !is_string($outer->response)) {
                throw new UnexpectedValueException();
            }
            $inner = json_decode($outer->response, false, 32, JSON_THROW_ON_ERROR);
            if (!is_object($inner)) {
                throw new UnexpectedValueException();
            }
            return json_decode($outer->response, true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            throw new RuntimeException('Ollama devolvió una respuesta inválida.');
        }
    }

    private function send(array $request): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('cURL no disponible.');
        }
        $ch = curl_init(self::URL);
        if ($ch === false) {
            throw new RuntimeException('cURL no disponible.');
        }
        $body = '';
        $oversized = false;
        try {
            curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$request['body'],
                CURLOPT_HTTPHEADER=>['Content-Type: application/json'], CURLOPT_CONNECTTIMEOUT=>$request['connect_timeout'],
                CURLOPT_TIMEOUT=>$request['timeout'], CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTP,
                CURLOPT_PROXY=>'', CURLOPT_WRITEFUNCTION=>static function ($handle, string $chunk) use (&$body, &$oversized): int {
                    if (strlen($body) + strlen($chunk) > self::MAX_RESPONSE) { $oversized = true; return 0; }
                    $body .= $chunk;
                    return strlen($chunk);
                }]);
            $ok = curl_exec($ch);
            return ['status'=>(int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'body'=>$body,
                'error'=>($ok === false || $oversized) ? 'error' : ''];
        } finally {
            if (PHP_VERSION_ID < 80500) curl_close($ch);
        }
    }
}
