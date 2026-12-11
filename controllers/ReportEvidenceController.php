<?php
declare(strict_types=1);

final class ReportEvidenceController
{
    public function __construct(private ReportEvidence $model, private ?ReportAttachment $directModel=null) {}
    public function withAttachments(ReportAttachment $model): self { $this->directModel=$model; return $this; }

    private function id(): int
    {
        $id=$_GET['id'] ?? null;
        if (!is_string($id) || !preg_match('/\A[1-9][0-9]{0,9}\z/D',$id) || (int)$id>2147483647) throw new LengthException('Informe inválido.');
        return (int)$id;
    }
    private function failure(Throwable $e): void
    {
        $status=match(true) {
            $e instanceof LengthException => 400,
            $e instanceof OutOfBoundsException => 404,
            $e instanceof UnexpectedValueException => 403,
            $e instanceof InvalidArgumentException => 422,
            $e instanceof DomainException => 409,
            default => 503,
        };
        http_response_code($status);
        echo $status===503 ? 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.' : escape($e->getMessage());
    }
    public function page(int $id, int $actor, ?array $submitted=null, ?string $error=null, ?array $directSubmitted=null, ?string $directError=null): void
    {
        $snapshot=$this->model->snapshot($id,$actor);
        $attachments=$this->model->available($id,$actor);
        $directAttachments=$this->directModel ? $this->directModel->listMetadata($id,$actor) : [];
        $directSnapshot=$this->directModel ? $this->directModel->selectionSnapshot($id,$actor) : null;
        $directSubmittedIds=[];
        foreach ($directSubmitted ?? [] as $value) {
            if ((is_string($value) || is_int($value)) && preg_match('/\A[1-9][0-9]{0,9}\z/D',(string)$value) && (int)$value<=2147483647) $directSubmittedIds[]=(int)$value;
        }
        $submittedIds=[];
        foreach ($submitted ?? [] as $value) {
            if ((is_string($value) || is_int($value)) && preg_match('/\A[1-9][0-9]{0,9}\z/D',(string)$value) && (int)$value<=2147483647) $submittedIds[]=(int)$value;
        }
        renderView('reports/evidence',compact('id','snapshot','attachments','directAttachments','directSnapshot','directSubmitted','directSubmittedIds','directError','submittedIds','submitted','error'));
    }
    public function show(array $user): void
    {
        try { $this->page($this->id(),(int)$user['id_usuario']); }
        catch (Throwable $e) { $this->failure($e); }
    }
    public function save(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $ids = [];
        try {
            $id=$this->id(); $ids=$_POST['adjuntos'] ?? [];
            $reportToken=$_POST['report_token'] ?? null; $selectionToken=$_POST['selection_token'] ?? null;
            if (!is_array($ids) || !is_string($reportToken) || !is_string($selectionToken)) throw new InvalidArgumentException('Selección inválida.');
            $this->model->save($id,(int)$user['id_usuario'],$ids,$reportToken,$selectionToken);
            redirectTo((str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/redactor-asistente') ? '/redactor-asistente' : (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual')).'/evidencias?id='.$id);
        } catch (InvalidArgumentException|DomainException $e) {
            try {
                http_response_code($e instanceof DomainException ? 409 : 422);
                $this->page($this->id(),(int)$user['id_usuario'],is_array($ids) ? $ids : [],$e instanceof DomainException ? 'conflict' : 'invalid');
            } catch (Throwable $secondary) { $this->failure($secondary); }
        } catch (Throwable $e) { $this->failure($e); }
    }
}
