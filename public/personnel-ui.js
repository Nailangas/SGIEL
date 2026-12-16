document.addEventListener('DOMContentLoaded', function() {
    var __perCfg = JSON.parse((document.getElementById("personnel-ui-script") || {}).getAttribute("data-config") || "{}"); var basePath = __perCfg.basePath || "";
    var roles = __perCfg.roles || [];
    var selectAll = document.getElementById('check-all-personnel');
    var rowChecks = document.querySelectorAll('.personnel-select-check');
    var batchBar = document.getElementById('personnel-batch-bar');
    var countSpan = document.getElementById('selected-personnel-count');
    var clearBtn = document.getElementById('btn-clear-selection');
    var copyDniBtn = document.getElementById('btn-copy-selected-dnis');

    var csrfVal = __perCfg.csrfVal || "";
    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };

    function updateBatchBar() {
        var checked = document.querySelectorAll('.personnel-select-check:checked');
        var count = checked.length;
        if (countSpan) countSpan.textContent = count;
        if (batchBar) batchBar.style.display = count > 0 ? 'flex' : 'none';
        if (selectAll) {
            selectAll.checked = (count > 0 && count === rowChecks.length);
            selectAll.indeterminate = (count > 0 && count < rowChecks.length);
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            rowChecks.forEach(function(chk) {
                var tr = chk.closest('tr');
                if (tr && tr.style.display !== 'none') chk.checked = selectAll.checked;
            });
            updateBatchBar();
        });
    }
    rowChecks.forEach(function(chk) { chk.addEventListener('change', updateBatchBar); });
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            rowChecks.forEach(function(chk) { chk.checked = false; });
            if (selectAll) { selectAll.checked = false; selectAll.indeterminate = false; }
            updateBatchBar();
        });
    }
    if (copyDniBtn) {
        copyDniBtn.addEventListener('click', function() {
            var dnis = [];
            document.querySelectorAll('.personnel-select-check:checked').forEach(function(chk) {
                if (chk.dataset.dni) dnis.push(chk.dataset.dni);
            });
            if (dnis.length > 0 && window.SgielUI && window.SgielUI.copyText) {
                window.SgielUI.copyText(dnis.join(', '), function() {
                    if (typeof window.showToast === 'function') window.showToast(dnis.length + ' DNIs copiados al portapapeles.', 'success');
                });
            }
        });
    }

    function openPinModal(p) {
        var bodyHtml =
            '<form id="modal-pin-form" method="post" action="' + esc(basePath) + '/personal/pin">' +
                '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                '<div style="background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;padding:0.9rem 1rem;margin-bottom:1rem;">' +
                    '<div style="font-weight:700;margin-bottom:0.6rem;">Modalidad de asignación de PIN:</div>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;margin:0.35rem 0;cursor:pointer;"><input type="radio" name="modo" value="generar" checked> Generar PIN aleatorio de 4 dígitos</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;margin:0.35rem 0;cursor:pointer;"><input type="radio" name="modo" value="ingresar"> Ingresar PIN manual</label>' +
                '</div>' +
                '<label style="font-weight:600;">PIN manual (4 dígitos, solo si elige ingreso manual):' +
                    '<input type="text" id="modal-pin-input" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" placeholder="••••" disabled>' +
                '</label>' +
                '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:var(--accent);cursor:pointer;">' +
                    '<input type="checkbox" name="confirmar" value="1" required> Confirmo la regeneración del PIN de fichaje' +
                '</label>' +
            '</form>';
        window.SGIELModal.open({
            title: 'Regenerar PIN — ' + p.nombre_completo,
            subtitle: 'Credenciales de terminal quiosco',
            badge: 'Seguridad',
            size: 'md',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="submit" form="modal-pin-form" class="btn btn-accent" style="margin:0;"><i class="fa-solid fa-key mr-1"></i> Confirmar Regeneración</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
        var pinInp = document.getElementById('modal-pin-input');
        document.querySelectorAll('#modal-pin-form input[name="modo"]').forEach(function(rad) {
            rad.addEventListener('change', function() {
                var manual = rad.value === 'ingresar' && rad.checked;
                if (pinInp) {
                    pinInp.disabled = !manual;
                    pinInp.required = manual;
                    if (!manual) pinInp.value = '';
                }
            });
        });
    }

    document.querySelectorAll('.btn-personnel-ficha').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var p;
            try { p = JSON.parse(btn.getAttribute('data-personnel-payload') || '{}'); } catch (e) { return; }
            var waHtml = p.wa_url
                ? '<a href="' + esc(p.wa_url) + '" target="_blank" rel="noopener noreferrer" style="color:var(--success);font-weight:700;text-decoration:none;"><i class="fa-brands fa-whatsapp"></i> ' + esc(p.telefono) + '</a>'
                : (p.telefono ? esc(p.telefono) : '<span class="text-muted">No registrado</span>');
            var webAccountHtml = p.web_eligible
                ? ((p.web_username ? '<span style="font-weight:700;">@' + esc(p.web_username) + '</span> ' : '') +
                    '<span class="badge ' + esc(p.web_username ? (p.web_status_badge || 'badge-secondary') : 'badge-warning') + '" style="margin-top:0.15rem;">' + esc(p.web_username ? (p.web_status_label || 'Cuenta activa') : 'FALTAN DATOS · Sin cuenta web') + '</span>')
                : '<span class="text-muted">No requiere cuenta web</span>';
            var bodyHtml =
                '<div class="audit-modal-summary">' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">DNI</span><span class="audit-modal-kv__value audit-modal-kv__value--mono">' + esc(p.dni) + '</span></div>' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Función Operativa</span><span class="audit-modal-kv__value">' + esc(p.rol) + '</span></div>' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Estado</span><span class="audit-modal-kv__value"><span class="badge ' + (p.activo ? 'badge-success' : 'badge-danger') + '">' + esc(p.estado) + '</span></span></div>' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Correo electrónico</span><span class="audit-modal-kv__value">' + (p.email ? esc(p.email) : '<em class="text-muted">No registrado</em>') + '</span></div>' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">WhatsApp</span><span class="audit-modal-kv__value">' + waHtml + '</span></div>' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Valor Hora</span><span class="audit-modal-kv__value">' + (p.valor_hora ? '$ ' + esc(p.valor_hora) : 'No definido') + '</span></div>' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Fecha de nacimiento</span><span class="audit-modal-kv__value">' + esc(p.fecha_nacimiento_ar || 'No registrada') + '</span></div>' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Fecha de ingreso</span><span class="audit-modal-kv__value">' + esc(p.fecha_ingreso_ar || 'No registrada') + '</span></div>' +
                    '<div class="audit-modal-kv"><span class="audit-modal-kv__label">Cuenta Web</span><span class="audit-modal-kv__value">' + webAccountHtml + '</span></div>' +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-regular fa-calendar-check"></i> Disponibilidad Semanal</div>' +
                '<div style="padding:0.7rem 0.9rem;border-radius:10px;background:var(--surface-alt);border:1px solid var(--border);margin-bottom:0.9rem;">' +
                    p.availability_html +
                '</div>' +
                '<div class="audit-modal-section-title"><i class="fa-solid fa-chalkboard-user"></i> Sala / Turno Asignado Hoy</div>' +
                '<div style="padding:0.7rem 0.9rem;border-radius:10px;background:var(--surface-alt);border:1px solid var(--border);">' +
                    (p.asignaciones ? esc(p.asignaciones) : '<em class="text-muted">Sin asignación activa para hoy</em>') +
                '</div>';

            var footerButtons = '';
            footerButtons += '<a href="' + esc(basePath) + '/personal/ficha-pdf?id=' + encodeURIComponent(p.id) + '" data-pdf-modal data-pdf-title="Ficha Individual — ' + esc(p.nombre_completo) + '" data-pdf-scope="Ficha oficial completada con los datos registrados del colaborador." class="btn btn-pdf" style="margin:0;"><i class="fa-solid fa-file-pdf"></i> Ficha PDF</a>';
            if (p.activo) {
                footerButtons += '<a class="btn btn-secondary" href="' + esc(basePath) + '/personal/editar?id=' + encodeURIComponent(p.id) + '">Editar datos</a>';
                footerButtons += '<button type="button" id="ficha-btn-pin" class="btn btn-secondary" style="margin:0;"><i class="fa-solid fa-key"></i> Regenerar PIN</button>';
                if (p.web_eligible) {
                    var webBtnLabel = p.web_username ? 'Gestionar / Restablecer cuenta web' : 'Habilitar cuenta web';
                    footerButtons += '<a class="btn btn-accent" href="' + esc(basePath) + '/personal/restablecer-cuenta?id=' + encodeURIComponent(p.id) + '"><i class="fa-solid fa-user-shield"></i> ' + webBtnLabel + '</a>';
                }
            } else {
                footerButtons += '<button type="button" id="ficha-btn-reactivate" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-user-check"></i> Reactivar colaborador</button>';
            }
            footerButtons += '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>';

            window.SGIELModal.open({
                title: p.nombre_completo,
                subtitle: 'Ficha del Colaborador',
                badge: p.activo ? 'Activo' : 'Inactivo',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: footerButtons
            });

            var pinBtn = document.getElementById('ficha-btn-pin');
            if (pinBtn) pinBtn.addEventListener('click', function() { openPinModal(p); });
            var reactBtn = document.getElementById('ficha-btn-reactivate');
            if (reactBtn) reactBtn.addEventListener('click', function() { openReactivateModal(p); });
        });
    });

    document.querySelectorAll('.btn-personnel-edit').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var p;
            try { p = JSON.parse(btn.getAttribute('data-personnel-payload') || '{}'); } catch (e) { return; }
            var roleOptions = roles.map(function(r) {
                return '<option value="' + esc(r) + '"' + (p.rol === r ? ' selected' : '') + '>' + esc(r) + '</option>';
            }).join('');
            var webCredFields = p.web_eligible
                ? ('<label style="margin:0;font-weight:600;">Usuario web <input type="text" name="web_credentials[username]" maxlength="50" value="' + esc(p.web_username || '') + '" placeholder="nombre.apellido"></label>' +
                   '<label style="margin:0;font-weight:600;">Correo electrónico <input type="email" name="web_credentials[email]" maxlength="100" value="' + esc(p.email || '') + '" placeholder="correo@institucion.org"></label>' +
                   '<input type="hidden" name="web_credentials[password]" value="">')
                : '';
            var bodyHtml =
                '<form id="modal-personnel-edit-form" method="post" action="' + esc(basePath) + '/personal/editar">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                    '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                    '<input type="hidden" name="snapshot" value="' + esc(p.edit_snapshot) + '">' +
                    '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.85rem;">' +
                        '<label style="margin:0;font-weight:600;">DNI <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" value="' + esc(p.dni) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Apellido <input type="text" name="apellido" maxlength="80" value="' + esc(p.apellido) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Nombre <input type="text" name="nombre" maxlength="80" value="' + esc(p.nombre) + '" required></label>' +
                        (__perCfg.phoneCountryHtml || "") +
                        '<label style="margin:0;font-weight:600;">WhatsApp <input type="text" name="telefono_whatsapp" aria-describedby="personnel-modal-phone-help" maxlength="25" value="' + esc(p.telefono) + '" required></label>' +
                        '<label style="margin:0;font-weight:600;">Fecha de nacimiento <input type="date" name="fecha_nacimiento" value="' + esc(p.fecha_nacimiento_raw || '') + '"></label>' +
                        '<label style="margin:0;font-weight:600;">Fecha de ingreso <input type="date" name="fecha_ingreso" value="' + esc(p.fecha_ingreso_raw || '') + '"></label>' +
                        '<label style="margin:0;font-weight:600;">Función Operativa <select name="funcion_operativa" class="form-control">' + roleOptions + '</select></label>' +
                        '<label style="margin:0;font-weight:600;">Valor Hora ($) <input type="text" name="valor_hora" inputmode="decimal" maxlength="11" value="' + esc(p.valor_hora_raw) + '" required></label>' +
                        webCredFields +
                    '</div>' +
                    '<p style="margin:0.85rem 0 0;font-size:0.82rem;color:var(--text-muted);">No modifica el PIN. Para cambiar o generar contraseña web usá "Gestionar / Restablecer cuenta web". No permite quitar rol de auxiliar con asignaciones activas.</p>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Editar Colaborador — ' + p.nombre_completo,
                subtitle: 'Actualización de datos filiatorios y operativos',
                badge: 'Edición',
                size: 'lg',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-personnel-edit-form" class="btn btn-accent" style="margin:0;background:#4A235A;color:#fff;"><i class="fa-solid fa-floppy-disk"></i> Guardar Cambios</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    });

    document.querySelectorAll('.btn-personnel-baja').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var p;
            try { p = JSON.parse(btn.getAttribute('data-personnel-payload') || '{}'); } catch (e) { return; }
            var assignHtml = (p.deact_assignments && p.deact_assignments.length)
                ? '<ul style="margin:0.35rem 0 0;padding-left:1.2rem;">' + p.deact_assignments.map(function(a) { return '<li>' + esc(a) + '</li>'; }).join('') + '</ul>'
                : '<span class="text-muted">Sin salas asignadas pendientes.</span>';
            var jorHtml = p.deact_jornadas
                ? '<div class="alert alert-warning" style="margin:0.75rem 0;"><i class="fa-solid fa-triangle-exclamation"></i> Registra jornadas abiertas o pendientes de liquidación esta semana (las horas trabajadas se conservan).</div>'
                : '';
            var bodyHtml =
                '<form id="modal-personnel-baja-form" method="post" action="' + esc(basePath) + '/personal/baja">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                    '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                    '<input type="hidden" name="snapshot" value="' + esc(p.deact_snapshot) + '">' +
                    '<div style="background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;padding:0.85rem 1rem;margin-bottom:0.85rem;">' +
                        '<div style="font-weight:700;margin-bottom:0.35rem;">Salas y turnos que requerirán suplente:</div>' +
                        assignHtml +
                    '</div>' +
                    jorHtml +
                    '<label style="font-weight:600;">Motivo de la baja lógica (obligatorio):' +
                        '<input type="text" name="motivo" maxlength="500" placeholder="Motivo explícito del cese de actividades..." required>' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:var(--danger);cursor:pointer;">' +
                        '<input type="checkbox" name="confirmar" value="1" required> Confirmo la baja lógica conservando el historial' +
                    '</label>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Dar de Baja — ' + p.nombre_completo,
                subtitle: 'Baja lógica institucional (conserva historial y auditoría)',
                badge: 'Baja Lógica',
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-personnel-baja-form" class="btn btn-primary" style="margin:0;background:var(--danger);border-color:var(--danger);color:#fff;"><i class="fa-solid fa-user-xmark"></i> Confirmar Baja</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    });

    function openReactivateModal(p) {
        var webNote = p.react_username
            ? ' También se reactivará su cuenta web asociada (<strong>@' + esc(p.react_username) + '</strong>).'
            : '';
        var bodyHtml =
            '<form id="modal-personnel-reactivate-form" method="post" action="' + esc(basePath) + '/personal/reactivar">' +
                '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                '<input type="hidden" name="id" value="' + esc(p.id) + '">' +
                '<input type="hidden" name="snapshot" value="' + esc(p.react_snapshot) + '">' +
                '<div style="background:var(--surface-alt);border:1px solid var(--border);border-left:4px solid var(--primary);border-radius:10px;padding:0.85rem 1rem;margin-bottom:0.85rem;">' +
                    '<p style="margin:0;font-size:0.9rem;">El colaborador volverá a estado <strong>Activo</strong> conservando su historial y su PIN de fichaje previo.' + webNote + '</p>' +
                '</div>' +
                '<label style="font-weight:600;">Motivo de la reactivación (obligatorio):' +
                    '<input type="text" name="motivo" maxlength="500" placeholder="Motivo de la reincorporación en nómina..." required>' +
                '</label>' +
                '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:var(--primary);cursor:pointer;">' +
                    '<input type="checkbox" name="confirmar" value="1" required> Confirmo la reactivación lógica del colaborador' +
                '</label>' +
            '</form>';
        window.SGIELModal.open({
            title: 'Reactivar Colaborador — ' + p.nombre_completo,
            subtitle: 'Reincorporación en nómina activa (conserva historial y auditoría)',
            badge: 'Reactivación',
            size: 'md',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="submit" form="modal-personnel-reactivate-form" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-user-check"></i> Confirmar Reactivación</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
        });
    }

    document.querySelectorAll('.btn-personnel-reactivate').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var p;
            try { p = JSON.parse(btn.getAttribute('data-personnel-payload') || '{}'); } catch (err) { return; }
            openReactivateModal(p);
        });
    });

    var reactBatchBtn = document.getElementById('btn-reactivate-selected');
    if (reactBatchBtn) {
        reactBatchBtn.addEventListener('click', function() {
            var checked = Array.prototype.slice.call(document.querySelectorAll('.personnel-select-check:checked'));
            if (!checked.length) return;
            if (!window.SGIELModal) return;
            var hiddenIds = checked.map(function(chk) {
                return '<input type="hidden" name="ids[]" value="' + esc(chk.value) + '">';
            }).join('');
            var namesList = checked.map(function(chk) {
                return '<li>' + esc(chk.dataset.name || ('ID ' + chk.value)) + ' (DNI ' + esc(chk.dataset.dni || '') + ')</li>';
            }).join('');
            var bodyHtml =
                '<form id="modal-personnel-reactivate-batch-form" method="post" action="' + esc(basePath) + '/personal/reactivar-lote">' +
                    '<input type="hidden" name="csrf" value="' + esc(csrfVal) + '">' +
                    hiddenIds +
                    '<div style="background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;padding:0.85rem 1rem;margin-bottom:0.85rem;max-height:180px;overflow-y:auto;">' +
                        '<div style="font-weight:700;margin-bottom:0.35rem;">Colaboradores seleccionados (' + checked.length + '):</div>' +
                        '<ul style="margin:0;padding-left:1.2rem;font-size:0.88rem;">' + namesList + '</ul>' +
                    '</div>' +
                    '<label style="font-weight:600;">Motivo de la reactivación (obligatorio):' +
                        '<input type="text" name="motivo" maxlength="500" placeholder="Motivo de la reincorporación en nómina..." required>' +
                    '</label>' +
                    '<label style="display:flex;align-items:center;gap:0.5rem;font-weight:700;color:var(--primary);cursor:pointer;">' +
                        '<input type="checkbox" name="confirmar" value="1" required> Confirmo la reactivación de los colaboradores seleccionados' +
                    '</label>' +
                '</form>';
            window.SGIELModal.open({
                title: 'Reactivar Personal Seleccionado',
                subtitle: 'Reactivación en lote (conserva historial, PIN y cuenta web vinculada)',
                badge: 'Lote (' + checked.length + ')',
                size: 'md',
                bodyHtml: bodyHtml,
                footerHtml: '<button type="submit" form="modal-personnel-reactivate-batch-form" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#fff;"><i class="fa-solid fa-user-check"></i> Confirmar Reactivación</button><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>'
            });
        });
    }

});
