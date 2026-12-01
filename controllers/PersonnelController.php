<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/models/Dni.php';

use League\Csv\EscapeFormula;
use League\Csv\Writer;

final class PersonnelController
{
    public function __construct(private PersonalVoluntario $personnel) {}

    private function filters(): ?array
    {
        $filters = [];
        foreach (['dni','nombre','rol','turno','dia','estado','pagina','orden','dir'] as $key) {
            $value = array_key_exists($key, $_GET) ? $_GET[$key] : ($key === 'estado' ? '1' : '');
            if (!is_string($value) || strlen($value) > 100) return null;
            $filters[$key] = $key === 'dni' ? $value : trim($value);
        }
        $filters['dir'] = strtolower($filters['dir']);
        $page = $filters['pagina'] === '' ? 1 : filter_var($filters['pagina'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>1000000]]);
        if ($page === false || !in_array($filters['estado'], ['0','1'], true)
            || ($filters['dni'] !== '' && !Dni::valid($filters['dni']))
            || ($filters['rol'] !== '' && !in_array($filters['rol'], PersonalVoluntario::ROLES, true))
            || !in_array($filters['turno'], ['', 'Manana','Tarde'], true)
            || !in_array($filters['dia'], ['', 'Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes', 'sin_carga'], true)
            || !in_array($filters['orden'], ['', 'nombre', 'dni'], true)
            || !in_array($filters['dir'], ['', 'asc', 'desc'], true)) return null;
        return [$filters, $page];
    }

    public function index(): void
    {
        $parsed = $this->filters();
        if ($parsed === null) { $this->invalid(); return; }
        [$filters, $page] = $parsed;
        $perPage = null;
        if (isset($_GET['per_page']) && is_string($_GET['per_page']) && $_GET['per_page'] !== '') {
            if (!in_array($_GET['per_page'], ['10', '20', '25', '50', '100'], true)) {
                $this->invalid();
                return;
            }
            $perPage = (int)$_GET['per_page'];
        }
        renderView('personnel/index', ['filters'=>$filters,'page'=>$page,'per_page'=>$perPage,'result'=>$this->personnel->search($filters,$page,$perPage),'detail'=>false]);
    }

    public function export(): void
    {
        $parsed = $this->filters();
        if ($parsed === null) { $this->invalid(); return; }
        [$filters] = $parsed;
        // Fetch one bounded result set before emitting headers; never silently truncate.
        $result = $this->personnel->search($filters, 1, 1001);
        if ($result['total'] > 1000 || count($result['rows']) > 1000) {
            http_response_code(413);
            echo 'Demasiados resultados. Aplicá filtros para exportar hasta 1000 registros.';
            return;
        }
        $csv = Writer::fromString();
        $csv->setDelimiter(';');
        $csv->setEscape('');
        $csv->setEndOfLine("\r\n");
        $formatter = new EscapeFormula("'");
        $csv->addFormatter($formatter->escapeRecord(...));
        $csv->insertOne(['ID','DNI','Apellido','Nombre','Función','Teléfono','Sala/turno hoy','Disponibilidad semanal','Estado']);
        foreach ($result['rows'] as $row) {
            $csv->insertOne([$row['id_voluntario'],$row['dni'],$row['apellido'],$row['nombre'],$row['funcion_operativa'],$row['telefono_whatsapp'],$row['asignaciones'],$row['disponibilidad'],(int)$row['activo'] === 1 ? 'Activo' : 'Inactivo']);
        }
        $body = "\xEF\xBB\xBF" . $csv->toString();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="personal.csv"');
        echo $body;
    }

    public function exportPdf(): void
    {
        $parsed = $this->filters();
        if ($parsed === null) { $this->invalid(); return; }
        [$filters] = $parsed;
        $result = $this->personnel->search($filters, 1, 1001);
        if ($result['total'] > 1000 || count($result['rows']) > 1000) {
            http_response_code(413);
            echo 'Demasiados resultados. Aplicá filtros para exportar hasta 1000 registros.';
            return;
        }
        $filename = 'nomina_personal_' . date('Ymd_His') . '.pdf';
        $attachment = ($_GET['inline'] ?? '') !== '1';
        renderPdf('personnel/pdf_list', ['result' => $result, 'filters' => $filters], $filename, 'portrait', $attachment, true);
    }

    public function registrationTemplatePdf(): void
    {
        $attachment = ($_GET['inline'] ?? '') !== '1';
        renderPdf('personnel/pdf_registration_template', [], 'plantilla_inscripcion_personal.pdf', 'portrait', $attachment, true);
    }

    public function fichaPdf(): void
    {
        $raw = $_GET['id'] ?? null;
        $id = is_string($raw) ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($id === false) {
            http_response_code(400);
            echo 'Identificador inválido.';
            return;
        }
        $person = $this->personnel->byId($id);
        if (!$person) {
            http_response_code(404);
            echo 'Colaborador no encontrado.';
            return;
        }
        $attachment = ($_GET['inline'] ?? '') !== '1';
        $filename = 'ficha_colaborador_' . preg_replace('/[^0-9A-Za-z_-]/', '', (string)($person['dni'] ?? $id)) . '.pdf';
        renderPdf('personnel/pdf_registration_template', ['person' => $person], $filename, 'portrait', $attachment, true);
    }

    public function detail(): void
    {
        $raw=$_GET['id']??null;
        $id=is_string($raw)?filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):false;
        if($id===false) { $this->invalid(); return; }
        $row=$this->personnel->byId($id);
        if(!$row) { http_response_code(404); echo 'Voluntario no encontrado.'; return; }
        renderView('personnel/index',['filters'=>[],'page'=>1,'result'=>['total'=>1,'rows'=>[$row]],'detail'=>true]);
    }
    private function invalid(): void { http_response_code(400); echo 'Filtros de personal inválidos.'; }
}
