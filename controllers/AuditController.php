<?php
declare(strict_types=1);

final class AuditController
{
    public function __construct(private LogAuditoria $audit) {}

    public function index(array $user): void
    {
        $filters = [];
        foreach (['usuario', 'accion', 'desde', 'hasta', 'pagina'] as $key) {
            $value = $_GET[$key] ?? '';
            if (!is_string($value) || strlen($value) > 100) { $this->invalid(); return; }
            $filters[$key] = trim($value);
        }
        foreach (['desde', 'hasta'] as $key) {
            if ($filters[$key] === '') continue;
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if (!$date || $date->format('Y-m-d') !== $filters[$key]) { $this->invalid(); return; }
        }
        if ($filters['desde'] !== '' && $filters['hasta'] !== '' && $filters['desde'] > $filters['hasta']) { $this->invalid(); return; }
        $page = $filters['pagina'] === '' ? 1 : filter_var($filters['pagina'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        if ($page === false) { $this->invalid(); return; }
        $result = $this->audit->history($filters, $page);
        renderView('audit/index', ['user' => $user, 'filters' => $filters, 'page' => $page, 'result' => $result]);
    }

    private function invalid(): void
    {
        http_response_code(400);
        echo 'Filtros de auditoría inválidos.';
    }
}
