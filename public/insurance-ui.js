document.addEventListener('DOMContentLoaded', function() {
    var __insCfg = JSON.parse((document.getElementById("ins-ui-script") || {}).getAttribute("data-config") || "{}"); var basePath = __insCfg.basePath || "";
    var csrfVal = __insCfg.csrfVal || "";
    var coverages = __insCfg.coverages || [];
    var allPoliciesData = __insCfg.allPoliciesData || [];

    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };
    function covLabel(c) {
        return c === 'Edilicio EBY' ? 'Edificio EBY' : c;
    }

    // Selector rápido de póliza en buscador
    var quickJump = document.getElementById('insurance-quick-jump');
    var qInput = document.getElementById('insurance-q-input');
    var filterForm = document.getElementById('insurance-filter-form');
    if (quickJump && qInput && filterForm) {
        quickJump.addEventListener('change', function() {
            qInput.value = quickJump.value;
            filterForm.submit();
        });
    }

    function openCreateModal(presetCoverage) {
        var createTpl = document.getElementById('insurance-create-tpl');
        if (!window.SGIELModal || !createTpl) return;
        window.SGIELModal.open({
            title: 'Registrar Nueva Póliza Oficial',
            subtitle: 'Alta de cobertura institucional · Convenio EBY',
            badge: 'Nueva Póliza',
            size: 'lg',
            bodyHtml: createTpl.innerHTML,
            footerHtml: '<button type="submit" form="modal-insurance-create-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-shield-halved"></i> Registrar Póliza Oficial</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
        if (presetCoverage) {
            var sel = document.querySelector('#modal-insurance-create-form select[name="tipo_cobertura"]');
            if (sel) sel.value = presetCoverage;
        }
    }

    var createBtn = document.getElementById('btn-open-insurance-create');
    if (createBtn) {
        createBtn.addEventListener('click', function() { openCreateModal(''); });
    }
    document.querySelectorAll('.btn-quick-create-cov').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openCreateModal(btn.getAttribute('data-coverage') || '');
        });
    });

    function openEditOrRenewModal(p, action) {
        if (!window.SGIELModal || !p || !p.revision) return false;
        var isRenew = action === 'renovar';
        var covOptions = coverages.map(function(c) {
            return '<option value="' + esc(c) + '"' + (p.cobertura === c ? ' selected' : '') + '>' + esc(covLabel(c)) + '</option>';
        }).join('');
        var hintBox = isRenew
            ? '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid var(--primary);border-radius:10px;padding:0.8rem 1rem;margin-bottom:0.9rem;font-size:0.86rem;">Ingresá las nuevas fechas de la póliza renovada: la fecha de vencimiento debe ser posterior a <strong>' + esc(p.vencimiento_ar || p.vencimiento) + '</strong>. Al guardar, el estado pasará a <strong>Vigente</strong>.</div>'
            : '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid var(--accent);border-radius:10px;padding:0.8rem 1rem;margin-bottom:0.9rem;font-size:0.86rem;">Corregí aseguradora, tipo de cobertura o fechas del contrato. El número de póliza es inmutable y se guardará una versión histórica previa.</div>';

        var bodyHtml =
            hintBox +
            '<form id="modal-insurance-change-form" method="post" action="' + esc(basePath) + '/seguros/editar">' +
                '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                '<input type="hidden" name="accion" value="' + esc(action) + '">' +
                '<input type="hidden" name="revision" value="' + esc(p.revision) + '">' +
                '<div class="sgiel-settings-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.85rem;">' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Número de Póliza <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Identificador único del contrato; no puede cambiarse en actualizaciones ni renovaciones.</span></span></span>' +
                        '<input type="text" name="numero_poliza" value="' + esc(p.numero) + '" readonly style="margin-top:0.3rem;background:var(--surface-alt);color:var(--text-muted);cursor:not-allowed;">' +
                    '</label>' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Compañía Aseguradora <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Razón social de la compañía emisora de la póliza.</span></span></span>' +
                        '<input type="text" name="compania_aseguradora" maxlength="100" value="' + esc(p.compania) + '" required style="margin-top:0.3rem;">' +
                    '</label>' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Tipo de Cobertura <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Cobertura institucional EBY correspondiente al contrato.</span></span></span>' +
                        '<select name="tipo_cobertura" class="form-control" required style="margin-top:0.3rem;">' + covOptions + '</select>' +
                    '</label>' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Vigencia Desde <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">Fecha de inicio del período de cobertura.</span></span></span>' +
                        '<input type="date" name="fecha_vigencia_desde" value="' + esc(p.desde) + '" required style="margin-top:0.3rem;">' +
                    '</label>' +
                    '<label style="margin:0;font-weight:700;font-size:0.88rem;">' +
                        '<span style="display:inline-flex;align-items:center;">Fecha Vencimiento <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0"></i><span class="sgiel-tooltip-content">' + (isRenew ? 'Debe ser posterior al vencimiento actual (' + esc(p.vencimiento_ar || p.vencimiento) + ').' : 'Fecha de finalización del contrato vigente.') + '</span></span></span>' +
                        '<input type="date" name="fecha_vencimiento" value="' + esc(p.vencimiento) + '" required style="margin-top:0.3rem;">' +
                    '</label>' +
                '</div>' +
            '</form>';

        window.SGIELModal.open({
            title: (isRenew ? 'Renovar Póliza — ' : 'Actualizar Póliza — ') + p.numero,
            subtitle: 'Se guardará automáticamente una copia histórica antes de aplicar el cambio',
            badge: isRenew ? 'Renovación' : 'Actualización',
            size: 'lg',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="submit" form="modal-insurance-change-form" class="btn ' + (isRenew ? 'btn-accent' : 'btn-primary') + '" style="margin:0;background:' + (isRenew ? '#4A235A' : '#1E4D2B') + ';color:#fff;"><i class="fa-solid ' + (isRenew ? 'fa-arrows-rotate' : 'fa-floppy-disk') + '"></i> ' + (isRenew ? 'Confirmar Renovación' : 'Guardar Actualización') + '</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
        return true;
    }

    function renderVersionTimelineHtml(versions) {
        var fields = [
            ['compania_aseguradora', 'Compañía'],
            ['tipo_cobertura', 'Cobertura'],
            ['fecha_vigencia_desde', 'Desde'],
            ['fecha_vencimiento', 'Vencimiento'],
            ['estado_poliza', 'Estado']
        ];
        if (!versions || !versions.length) {
            return '<div style="padding: 0.9rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border); color: var(--text-muted); font-size: 0.9rem;">Esta póliza todavía conserva su carga inicial y no tiene renovaciones ni ediciones registradas.</div>';
        }
        return versions.map(function(v) {
            var rows = fields.map(function(f) {
                var k = f[0], lbl = f[1];
                var a = (v.antes && v.antes[k]) ? v.antes[k] : '';
                var b = (v.despues && v.despues[k]) ? v.despues[k] : '';
                var changed = a !== b;
                return '<tr' + (changed ? ' style="background: rgba(30,77,43,0.06);"' : '') + '><th style="text-align: left; padding: 0.35rem 0.5rem; font-size: 0.8rem;">' + esc(lbl) + '</th>' +
                    '<td style="padding: 0.35rem 0.5rem; font-size: 0.8rem;">' + esc(a) + '</td>' +
                    '<td style="padding: 0.35rem 0.5rem; font-size: 0.8rem; font-weight: ' + (changed ? '800' : '500') + ';">' + esc(b) + '</td></tr>';
            }).join('');
            return '<section style="border: 1px solid var(--border); background: var(--surface-alt); border-radius: 10px; padding: 0.85rem; margin-bottom: 0.85rem;">' +
                '<div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.5rem;">' +
                    '<strong>Versión ' + esc(v.version) + ' &mdash; ' + esc(v.operacion) + '</strong>' +
                    '<span style="font-size: 0.78rem; color: var(--text-muted);">' + esc(v.capturado_en) + ' · Usuario: ' + esc(v.usuario) + ' (' + esc(v.origen) + ')</span>' +
                '</div>' +
                '<div style="overflow-x: auto;"><table style="width: 100%; border-collapse: collapse;">' +
                    '<thead><tr><th style="text-align:left; padding: 0.3rem 0.5rem; font-size:0.75rem;">Campo</th><th style="text-align:left; padding: 0.3rem 0.5rem; font-size:0.75rem;">Antes</th><th style="text-align:left; padding: 0.3rem 0.5rem; font-size:0.75rem;">Después</th></tr></thead>' +
                    '<tbody>' + rows + '</tbody></table></div></section>';
        }).join('');
    }

    function openPolicyHistoryModal(p) {
        if (!window.SGIELModal || !p) return;
        var versions = Array.isArray(p.versions) ? p.versions : [];
        var bodyHtml = '' +
            '<p style="margin: 0 0 0.85rem; font-size: 0.85rem; color: var(--text-muted);">Registro inmutable de todas las <strong>renovaciones y actualizaciones</strong> realizadas sobre esta póliza.</p>' +
            '<div class="audit-modal-summary">' +
                '<div><div class="audit-modal-kv__label">Nº de Póliza</div><div class="audit-modal-kv__value">' + esc(p.numero) + '</div></div>' +
                '<div><div class="audit-modal-kv__label">Aseguradora Actual</div><div class="audit-modal-kv__value">' + esc(p.compania) + '</div></div>' +
                '<div><div class="audit-modal-kv__label">Vigencia Actual</div><div class="audit-modal-kv__value">' + esc(p.desde_ar || p.desde) + ' al ' + esc(p.vencimiento_ar || p.vencimiento) + '</div></div>' +
                '<div><div class="audit-modal-kv__label">Estado</div><div class="audit-modal-kv__value">' + esc(p.estado) + '</div></div>' +
            '</div>' +
            '<div class="audit-modal-section-title"><i class="fa-solid fa-clock-rotate-left mr-1"></i> Cambios y Renovaciones Guardadas</div>' +
            renderVersionTimelineHtml(versions);

        var footerHtml = '' +
            '<button type="button" id="modal-hist-renew" class="btn btn-accent" style="margin:0;background-color: #4A235A; color: #fff;"><i class="fa-solid fa-arrows-rotate mr-1"></i> Renovar Póliza</button>' +
            '<button type="button" id="modal-hist-edit" class="btn btn-secondary" style="margin:0;">Actualizar Datos</button>' +
            '<button type="button" class="btn btn-secondary" data-sgiel-modal-close data-modal-close style="margin:0;">Cerrar</button>';

        window.SGIELModal.open({
            title: 'Historial de Cambios — Póliza ' + p.numero,
            subtitle: 'Control de Cobertura Institucional (Convenio EBY)',
            badge: p.estado,
            size: 'lg',
            bodyHtml: bodyHtml,
            footerHtml: footerHtml
        });

        var histRenew = document.getElementById('modal-hist-renew');
        if (histRenew) histRenew.addEventListener('click', function() { openEditOrRenewModal(p, 'renovar'); });
        var histEdit = document.getElementById('modal-hist-edit');
        if (histEdit) histEdit.addEventListener('click', function() { openEditOrRenewModal(p, 'actualizar'); });
    }

    // Botón superior "Historial de cambios": permite elegir rápidamente cualquier póliza
    var globalHistBtn = document.getElementById('btn-open-insurance-global-history');
    if (globalHistBtn) {
        globalHistBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            if (!allPoliciesData.length) {
                window.SGIELModal.open({
                    title: 'Historial de Cambios de Pólizas',
                    subtitle: 'Registro de renovaciones y modificaciones',
                    bodyHtml: '<p style="margin:0;color:var(--text-muted);">Todavía no hay pólizas registradas en el sistema.</p>',
                    footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
                });
                return;
            }
            var optionsHtml = allPoliciesData.map(function(p, idx) {
                var cnt = Array.isArray(p.versions) ? p.versions.length : 0;
                return '<option value="' + idx + '">' + esc(p.numero + ' — ' + p.compania + ' (' + covLabel(p.cobertura) + ') · ' + cnt + ' cambio(s)') + '</option>';
            }).join('');

            var bodyHtml =
                '<p style="margin:0 0 0.8rem;font-size:0.86rem;color:var(--text-muted);">Elegí una póliza para ver su historial completo de renovaciones y ediciones (qué cambió, quién lo hizo y cuándo):</p>' +
                '<select id="global-history-policy-select" class="form-control" style="margin-bottom:1rem;width:100%;">' + optionsHtml + '</select>' +
                '<div id="global-history-policy-body"></div>';

            window.SGIELModal.open({
                title: 'Historial de Cambios y Renovaciones',
                subtitle: 'Auditoría inmutable de pólizas EBY',
                badge: allPoliciesData.length + ' póliza(s)',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="button" id="global-hist-renew" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-arrows-rotate"></i> Renovar seleccionada</button><button type="button" id="global-hist-edit" class="btn btn-secondary" style="margin:0;">Actualizar seleccionada</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
            });

            var sel = document.getElementById('global-history-policy-select');
            var body = document.getElementById('global-history-policy-body');
            function renderSelected() {
                var p = allPoliciesData[Number(sel.value)] || allPoliciesData[0];
                body.innerHTML =
                    '<div class="audit-modal-summary">' +
                        '<div><div class="audit-modal-kv__label">Nº de Póliza</div><div class="audit-modal-kv__value">' + esc(p.numero) + '</div></div>' +
                        '<div><div class="audit-modal-kv__label">Aseguradora</div><div class="audit-modal-kv__value">' + esc(p.compania) + '</div></div>' +
                        '<div><div class="audit-modal-kv__label">Vigencia</div><div class="audit-modal-kv__value">' + esc(p.desde_ar || p.desde) + ' al ' + esc(p.vencimiento_ar || p.vencimiento) + '</div></div>' +
                        '<div><div class="audit-modal-kv__label">Estado</div><div class="audit-modal-kv__value">' + esc(p.estado) + '</div></div>' +
                    '</div>' + renderVersionTimelineHtml(p.versions || []);
            }
            if (sel && body) {
                renderSelected();
                sel.addEventListener('change', renderSelected);
                var gRenew = document.getElementById('global-hist-renew');
                if (gRenew) gRenew.addEventListener('click', function() {
                    openEditOrRenewModal(allPoliciesData[Number(sel.value)] || allPoliciesData[0], 'renovar');
                });
                var gEdit = document.getElementById('global-hist-edit');
                if (gEdit) gEdit.addEventListener('click', function() {
                    openEditOrRenewModal(allPoliciesData[Number(sel.value)] || allPoliciesData[0], 'actualizar');
                });
            }
        });
    }

    document.querySelectorAll('.btn-policy-edit, .btn-policy-renew, .btn-card-edit, .btn-card-renew').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            var p;
            try { p = JSON.parse(link.getAttribute('data-policy-history') || '{}'); } catch (err) { return; }
            var action = link.getAttribute('data-policy-action') || 'actualizar';
            if (openEditOrRenewModal(p, action)) {
                e.preventDefault();
            }
        });
    });

    document.querySelectorAll('.btn-policy-versions, .btn-card-versions').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var p;
            try { p = JSON.parse(btn.getAttribute('data-policy-history') || '{}'); } catch (e) { return; }
            openPolicyHistoryModal(p);
        });
    });

    document.querySelectorAll('.btn-policy-manage').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var p;
            try { p = JSON.parse(btn.getAttribute('data-policy-history') || '{}'); } catch (e) { return; }
            var cnt = Array.isArray(p.versions) ? p.versions.length : 0;
            var bodyHtml =
                '<div class="audit-modal-summary">' +
                    '<div><div class="audit-modal-kv__label">Nº de Póliza</div><div class="audit-modal-kv__value">' + esc(p.numero) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Aseguradora</div><div class="audit-modal-kv__value">' + esc(p.compania) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Vigencia</div><div class="audit-modal-kv__value">' + esc(p.desde_ar || p.desde) + ' al ' + esc(p.vencimiento_ar || p.vencimiento) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Estado</div><div class="audit-modal-kv__value">' + esc(p.estado) + '</div></div>' +
                '</div>' +
                '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:0.65rem;margin-top:0.85rem;">' +
                    '<button type="button" id="manage-edit-btn" class="btn btn-secondary" style="margin:0;justify-content:center;min-height:42px;"><i class="fa-solid fa-pen-to-square"></i> Editar póliza</button>' +
                    '<a href="' + esc(p.adjuntos_url || '#') + '" class="btn btn-secondary" style="margin:0;justify-content:center;min-height:42px;text-decoration:none;"><i class="fa-solid fa-paperclip"></i> Adjuntos</a>' +
                    '<a href="' + esc(p.incidencias_url || '#') + '" class="btn btn-secondary" style="margin:0;justify-content:center;min-height:42px;text-decoration:none;"><i class="fa-solid fa-triangle-exclamation"></i> Incidencias</a>' +
                    '<button type="button" id="manage-hist-btn" class="btn btn-secondary" style="margin:0;justify-content:center;min-height:42px;"><i class="fa-solid fa-clock-rotate-left"></i> Historial (' + cnt + ')</button>' +
                '</div>';
            window.SGIELModal.open({
                title: 'Gestionar Póliza — ' + p.numero,
                subtitle: esc(covLabel(p.cobertura)) + ' · ' + esc(p.compania),
                badge: p.estado,
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml:
                    '<button type="button" id="manage-renew-btn" class="btn btn-accent" style="margin:0;background:var(--brand-purple);color:#fff;"><i class="fa-solid fa-arrows-rotate"></i> Renovar Póliza</button>' +
                    '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
            });
            var mEdit = document.getElementById('manage-edit-btn');
            if (mEdit) mEdit.addEventListener('click', function() { openEditOrRenewModal(p, 'actualizar'); });
            var mHist = document.getElementById('manage-hist-btn');
            if (mHist) mHist.addEventListener('click', function() { openPolicyHistoryModal(p); });
            var mRenew = document.getElementById('manage-renew-btn');
            if (mRenew) mRenew.addEventListener('click', function() { openEditOrRenewModal(p, 'renovar'); });
        });
    });
});
