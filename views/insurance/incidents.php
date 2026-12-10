<?php
declare(strict_types=1);

$policyInfo = $policyInfo ?? null;
$counts = $counts ?? ['total' => count($incidents), 'incidente' => 0, 'reclamo' => 0, 'administrativo' => 0];
$filterKind = (string)($filterKind ?? '');
$filterQuery = (string)($filterQuery ?? '');

$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Incidencias de póliza #' . (int)$policy;
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
}

$fmtDate = static function (?string $iso): string {
    if (!$iso) return '-';
    return function_exists('format_date_ar') ? format_date_ar($iso) : $iso;
};

$kindMeta = [
    'incidente' => ['label' => 'Incidente', 'bg' => 'rgba(245, 158, 11, 0.14)', 'fg' => '#b45309', 'border' => 'rgba(245, 158, 11, 0.35)'],
    'reclamo' => ['label' => 'Reclamo', 'bg' => 'rgba(239, 68, 68, 0.14)', 'fg' => '#b91c1c', 'border' => 'rgba(239, 68, 68, 0.35)'],
    'administrativo' => ['label' => 'Administrativo', 'bg' => 'rgba(59, 130, 246, 0.14)', 'fg' => '#1d4ed8', 'border' => 'rgba(59, 130, 246, 0.35)'],
];
?>
<style>
.inc-shell { max-width: 1180px; margin: 0 auto; padding: 1.5rem 1.25rem 2.5rem; }
.inc-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 1rem; margin-bottom: 1.25rem; }
.inc-title { margin: 0; font-size: 1.55rem; font-weight: 700; color: var(--text, #0f172a); }
.inc-subtitle { margin: .35rem 0 0; color: var(--muted, #475569); font-size: .92rem; }
.inc-actions { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; }
.inc-notice { display: flex; align-items: center; gap: .65rem; padding: .8rem 1rem; border-radius: 10px; border: 1px solid rgba(245, 158, 11, 0.38); background: rgba(245, 158, 11, 0.10); color: var(--text, #0f172a); margin-bottom: 1.25rem; font-size: .92rem; }
.inc-policy-bar { display: flex; flex-wrap: wrap; gap: .75rem 1.5rem; align-items: center; padding: .9rem 1.1rem; border-radius: 12px; border: 1px solid var(--border, #e2e8f0); background: var(--surface, #ffffff); margin-bottom: 1.25rem; }
.inc-policy-item { display: flex; flex-direction: column; gap: .15rem; }
.inc-policy-label { font-size: .74rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted, #64748b); font-weight: 600; }
.inc-policy-val { font-size: .95rem; font-weight: 600; color: var(--text, #0f172a); }
.inc-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: .75rem; margin-bottom: 1.35rem; }
.inc-kpi { padding: .85rem 1rem; border-radius: 12px; border: 1px solid var(--border, #e2e8f0); background: var(--surface, #ffffff); }
.inc-kpi-num { font-size: 1.45rem; font-weight: 700; color: var(--text, #0f172a); line-height: 1.1; }
.inc-kpi-lbl { font-size: .8rem; color: var(--muted, #64748b); margin-top: .25rem; }
.inc-grid { display: grid; grid-template-columns: minmax(300px, 420px) 1fr; gap: 1.35rem; align-items: start; }
@media (max-width: 920px) { .inc-grid { grid-template-columns: 1fr; } }
.inc-card { background: var(--surface, #ffffff); border: 1px solid var(--border, #e2e8f0); border-radius: 14px; padding: 1.25rem; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04); }
.inc-card h2 { margin: 0 0 1rem; font-size: 1.1rem; font-weight: 700; color: var(--text, #0f172a); }
.inc-form { display: flex; flex-direction: column; gap: .9rem; }
.inc-field { display: flex; flex-direction: column; gap: .35rem; font-size: .88rem; font-weight: 600; color: var(--text, #0f172a); }
.inc-field-row { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
@media (max-width: 520px) { .inc-field-row { grid-template-columns: 1fr; } }
.inc-field input, .inc-field select, .inc-field textarea {
    width: 100%; box-sizing: border-box; padding: .58rem .72rem; border-radius: 8px;
    border: 1px solid var(--border, #cbd5e1); background: var(--bg, #f8fafc); color: var(--text, #0f172a);
    font: inherit; font-weight: 400;
}
.inc-field textarea { min-height: 110px; resize: vertical; }
.inc-char-hint { font-size: .75rem; font-weight: 400; color: var(--muted, #64748b); text-align: right; }
.inc-alert-err { padding: .75rem .95rem; border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.1); color: #b91c1c; margin-bottom: 1rem; font-size: .9rem; font-weight: 600; }
.inc-filter-bar { display: flex; flex-wrap: wrap; gap: .6rem; margin-bottom: 1rem; align-items: center; }
.inc-filter-bar input, .inc-filter-bar select {
    padding: .5rem .7rem; border-radius: 8px; border: 1px solid var(--border, #cbd5e1);
    background: var(--bg, #f8fafc); color: var(--text, #0f172a); font: inherit; font-size: .88rem;
}
.inc-filter-bar input { flex: 1 1 200px; }
.inc-list { display: flex; flex-direction: column; gap: .9rem; }
.inc-item { border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 1rem 1.1rem; background: var(--bg, #f8fafc); }
.inc-item-top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: .5rem; margin-bottom: .5rem; }
.inc-item-title { margin: 0; font-size: 1.02rem; font-weight: 700; color: var(--text, #0f172a); }
.inc-badges { display: flex; flex-wrap: wrap; gap: .4rem; align-items: center; }
.inc-badge { display: inline-flex; align-items: center; padding: .2rem .58rem; border-radius: 999px; font-size: .76rem; font-weight: 600; border: 1px solid transparent; }
.inc-meta { font-size: .83rem; color: var(--muted, #475569); margin: 0 0 .55rem; }
.inc-desc { margin: 0; font-size: .92rem; line-height: 1.5; color: var(--text, #0f172a); }
.inc-extra { display: flex; flex-wrap: wrap; gap: .5rem 1.1rem; margin-top: .7rem; padding-top: .65rem; border-top: 1px dashed var(--border, #cbd5e1); font-size: .82rem; color: var(--muted, #475569); }
.inc-empty { padding: 2rem 1rem; text-align: center; border: 1px dashed var(--border, #cbd5e1); border-radius: 12px; color: var(--muted, #64748b); }
body.dark-mode .inc-alert-err, [data-theme="dark"] .inc-alert-err { color: #fecaca; }
</style>

<main class="inc-shell">
    <div class="inc-header">
        <div>
            <h1 class="inc-title">Incidencias de la póliza #<?= (int)$policy ?></h1>
            <p class="inc-subtitle">Bitácora interna de incidentes, reclamos y novedades administrativas vinculadas a la cobertura EBY.</p>
        </div>
        <div class="inc-actions">
            <a class="btn btn-secondary" href="<?= escape(BASE_PATH . '/seguros/adjuntos?id=' . (int)$policy) ?>">Adjuntos</a>
            <a class="btn btn-secondary" href="<?= escape(BASE_PATH . '/seguros') ?>">Volver a seguros</a>
        </div>
    </div>

    <div class="inc-notice" role="note">
        <span><strong>Aviso institucional:</strong> Registrar aquí no presenta una denuncia ante la aseguradora.</span>
    </div>

    <?php if (is_array($policyInfo)): ?>
        <div class="inc-policy-bar" aria-label="Resumen de póliza">
            <div class="inc-policy-item">
                <span class="inc-policy-label">Póliza N.º</span>
                <span class="inc-policy-val"><?= escape((string)$policyInfo['numero_poliza']) ?></span>
            </div>
            <div class="inc-policy-item">
                <span class="inc-policy-label">Aseguradora</span>
                <span class="inc-policy-val"><?= escape((string)$policyInfo['compania_aseguradora']) ?></span>
            </div>
            <div class="inc-policy-item">
                <span class="inc-policy-label">Cobertura</span>
                <span class="inc-policy-val"><?= escape((string)$policyInfo['tipo_cobertura']) ?></span>
            </div>
            <div class="inc-policy-item">
                <span class="inc-policy-label">Vigencia</span>
                <span class="inc-policy-val"><?= escape($fmtDate((string)$policyInfo['fecha_vigencia_desde'])) ?> → <?= escape($fmtDate((string)$policyInfo['fecha_vencimiento'])) ?></span>
            </div>
            <div class="inc-policy-item">
                <span class="inc-policy-label">Estado</span>
                <span class="inc-policy-val"><?= escape((string)$policyInfo['estado_poliza']) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <div class="inc-kpis">
        <div class="inc-kpi">
            <div class="inc-kpi-num"><?= (int)$counts['total'] ?></div>
            <div class="inc-kpi-lbl">Total registradas</div>
        </div>
        <div class="inc-kpi">
            <div class="inc-kpi-num"><?= (int)$counts['incidente'] ?></div>
            <div class="inc-kpi-lbl">Incidentes</div>
        </div>
        <div class="inc-kpi">
            <div class="inc-kpi-num"><?= (int)$counts['reclamo'] ?></div>
            <div class="inc-kpi-lbl">Reclamos</div>
        </div>
        <div class="inc-kpi">
            <div class="inc-kpi-num"><?= (int)$counts['administrativo'] ?></div>
            <div class="inc-kpi-lbl">Administrativos</div>
        </div>
    </div>

    <div class="inc-grid">
        <section class="inc-card" aria-labelledby="inc-form-title">
            <h2 id="inc-form-title">Registrar nueva incidencia</h2>
            <?php if ($error !== ''): ?>
                <p class="inc-alert-err" role="alert"><?= escape($error) ?></p>
            <?php endif; ?>

            <form class="inc-form" method="post" action="<?= escape(BASE_PATH . '/seguros/incidencias?id=' . (int)$policy) ?>">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">

                <div class="inc-field-row">
                    <label class="inc-field">
                        Fecha del hecho
                        <input type="date" name="event_date" required value="<?= escape($input['event_date'] ?? '') ?>">
                    </label>
                    <label class="inc-field">
                        Fecha en que se conoció (opcional)
                        <input type="date" name="known_date" value="<?= escape($input['known_date'] ?? '') ?>">
                    </label>
                </div>

                <label class="inc-field">
                    Tipo
                    <select name="kind" required>
                        <option value="">Seleccionar</option>
                        <?php if (($input['kind'] ?? '') !== '' && !in_array($input['kind'], ['incidente', 'reclamo', 'administrativo'], true)): ?>
                            <option selected value="<?= escape($input['kind']) ?>"><?= escape($input['kind']) ?></option>
                        <?php endif; ?>
                        <?php foreach (['incidente' => 'Incidente', 'reclamo' => 'Reclamo', 'administrativo' => 'Administrativo'] as $value => $label): ?>
                            <option value="<?= escape($value) ?>" <?= ($input['kind'] ?? '') === $value ? 'selected' : '' ?>><?= escape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="inc-field">
                    Asunto
                    <input type="text" name="title" maxlength="150" required placeholder="Ej.: Filtración en techo de sala" value="<?= escape($input['title'] ?? '') ?>">
                </label>

                <label class="inc-field">
                    Relato de los hechos
                    <textarea id="inc-desc-input" name="description" maxlength="4000" required placeholder="Describí lo ocurrido, personas/espacios involucrados y medidas tomadas..."><?= escape($input['description'] ?? '') ?></textarea>
                    <span class="inc-char-hint" id="inc-desc-counter">0 / 4000 caracteres</span>
                </label>

                <div class="inc-field-row">
                    <label class="inc-field">
                        Referencia externa de reclamo (opcional)
                        <input type="text" name="claim_reference" maxlength="100" placeholder="Ej.: SINIESTRO-2026-01" value="<?= escape($input['claim_reference'] ?? '') ?>">
                    </label>
                    <label class="inc-field">
                        Fecha de notificación realizada (opcional)
                        <input type="date" name="notification_date" value="<?= escape($input['notification_date'] ?? '') ?>">
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">Registrar incidencia</button>
            </form>
        </section>

        <section class="inc-card" aria-labelledby="inc-list-title">
            <h2 id="inc-list-title">Incidencias registradas (<?= count($incidents) ?>)</h2>

            <form class="inc-filter-bar" method="get" action="<?= escape(BASE_PATH . '/seguros/incidencias') ?>">
                <input type="hidden" name="id" value="<?= (int)$policy ?>">
                <input type="search" name="q" value="<?= escape($filterQuery) ?>" placeholder="Buscar por asunto, relato o referencia..." aria-label="Buscar incidencias">
                <select name="kind" aria-label="Filtrar por tipo">
                    <option value="">Todos los tipos</option>
                    <?php foreach (['incidente' => 'Incidente', 'reclamo' => 'Reclamo', 'administrativo' => 'Administrativo'] as $v => $lbl): ?>
                        <option value="<?= escape($v) ?>" <?= $filterKind === $v ? 'selected' : '' ?>><?= escape($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                <?php if ($filterKind !== '' || $filterQuery !== ''): ?>
                    <a class="btn btn-secondary" href="<?= escape(BASE_PATH . '/seguros/incidencias?id=' . (int)$policy) ?>">Limpiar</a>
                <?php endif; ?>
            </form>

            <?php if (empty($incidents)): ?>
                <div class="inc-empty">
                    <?php if ($counts['total'] === 0): ?>
                        No hay incidencias registradas para esta póliza todavía.
                    <?php else: ?>
                        No se encontraron incidencias con los filtros aplicados.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="inc-list">
                    <?php foreach ($incidents as $incident): ?>
                        <?php
                        $k = (string)($incident['kind'] ?? 'incidente');
                        $km = $kindMeta[$k] ?? ['label' => $k, 'bg' => 'rgba(100,116,139,.14)', 'fg' => '#334155', 'border' => 'rgba(100,116,139,.35)'];
                        ?>
                        <article class="inc-item">
                            <div class="inc-item-top">
                                <h3 class="inc-item-title"><?= escape($incident['title']) ?></h3>
                                <div class="inc-badges">
                                    <span class="inc-badge" style="background: <?= escape($km['bg']) ?>; color: <?= escape($km['fg']) ?>; border-color: <?= escape($km['border']) ?>;"><?= escape($km['label']) ?></span>
                                    <span class="inc-badge" style="background: rgba(16, 185, 129, 0.12); color: #047857; border-color: rgba(16, 185, 129, 0.35);"><?= escape($incident['status']) ?></span>
                                </div>
                            </div>
                            <p class="inc-meta"><?= escape($incident['event_date']) ?> · <?= escape($incident['kind']) ?> · <?= escape($incident['status']) ?></p>
                            <p class="inc-desc"><?= nl2br(escape($incident['description'])) ?></p>
                            <?php
                            $extras = [];
                            foreach (['known_date' => 'Fecha conocida', 'claim_reference' => 'Referencia externa', 'notification_date' => 'Fecha de notificación'] as $field => $label) {
                                if (($incident[$field] ?? null) !== null && $incident[$field] !== '') {
                                    $extras[] = ['label' => $label, 'value' => (string)$incident[$field]];
                                }
                            }
                            ?>
                            <?php if (!empty($extras)): ?>
                                <div class="inc-extra">
                                    <?php foreach ($extras as $ex): ?>
                                        <span><strong><?= escape($ex['label']) ?>:</strong> <?= escape($ex['value']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <form method="post" action="<?= escape(BASE_PATH . '/seguros/incidencias/estado?id=' . (int)$policy) ?>" style="display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-top: .75rem; padding-top: .65rem; border-top: 1px dashed var(--border, #cbd5e1);">
                                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                                <input type="hidden" name="incident_id" value="<?= (int)$incident['id'] ?>">
                                <label style="font-size: .8rem; font-weight: 600; color: var(--muted, #475569);">Estado:
                                    <select name="status" style="margin-left: .35rem; padding: .3rem .5rem; border-radius: 6px; border: 1px solid var(--border, #cbd5e1); background: var(--surface, #fff); color: var(--text, #0f172a); font-size: .82rem;">
                                        <?php foreach (['Registrada', 'En Seguimiento', 'Resuelta', 'Cerrada'] as $st): ?>
                                            <option value="<?= escape($st) ?>" <?= ($incident['status'] ?? 'Registrada') === $st ? 'selected' : '' ?>><?= escape($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <button type="submit" class="btn btn-secondary" style="margin: 0; padding: .32rem .75rem; font-size: .8rem;">Actualizar estado</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<script>
(function () {
    var ta = document.getElementById('inc-desc-input');
    var counter = document.getElementById('inc-desc-counter');
    if (!ta || !counter) return;
    var update = function () { counter.textContent = ta.value.length + ' / 4000 caracteres'; };
    ta.addEventListener('input', update);
    update();
})();
</script>
<?php if ($hasLayout) { require dirname(__DIR__) . '/layout/footer.php'; } ?>
