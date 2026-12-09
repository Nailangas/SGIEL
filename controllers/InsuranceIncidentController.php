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
    private function show(int $policy, int $actor, array $input = [], string $error = ''): void
    {
        $allIncidents = $this->model->list($policy, $actor);
        $policyInfo = $this->model->policySummary($policy, $actor);

        $rawKind = $_GET['kind'] ?? '';
        $filterKind = is_string($rawKind) && in_array($rawKind, ['incidente', 'reclamo', 'administrativo'], true) ? $rawKind : '';
        $rawQuery = $_GET['q'] ?? '';
        $filterQuery = is_string($rawQuery) ? trim($rawQuery) : '';

        $counts = [
            'total' => count($allIncidents),
            'incidente' => 0,
            'reclamo' => 0,
            'administrativo' => 0,
        ];
        foreach ($allIncidents as $row) {
            $k = (string)($row['kind'] ?? '');
            if (isset($counts[$k])) {
                $counts[$k]++;
            }
        }

        $incidents = array_values(array_filter($allIncidents, static function (array $row) use ($filterKind, $filterQuery): bool {
            if ($filterKind !== '' && ($row['kind'] ?? '') !== $filterKind) {
                return false;
            }
            if ($filterQuery !== '') {
                $haystack = strtolower(
                    (string)($row['title'] ?? '') . ' ' .
                    (string)($row['description'] ?? '') . ' ' .
                    (string)($row['claim_reference'] ?? '')
                );
                if (!str_contains($haystack, strtolower($filterQuery))) {
                    return false;
                }
            }
            return true;
        }));

        renderView('insurance/incidents', compact(
            'policy',
            'policyInfo',
            'incidents',
            'counts',
            'filterKind',
            'filterQuery',
            'input',
            'error'
        ));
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
