<?php
declare(strict_types=1);

final class AuditController
{
    public function __construct(private LogAuditoria $audit) {}

    public function index(array $user): void
    {
        $parsed = $this->parseFilters();
        if ($parsed === null) return;
        [$filters, $page] = $parsed;
        $result = $this->audit->history($filters, $page, (int)$filters['per_page']);
        $filterOptions = $this->audit->filterOptions();
        renderView('audit/index', compact('user', 'filters', 'page', 'result', 'filterOptions'));
    }

    public function exportPdf(array $user): void
    {
        $parsed = $this->parseFilters();
        if ($parsed === null) return;
        [$filters] = $parsed;
        // Bounded memory even if rows change between the count and SELECT.
        $result = $this->audit->history($filters, 1, LogAuditoria::EXPORT_CAP + 1);
        if ($result['total'] > LogAuditoria::EXPORT_CAP || count($result['rows']) > LogAuditoria::EXPORT_CAP) {
            http_response_code(422);
            echo 'La exportación de auditoría supera el límite de 1000 registros. Acotá los filtros.';
            return;
        }
        $attachment = ($_GET['inline'] ?? '') !== '1';
        renderPdf('audit/pdf', compact('filters', 'result'), 'auditoria.pdf', 'portrait', $attachment, true);
    }

    private function parseFilters(): ?array
    {
        $filters = [];
        foreach (['usuario', 'accion', 'entidad', 'categoria', 'periodo', 'desde', 'hasta', 'pagina', 'per_page'] as $key) {
            $value = $_GET[$key] ?? '';
            if (!is_string($value) || strlen($value) > 100) { $this->invalid(); return null; }
            $filters[$key] = trim($value);
        }
        if ($filters['categoria'] !== '' && !in_array($filters['categoria'], ['alta', ...array_keys(LogAuditoria::CATEGORIES)], true)) {
            $this->invalid(); return null;
        }
        if ($filters['periodo'] !== '' && !in_array($filters['periodo'], ['hoy', '7d', 'mes'], true)) {
            $this->invalid(); return null;
        }
        if ($filters['periodo'] !== '' && $filters['desde'] === '' && $filters['hasta'] === '') {
            $today = new DateTimeImmutable('today');
            $filters['hasta'] = $today->format('Y-m-d');
            $filters['desde'] = match ($filters['periodo']) {
                'hoy' => $today->format('Y-m-d'),
                '7d' => $today->modify('-6 days')->format('Y-m-d'),
                'mes' => $today->format('Y-m-01'),
            };
        }
        foreach (['desde', 'hasta'] as $key) {
            if ($filters[$key] === '') continue;
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if (!$date || $date->format('Y-m-d') !== $filters[$key]) { $this->invalid(); return null; }
        }
        if ($filters['desde'] !== '' && $filters['hasta'] !== '' && $filters['desde'] > $filters['hasta']) { $this->invalid(); return null; }
        $page = $filters['pagina'] === '' ? 1 : filter_var($filters['pagina'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        if ($page === false) { $this->invalid(); return null; }
        if (array_key_exists('per_page', $_GET)) {
            if (!in_array($_GET['per_page'], array_map('strval', LogAuditoria::PAGE_SIZES), true)) { $this->invalid(); return null; }
            $filters['per_page'] = $_GET['per_page'];
        } else {
            $filters['per_page'] = (string)$this->audit->defaultPageSize();
        }
        return [$filters, $page];
    }

    private function invalid(): void
    {
        http_response_code(400);
        echo 'Filtros de auditoría inválidos.';
    }
}
