<?php
declare(strict_types=1);

final class ReportAttachmentController
{
    public function __construct(private ReportAttachment $model, private ?ReportEvidenceController $evidence=null) {}
    private function id(string $key): int
    {
        $value=$_GET[$key] ?? null;
        if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/D',$value) || (int)$value>2147483647) throw new LengthException('Informe inválido.');
        return (int)$value;
    }
    private function failure(Throwable $e): void
    {
        $status=match(true) {
            $e instanceof LengthException=>400, $e instanceof OutOfBoundsException=>404,
            $e instanceof UnexpectedValueException=>403, $e instanceof DomainException=>409,
            $e instanceof InvalidArgumentException, $e instanceof OverflowException=>422, default=>503,
        };
        http_response_code($status);
        echo $status===503 ? 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.' : escape($e->getMessage());
    }
    public function select(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $ids = [];
        try {
            $id=$this->id('id'); $ids=$_POST['direct_adjuntos'] ?? [];
            $reportToken=$_POST['direct_report_token'] ?? null; $selectionToken=$_POST['direct_selection_token'] ?? null;
            if (!is_array($ids) || !is_string($reportToken) || !is_string($selectionToken)) throw new InvalidArgumentException('Selección inválida.');
            $this->model->saveSelection($id,(int)$user['id_usuario'],$ids,$reportToken,$selectionToken);
            redirectTo((str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/redactor-asistente') ? '/redactor-asistente' : (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual')).'/evidencias?id='.$id);
        } catch (InvalidArgumentException|DomainException $e) {
            try {
                http_response_code($e instanceof DomainException ? 409 : 422);
                ($this->evidence ?? throw new LogicException())->page($this->id('id'),(int)$user['id_usuario'],null,null,is_array($ids) ? $ids : [],$e instanceof DomainException ? 'conflict' : 'invalid');
            } catch (Throwable $secondary) { $this->failure($secondary); }
        } catch (Throwable $e) { $this->failure($e); }
    }
    public function upload(array $user): void
    {
        $configured=trim((string)ini_get('post_max_size')); $limit=(float)$configured; $unit=strtolower(substr($configured,-1));
        if ($unit==='g') $limit*=1024;
        if ($unit==='g' || $unit==='m') $limit*=1024;
        if (in_array($unit,['g','m','k'],true)) $limit*=1024;
        if ($limit>0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0)>$limit) { http_response_code(413); echo 'La solicitud supera el tamaño permitido.'; return; }
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        try {
            $isRedactorReturn = ($_POST['return_to'] ?? '') === 'redactor';
            if (($_GET['id'] ?? null) === '0' && $isRedactorReturn) {
                $rYear = (int)($_POST['anio'] ?? date('Y'));
                $rTpl = is_string($_POST['tipo_plantilla'] ?? null) ? $_POST['tipo_plantilla'] : 'memoria_anual_dgpjrp';
                $rMes = (int)($_POST['periodo_mes'] ?? 0);
                if (!class_exists('AnnualReportAI') && is_file(dirname(__DIR__) . '/models/AnnualReportAI.php')) {
                    require_once dirname(__DIR__) . '/models/AnnualReportAI.php';
                }
                $id = (new AnnualReportAI(Database::getConexion()))->ensureDraftPlaceholder($rYear, $rTpl, $rMes);
                $token = (string)($this->model->selectionSnapshot($id, (int)$user['id_usuario'])['report_token'] ?? '');
            } else {
                $id=$this->id('id'); $token=$_POST['report_token'] ?? null;
            }
            $file=$_FILES['archivo'] ?? null;
            if (!is_string($token) || !is_array($file) || !is_int($file['error'] ?? null) || $file['error']!==UPLOAD_ERR_OK
                || !is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null)
                || !is_int($file['size'] ?? null) || $file['size']<1 || $file['size']>5242880
                || !is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('Archivo inválido.');
            $bytes=file_get_contents($file['tmp_name']);
            if (!is_string($bytes) || strlen($bytes)!==$file['size']) throw new InvalidArgumentException('Archivo inválido.');
            $this->model->store($id,(int)$user['id_usuario'],$file['name'],$bytes,$token);
            $baseRoute = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/redactor-asistente') ? '/redactor-asistente' : (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual');
            if (($_POST['return_to'] ?? '') === 'redactor') {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['rep_success'] = 'Imagen / archivo adjuntado correctamente al documento.';
                }
                $rYear = (int)($_POST['anio'] ?? date('Y'));
                $rTpl = is_string($_POST['tipo_plantilla'] ?? null) ? $_POST['tipo_plantilla'] : '';
                $rMes = (int)($_POST['periodo_mes'] ?? 0);
                redirectTo($baseRoute . '?anio=' . $rYear . ($rTpl !== '' ? '&plantilla=' . urlencode($rTpl) : '') . '&mes=' . $rMes);
            }
            redirectTo($baseRoute.'/evidencias?id='.$id);
        } catch (DomainException $e) {
            http_response_code(409);
            echo 'El informe cambió o no es editable. Archivo: '.escape($file['name']).'. Volvé a seleccionar el archivo antes de intentar nuevamente.';
        } catch (Throwable $e) { $this->failure($e); }
    }
    public function download(array $user): void
    {
        try {
            $row=$this->model->get($this->id('id'),(int)$user['id_usuario'],$this->id('adjunto'));
            $name=(string)$row['filename']; $fallback=preg_replace('/[^A-Za-z0-9._-]/','_',$name);
            header('X-Content-Type-Options: nosniff'); header('Content-Type: '.$row['mime']);
            header('Content-Length: '.strlen($row['payload']));
            $isInlineImage = ($_GET['inline'] ?? '') === '1' && str_starts_with((string)$row['mime'], 'image/');
            $disposition = $isInlineImage ? 'inline' : 'attachment';
            header('Content-Disposition: '.$disposition.'; filename="'.$fallback.'"; filename*=UTF-8\'\''.rawurlencode($name));
            echo $row['payload'];
        } catch (Throwable $e) { $this->failure($e); }
    }
}
