document.addEventListener('DOMContentLoaded', function() {
    var __infCfg = JSON.parse((document.getElementById("infants-ui-script") || {}).getAttribute("data-config") || "{}"); var basePath = __infCfg.basePath || "";
    var quickList = __infCfg.quickList || [];

    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };

    var filterForm = document.getElementById('infant-filters');
    if (filterForm) {
        filterForm.querySelectorAll('select').forEach(function(sel) {
            sel.addEventListener('change', function() { filterForm.submit(); });
        });
    }

    if (__infCfg.canManage) {
    var activeSpaces = __infCfg.activeSpaces || [];
    function openInfantState(d) {
        if (!window.SGIELModal) return;
        var reactivate = d.estado === 'Baja Logica';
        var options = activeSpaces.map(function(s) { return '<option value="' + esc(s.id_espacio) + '" data-turno="' + esc(s.turno) + '">' + esc(s.nombre_espacio) + ' (' + esc(s.turno) + ')</option>'; }).join('');
        var body = '<p><strong>' + esc(d.nombre_completo) + '</strong> · DNI ' + esc(d.dni) + ' · ' + esc(d.salita) + '</p>' +
            '<p>La baja es lógica (no destructiva), conforme a la Ley N° 26.529; conserva el historial clínico y libera el cupo de la salita actual.</p>' +
            '<form id="infant-state-form" method="post" action="' + esc(basePath) + '/infantes/baja">' +
            '<input type="hidden" name="csrf" value="' + esc(__infCfg.csrf || "") + '"><input type="hidden" name="individual" value="1"><input type="hidden" name="confirmar" value="1">' +
            '<input type="hidden" name="id_infante" value="' + esc(d.id) + '"><input type="hidden" name="id_matricula" value="' + esc(d.matricula) + '"><input type="hidden" name="accion" value="' + (reactivate ? 'reactivar' : 'baja') + '">' +
            (reactivate ? '<label>Salita destino <select name="id_espacio" id="infant-state-space" required>' + options + '</select></label><label>Turno <select name="turno" required><option value="Manana">Mañana</option><option value="Tarde">Tarde</option></select></label><label>Ciclo <input name="ciclo" type="number" min="1901" max="2155" required value="' + new Date().getFullYear() + '"></label>' : '') +
            '<label>Motivo institucional <input name="motivo" maxlength="255" required placeholder="Egreso / Cambio de domicilio / Solicitud del tutor"></label></form>';
        window.SGIELModal.open({title:'Gestionar Estado / Baja Lógica del Expediente', bodyHtml:body, footerHtml:'<button type="submit" form="infant-state-form" class="btn btn-primary">Confirmar</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close>Cancelar</button>'});
    }
    document.querySelectorAll('.btn-infant-state').forEach(function(btn) { btn.addEventListener('click', function() { try { openInfantState(JSON.parse(btn.getAttribute('data-quick-infant'))); } catch (e) {} }); });
    // 1. Selección múltiple en lote + Modal SGIELModal
    var checkAll = document.getElementById('check-all-infants');
    var batchChecks = document.querySelectorAll('.infant-batch-check:not(:disabled)');
    var batchBar = document.getElementById('infant-batch-bar');
    var countSpan = document.getElementById('infant-batch-count');
    var countBtnSpan = document.getElementById('infant-batch-count-btn');
    var openBatchBtn = document.getElementById('btn-open-infant-batch');
    var clearBatchBtn = document.getElementById('btn-clear-infant-batch');

    function updateInfantBatchBar() {
        var checked = document.querySelectorAll('.infant-batch-check:checked');
        var n = checked.length;
        if (countSpan) countSpan.textContent = n;
        if (countBtnSpan) countBtnSpan.textContent = n;
        if (batchBar) batchBar.style.display = n > 0 ? 'flex' : 'none';
        if (checkAll && batchChecks.length) {
            checkAll.checked = (n > 0 && n === batchChecks.length);
            checkAll.indeterminate = (n > 0 && n < batchChecks.length);
        }
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            batchChecks.forEach(function(chk) { chk.checked = checkAll.checked; });
            updateInfantBatchBar();
        });
    }
    batchChecks.forEach(function(chk) { chk.addEventListener('change', updateInfantBatchBar); });
    if (clearBatchBtn) {
        clearBatchBtn.addEventListener('click', function() {
            batchChecks.forEach(function(chk) { chk.checked = false; });
            if (checkAll) { checkAll.checked = false; checkAll.indeterminate = false; }
            updateInfantBatchBar();
        });
    }

    if (openBatchBtn) {
        openBatchBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var selected = [];
            document.querySelectorAll('.infant-batch-check:checked').forEach(function(chk) {
                selected.push({ val: chk.value, label: chk.getAttribute('data-label') || chk.value });
            });
            if (!selected.length) return;

            var hiddenInputs = selected.map(function(item) {
                return '<input type="hidden" name="miembros[]" value="' + esc(item.val) + '">';
            }).join('');
            var spaceOptions = activeSpaces.map(function(sp) {
                var t = sp.turno === 'Manana' ? 'Mañana' : sp.turno;
                return '<option value="' + esc(sp.id_espacio) + '" data-turno="' + esc(sp.turno) + '">' + esc(sp.nombre_espacio) + ' / ' + esc(t) + ' (disp: ' + esc(sp.cupo_disponible) + ')</option>';
            }).join('');

            var bodyHtml =
                '<form id="infant-modal-batch-form" method="post" action="' + esc(basePath) + '/infantes/lote">' +
                    hiddenInputs +
                    '<input type="hidden" name="csrf" value="' + esc(__infCfg.csrf || "") + '">' +
                    '<div id="infant-batch-error" role="alert" style="display:none;margin-bottom:0.85rem;"></div>' +
                    '<div style="background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;padding:0.75rem 0.95rem;margin-bottom:1rem;font-size:0.85rem;">' +
                        '<strong>Infantes seleccionados (' + selected.length + '):</strong> ' + selected.map(function(s) { return esc(s.label); }).join(', ') +
                    '</div>' +
                    '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0.85rem;">' +
                        '<label style="margin:0;font-weight:700;">Acción en lote' +
                            '<select id="batch-accion" name="accion" class="form-control" required>' +
                                '<option value="trasladar">Trasladar de Salita / Turno</option>' +
                                '<option value="baja">Dar de Baja en Lote</option>' +
                                '<option value="reactivar">Reactivar Matrícula</option>' +
                            '</select>' +
                        '</label>' +
                        '<label id="batch-wrap-espacio" style="margin:0;font-weight:700;">Salita destino' +
                            '<select id="batch-espacio" name="id_espacio" class="form-control"><option value="">Seleccione...</option>' + spaceOptions + '</select>' +
                        '</label>' +
                        '<label id="batch-wrap-turno" style="margin:0;font-weight:700;">Turno destino' +
                            '<select id="batch-turno" name="turno" class="form-control"><option value="Manana">Mañana</option><option value="Tarde">Tarde</option></select>' +
                        '</label>' +
                        '<label id="batch-wrap-ciclo" style="margin:0;font-weight:700;display:none;">Ciclo lectivo (reactivación)' +
                            '<input type="number" name="ciclo" min="1901" max="2155" value="' + (new Date().getFullYear()) + '">' +
                        '</label>' +
                    '</div>' +
                    '<label id="batch-wrap-motivo" style="display:none;margin-top:0.75rem;font-weight:700;">Motivo de baja (obligatorio)' +
                        '<input type="text" name="motivo" maxlength="255" placeholder="Motivo institucional (sin datos clínicos)">' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;margin-top:0.85rem;font-weight:700;color:var(--accent);cursor:pointer;">' +
                        '<input type="checkbox" name="confirmar" value="1" required> Confirmo aplicar la operación al lote seleccionado' +
                    '</label>' +
                '</form>';

            window.SGIELModal.open({
                title: 'Gestión en Lote (' + selected.length + ' infantes)',
                subtitle: 'Traslado de sala/turno, baja o reactivación atómica con auditoría',
                badge: 'Lote',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="infant-modal-batch-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-check"></i> Aplicar Lote</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });

            var accionSel = document.getElementById('batch-accion');
            var espSel = document.getElementById('batch-espacio');
            var turSel = document.getElementById('batch-turno');
            var wrapEsp = document.getElementById('batch-wrap-espacio');
            var wrapTur = document.getElementById('batch-wrap-turno');
            var wrapCic = document.getElementById('batch-wrap-ciclo');
            var wrapMot = document.getElementById('batch-wrap-motivo');

            function syncBatchFields() {
                var act = accionSel ? accionSel.value : 'trasladar';
                var isBaja = act === 'baja';
                var isReact = act === 'reactivar';
                if (wrapEsp) wrapEsp.style.display = isBaja ? 'none' : '';
                if (wrapTur) wrapTur.style.display = isBaja ? 'none' : '';
                if (wrapCic) wrapCic.style.display = isReact ? '' : 'none';
                if (wrapMot) wrapMot.style.display = isBaja ? 'block' : 'none';
                if (espSel) espSel.disabled = isBaja;
                if (turSel) turSel.disabled = isBaja;
                var motInput = wrapMot ? wrapMot.querySelector('input, textarea') : null;
                if (motInput) { motInput.disabled = !isBaja; motInput.required = isBaja; }
            }
            if (accionSel) accionSel.addEventListener('change', syncBatchFields);
            if (espSel && turSel) {
                espSel.addEventListener('change', function() {
                    var opt = espSel.options[espSel.selectedIndex];
                    var t = opt ? opt.getAttribute('data-turno') : '';
                    if (t) turSel.value = t;
                });
            }
            syncBatchFields();

            var bForm = document.getElementById('infant-modal-batch-form');
            if (bForm) {
                bForm.addEventListener('submit', function(ev) {
                    var errBox = document.getElementById('infant-batch-error');
                    if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }
                    new FormData(document.getElementById('infant-filters')).forEach(function(value, key) {
                        if (['dni', 'nombre', 'dni_tutor', 'apellido_tutor', 'id_espacio', 'turno', 'estado'].indexOf(key) === -1) return;
                        var input = document.createElement('input');
                        input.type = 'hidden'; input.name = 'return_filters[' + key + ']'; input.value = value;
                        bForm.appendChild(input);
                    });
                });
            }
        });
    }
    }

    // 2. Buscador rápido de Ficha Médica (contexto=medica)
    var quickMedBtn = document.getElementById('btn-quick-medical-jump');
    if (quickMedBtn) {
        quickMedBtn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var renderRows = function(q) {
                var term = (q || '').trim().toLowerCase();
                var matches = quickList.filter(function(item) {
                    return !term || item.nombre.toLowerCase().indexOf(term) !== -1 || item.dni.indexOf(term) !== -1;
                }).slice(0, 12);
                if (!matches.length) return '<p class="text-muted" style="margin:0.5rem 0;">Sin coincidencias en la página actual.</p>';
                return matches.map(function(item) {
                    return '<a href="' + esc(basePath) + '/infantes/medica/' + esc(item.id) + '" style="display:flex;justify-content:space-between;align-items:center;padding:0.6rem 0.85rem;border:1px solid var(--border);border-radius:10px;text-decoration:none;color:var(--text);background:var(--surface-alt);margin-bottom:0.45rem;">' +
                        '<span><strong>' + esc(item.nombre) + '</strong> <small class="text-muted">(DNI ' + esc(item.dni) + ' · ' + esc(item.salita) + ')</small></span>' +
                        '<span class="badge" style="background:#117A65;color:#fff;">Abrir Ficha →</span>' +
                    '</a>';
                }).join('');
            };

            window.SGIELModal.open({
                title: 'Buscador Rápido de Ficha Médica',
                subtitle: 'Salto directo al expediente clínico del infante (Ley N° 25.326)',
                badge: 'Salud 3FN',
                size: 'md',
                bodyHtml: '<input type="text" id="quick-med-search-input" placeholder="Escribí DNI o apellido del infante..." autocomplete="off"><div id="quick-med-results">' + renderRows('') + '</div>',
                footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
            });
            var inp = document.getElementById('quick-med-search-input');
            var resBox = document.getElementById('quick-med-results');
            if (inp && resBox) {
                inp.focus();
                inp.addEventListener('input', function() { resBox.innerHTML = renderRows(inp.value); });
            }
        });
    }

    // 3. Ficha rápida modal
    document.querySelectorAll('.btn-infant-quick').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!window.SGIELModal) return;
            var d;
            try { d = JSON.parse(btn.getAttribute('data-quick-infant') || '{}'); } catch (e) { return; }
            var prev = d.preventivo || {};
            var alergias = Array.isArray(prev.alergias_activas) ? prev.alergias_activas : [];
            var alergiaHtml = alergias.length
                ? '<ul style="margin: 0.35rem 0 0; padding-left: 1.15rem; font-size: 0.86rem;">' + alergias.map(function(a) {
                    return '<li><strong>' + esc(a.alergeno) + '</strong> (' + esc(a.severidad) + ') &mdash; Menú sustituto: ' + esc(a.menu_sustituto) + '</li>';
                }).join('') + '</ul>'
                : '<span style="color: var(--text-muted); font-size: 0.86rem;">Sin alergias alimentarias activas registradas.</span>';
            var waBtn = d.tutor_wa
                ? '<a href="' + esc(d.tutor_wa) + '" target="_blank" rel="noopener noreferrer" class="btn" style="margin:0;background: #25D366; color: #ffffff; padding: 0.3rem 0.7rem; border-radius: 8px; font-size: 0.8rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;"><i class="fa-brands fa-whatsapp"></i> ' + esc(d.tutor_telefono) + '</a>'
                : (d.tutor_telefono ? esc(d.tutor_telefono) : '<span style="color: var(--text-muted);">No registrado</span>');
            var bodyHtml =
                '<div class="audit-modal-summary">' +
                    '<div><div class="audit-modal-kv__label">DNI Infante</div><div class="audit-modal-kv__value" style="font-family: monospace;">' + esc(d.dni) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Edad Calculada</div><div class="audit-modal-kv__value">' + esc(d.edad) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Salita / Turno</div><div class="audit-modal-kv__value">' + esc(d.salita) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Estado Expediente</div><div class="audit-modal-kv__value"><span class="badge">' + esc(d.estado) + '</span></div></div>' +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-user-check mr-1"></i> Tutor Responsable</div>' +
                '<div class="audit-modal-summary" style="margin-bottom: 1rem;">' +
                    '<div><div class="audit-modal-kv__label">Nombre y Apellido</div><div class="audit-modal-kv__value">' + esc(d.tutor_nombre) + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Parentesco</div><div class="audit-modal-kv__value">' + (d.tutor_parentesco ? esc(d.tutor_parentesco) : 'No especificado') + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">Domicilio / Barrio</div><div class="audit-modal-kv__value">' + (d.tutor_domicilio ? esc(d.tutor_domicilio) : 'No registrado') + '</div></div>' +
                    '<div><div class="audit-modal-kv__label">WhatsApp</div><div class="audit-modal-kv__value">' + waBtn + '</div></div>' +
                    (d.is_admin ? '<div><div class="audit-modal-kv__label">Correo Electrónico</div><div class="audit-modal-kv__value">' + (d.tutor_email ? esc(d.tutor_email) : '<span style="color: var(--text-muted);">No registrado</span>') + '</div></div>' : '') +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-heart-pulse mr-1"></i> Resumen Preventivo Seguro (Ley N° 25.326)</div>' +
                '<div style="padding: 0.75rem 0.9rem; border-radius: 10px; background: var(--surface-alt); border: 1px solid var(--border); display: flex; flex-direction: column; gap: 0.5rem;">' +
                    '<div><strong>Vacunación:</strong> ' + esc(prev.vacunas_estado || 'Sin registros') + '</div>' +
                    '<div><strong>Apto Físico:</strong> ' + esc(prev.apto_estado || 'Sin registrar') + '</div>' +
                    '<div><strong>Cardiograma (ECG):</strong> ' + esc(prev.cardio_estado || 'Sin registrar') + '</div>' +
                    '<div><strong>Alergias alimentarias activas:</strong> ' + alergiaHtml + '</div>' +
                '</div>' +
                '<div class="audit-compliance-seal" style="margin-top:0.75rem;"><i class="fa-solid fa-shield-halved mr-1"></i> Diagnósticos e historial clínico confidencial resguardados conforme Ley N° 25.326.</div>';
            var adminLinks = d.is_admin
                ? '<a href="' + esc(d.edit_url) + '" class="btn btn-secondary" style="margin:0;text-decoration:none;"><i class="fa-solid fa-pen-to-square"></i> Editar</a>' +
                  '<a href="' + esc(d.matricular_url) + '" class="btn btn-secondary" style="margin:0;text-decoration:none;"><i class="fa-solid fa-graduation-cap"></i> Matricular</a>' +
                  (d.tutor_id ? '<button type="button" id="infant-quick-email" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-envelope"></i> Enviar correo</button>' : '') +
                  '<button type="button" id="infant-quick-state" class="btn btn-secondary">' + (d.estado === 'Baja Logica' ? 'Reactivar' : 'Baja Lógica') + '</button>'
                : '';
            var secondaryHealthLink = d.is_admin
                ? '<a href="' + esc(d.medica_url) + '" class="btn btn-secondary" style="margin:0;text-decoration: none;"><i class="fa-solid fa-notes-medical mr-1"></i> Ficha Médica</a>'
                : '<a href="' + esc(d.prevencion_url) + '" class="btn btn-secondary" style="margin:0;text-decoration: none;"><i class="fa-solid fa-heart-pulse mr-1"></i> Salud Preventiva</a>';
            var footerHtml =
                '<a href="' + esc(d.legajo_url) + '" class="btn btn-primary" style="margin:0;background-color: #4A235A; color: #fff; text-decoration: none;"><i class="fa-solid fa-folder-open mr-1"></i> Abrir Legajo</a>' +
                secondaryHealthLink +
                adminLinks +
                '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>';
            window.SGIELModal.open({
                title: d.nombre_completo,
                subtitle: 'Ficha preventiva · Padrón de Infantes',
                badge: d.estado,
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: footerHtml
            });
            if (__infCfg.canManage) {
            var stateButton = document.getElementById('infant-quick-state');
            if (stateButton) stateButton.addEventListener('click', function() { openInfantState(d); });
            var emailButton = document.getElementById('infant-quick-email');
            if (emailButton) emailButton.addEventListener('click', function() {
                if (!window.SgielUI || !window.SgielUI.openTutorEmailModal) return;
                window.SgielUI.openTutorEmailModal({
                    formId: 'infant-modal-tutor-email-form',
                    actionUrl: basePath + '/tutores/notificar-correo',
                    csrf: __infCfg.csrf || "",
                    idTutor: d.tutor_id,
                    idInfante: d.id,
                    returnTo: '/infantes',
                    tutorName: d.tutor_nombre,
                    tutorEmail: d.tutor_email || '',
                    defaultSubject: 'Comunicación institucional — ' + d.nombre_completo,
                    badge: 'Correo SMTP',
                    rows: 5
                });
            });
            }
        });
    });
});
