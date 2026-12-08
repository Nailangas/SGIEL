<?php
declare(strict_types=1);
final class InsuranceIncidentController
{
    public function __construct(private InsuranceIncident $model) {}
    private function policy(): int {
        $id=$_GET['id'] ?? null;
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D',$id) || (int)$id>2147483647) throw new LengthException('Datos incompletos.');
        return (int)$id;
    }
    private function fail(Throwable $e): void {
        $status=match(true) { $e instanceof LengthException=>400, $e instanceof OutOfBoundsException=>404, $e instanceof UnexpectedValueException=>403, default=>503 };
        http_response_code($status); echo $status===503 ? 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.' : escape($e->getMessage());
    }
    private function show(int $policy,int $actor,array $input=[],string $error=''): void {
        $incidents=$this->model->list($policy,$actor);
        renderView('insurance/incidents',compact('policy','incidents','input','error'));
    }
    public function list(array $user): void {
        try { $this->show($this->policy(),(int)$user['id_usuario']); } catch(Throwable $e) { $this->fail($e); }
    }
    public function create(array $user): void {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        try {
            $policy=$this->policy(); $actor=(int)$user['id_usuario'];
            $data=[]; foreach(['event_date','known_date','kind','title','description','claim_reference','notification_date'] as $field) if (array_key_exists($field,$_POST)) $data[$field]=$_POST[$field];
            try { $this->model->create($policy,$data,$actor); }
            catch(InvalidArgumentException $e) {
                $input=array_filter($data,'is_string'); http_response_code(422); $this->show($policy,$actor,$input,'Datos de incidencia inválidos.'); return;
            }
            redirectTo('/seguros/incidencias?id='.$policy);
        } catch(Throwable $e) { $this->fail($e); }
    }
}
