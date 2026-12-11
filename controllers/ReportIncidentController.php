<?php
declare(strict_types=1);
final class ReportIncidentController
{
    public function __construct(private ReportIncidentSelection $model) {}
    private function id(): int {
        $v=$_GET['id'] ?? null;
        if (!is_string($v) || !preg_match('/\A[1-9][0-9]{0,9}\z/D',$v) || (int)$v>2147483647) throw new LengthException('Informe inválido.');
        return (int)$v;
    }
    private function failure(Throwable $e): void {
        $status=match(true) { $e instanceof LengthException=>400, $e instanceof OutOfBoundsException=>404, $e instanceof UnexpectedValueException=>403, default=>503 };
        http_response_code($status); echo $status===503 ? 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.' : escape($e->getMessage());
    }
    private function page(int $id,int $actor,?array $submitted=null,?string $error=null): void {
        $snapshot=$this->model->snapshot($id,$actor); $incidents=$this->model->available($id,$actor); $submittedIds=[];
        foreach ($submitted ?? [] as $v) if ((is_int($v) || is_string($v)) && preg_match('/\A[1-9][0-9]{0,9}\z/D',(string)$v) && (int)$v<=2147483647) $submittedIds[]=(int)$v;
        renderView('reports/incidents',compact('id','snapshot','incidents','submitted','submittedIds','error'));
    }
    public function show(array $user): void { try { $this->page($this->id(),(int)$user['id_usuario']); } catch(Throwable $e) { $this->failure($e); } }
    public function save(array $user): void {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $ids = [];
        try {
            $id=$this->id(); $ids=$_POST['incidencias'] ?? []; $rt=$_POST['report_token'] ?? null; $st=$_POST['selection_token'] ?? null;
            if (!is_array($ids) || !is_string($rt) || !is_string($st)) throw new InvalidArgumentException('Selección inválida.');
            $this->model->save($id,(int)$user['id_usuario'],$ids,$rt,$st); redirectTo((str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/redactor-asistente') ? '/redactor-asistente' : (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual')).'/incidencias?id='.$id);
        } catch(InvalidArgumentException|DomainException $e) {
            try { http_response_code($e instanceof DomainException ? 409 : 422); $this->page($this->id(),(int)$user['id_usuario'],is_array($ids) ? $ids : [],$e instanceof DomainException ? 'conflict' : 'invalid'); }
            catch(Throwable $secondary) { $this->failure($secondary); }
        } catch(Throwable $e) { $this->failure($e); }
    }
}
