window.insertSelectedIncidents = function() {
    var editor = document.getElementById('txt-approve-final');
    var summariesEl = document.getElementById('incident-summaries');
    var status = document.getElementById('incident-status');
    if (!editor || !summariesEl || !status) return;
    var summaries = summariesEl.textContent;
    var start = '--- INICIO INCIDENCIAS SELECCIONADAS ---';
    var end = '--- FIN INCIDENCIAS SELECCIONADAS ---';
    if (editor.value.includes(start) || editor.value.includes(end)) {
        status.textContent = 'Ya hay una sección de incidencias; revisala en el borrador';
    } else if (!summaries.trim()) {
        status.textContent = 'No hay incidencias seleccionadas';
    } else {
        editor.value += (editor.value ? '\n\n' : '') + start + '\n' + summaries + '\n' + end;
        window.syncReportDraftText(editor.value, 'txt-save-draft');
        status.textContent = 'Incidencias agregadas al borrador; revisá y guardá los cambios.';
    }
};
window.toggleMonthSelector = function(sel) {
    var opt = sel && sel.options ? sel.options[sel.selectedIndex] : null;
    if (!opt) return;
    var wrap = document.getElementById('wrap-mes-nav');
    if (wrap) {
        wrap.style.display = (opt.getAttribute('data-periodicidad') === 'Mensual') ? 'flex' : 'none';
    }
    var descEl = document.getElementById('tpl-purpose-desc');
    var destEl = document.getElementById('tpl-purpose-dest');
    var normEl = document.getElementById('tpl-purpose-norm');
    if (descEl) descEl.textContent = opt.getAttribute('data-desc') || '';
    if (destEl) destEl.textContent = opt.getAttribute('data-dest') || '';
    if (normEl) normEl.textContent = opt.getAttribute('data-norm') || '';
};

window.syncReportDraftText = function(val, targetId) {
    var target = document.getElementById(targetId);
    if (target && target.value !== val) {
        target.value = val;
    }
    var printMirror = document.getElementById('sgiel-print-draft-body');
    if (printMirror) {
        printMirror.textContent = val;
    }
};

window._sgielVoiceRec = null;
window._sgielVoiceActive = false;
(function() {
    var output = document.getElementById('voice-trace'), details = document.getElementById('voice-trace-details'), copyBtn = document.getElementById('voice-copy');
    if (!output || !details || !copyBtn) return;
    copyBtn.addEventListener('click', async function() {
        try {
            if (!navigator.clipboard || !navigator.clipboard.writeText) throw new Error();
            await navigator.clipboard.writeText(output.value);
            document.getElementById('voice-copy-status').textContent = ' Copiado.';
        } catch (e) {
            output.focus(); output.select();
            document.getElementById('voice-copy-status').textContent = ' Seleccionado: copiá el texto manualmente.';
        }
    });
})();
(function() {
    var mode = document.getElementById('voice-mode'), check = document.getElementById('voice-local-check');
    var install = document.getElementById('voice-local-install'), info = document.getElementById('voice-local-status');
    window._sgielLocalLanguage = '';
    if (!mode || !check || !install || !info) return;
    var candidate = '', generation = 0;
    function clear() { window._sgielLocalLanguage = ''; candidate = ''; install.hidden = true; }
    mode.addEventListener('change', function() {
        generation++; clear();
        if (window._sgielVoiceActive) window.toggleVoiceDictation();
        info.textContent = mode.value === 'local' ? 'Comprobá español local antes de iniciar.' : 'Dictado del navegador seleccionado.';
    });
    check.addEventListener('click', async function() {
        var id = ++generation, SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        clear();
        if (window._sgielVoiceActive) window.toggleVoiceDictation();
        mode.value = 'local';
        var instance;
        try { if (SR) instance = new SR(); } catch (e) {}
        var hasLocal = !!instance && 'processLocally' in instance;
        var hasAvailable = !!SR && typeof SR.available === 'function';
        var hasInstall = !!SR && typeof SR.install === 'function';
        var diagnostic = ' available: ' + (hasAvailable ? 'sí' : 'no') + ', install: ' + (hasInstall ? 'sí' : 'no') + ', processLocally: ' + (hasLocal ? 'sí' : 'no') + '. Podés informar estas capacidades y la versión de tu navegador (por ejemplo Brave).';
        if (!hasLocal || !hasAvailable) { info.textContent = 'El navegador no ofrece la comprobación de dictado local. Podés escribir manualmente.' + diagnostic; return; }
        info.textContent = 'Comprobando español local…';
        try {
            var languages = ['es-AR', 'es-ES', 'es-US'], pending = '';
            for (var i = 0; i < languages.length; i++) {
                var lang = languages[i], result = await SR.available({langs:[lang], processLocally:true});
                if (id !== generation) return;
                if (result === 'available') { window._sgielLocalLanguage = lang; info.textContent = 'Dictado local preparado. Idioma: ' + lang + '. Iniciá con el botón de micrófono.'; return; }
                if (!pending && (result === 'downloadable' || result === 'downloading')) pending = lang + ':' + result;
            }
            if (pending) {
                var parts = pending.split(':'); candidate = parts[0];
                info.textContent = 'Idioma ' + candidate + ': ' + (parts[1] === 'downloading' ? 'el modelo se está descargando; comprobá de nuevo al finalizar.' : 'necesita un modelo grande; el navegador puede solicitar consentimiento. La descarga puede rondar 700 MB, pero varía según navegador y modelo.') + (hasInstall ? '' : ' Este navegador no ofrece instalación mediante esta API.') + diagnostic;
                install.hidden = parts[1] !== 'downloadable' || !hasInstall;
            } else info.textContent = 'No hay modelo español local disponible. Podés escribir manualmente.' + diagnostic;
        } catch (e) { if (id === generation) info.textContent = 'No se pudo comprobar español local. Reintentá o escribí manualmente.' + diagnostic; }
    });
    install.addEventListener('click', function() {
        var SR = window.SpeechRecognition || window.webkitSpeechRecognition, lang = candidate, id = ++generation;
        install.hidden = true; window._sgielLocalLanguage = '';
        if (!lang || !SR || typeof SR.install !== 'function') return;
        info.textContent = 'Solicitud enviada al navegador; esperá su diálogo y la descarga.';
        try {
            Promise.resolve(SR.install({langs:[lang], processLocally:true})).then(function(ok) {
                if (id !== generation) return;
                info.textContent = ok ? 'Solicitud completada. Comprobá español local nuevamente antes de iniciar.' : 'El modelo no se instaló. Podés reintentar la comprobación o escribir.';
            }, function() { if (id === generation) info.textContent = 'Falló la solicitud del modelo. Podés reintentar la comprobación o escribir.'; });
        } catch (e) { info.textContent = 'Falló la solicitud del modelo. Podés reintentar la comprobación o escribir.'; }
    });
})();
window.toggleVoiceDictation = function() {
    var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    var textarea = document.getElementById('txt-notas-crudas');
    var btn = document.getElementById('btn-voice-dictation');
    var label = document.getElementById('voice-btn-label');
    var badge = document.getElementById('voice-btn-badge');

    document.getElementById('voice-diagnostic').textContent = 'Reconocimiento ' + (SpeechRec ? 'disponible' : 'no disponible') + '. Contexto seguro: ' + (window.isSecureContext ? 'sí' : 'no') + '. Origen: ' + window.location.origin;
    if (!SpeechRec) {
        var unavailable = document.getElementById('voice-trace');
        unavailable.value = 'API disponible: no\nContexto seguro: ' + (window.isSecureContext ? 'sí' : 'no');
        document.getElementById('voice-trace-details').open = true;
        document.getElementById('voice-status').textContent = 'Reconocimiento no disponible en este navegador. Podés escribir o pegar notas.';
        window.openVoiceHookModal();
        return;
    }

    var status = document.getElementById('voice-status'), interim = document.getElementById('voice-interim');
    if (window._sgielVoiceActive && window._sgielVoiceRec) {
        var previous = window._sgielVoiceRec;
        window._sgielVoiceRec = null; window._sgielVoiceActive = false;
        label.textContent = 'Dictar por voz (Micrófono)'; badge.textContent = 'es-AR';
        interim.textContent = ''; status.textContent = 'Dictado detenido. Podés reintentar o escribir.';
        try { previous.abort ? previous.abort() : previous.stop(); } catch (e) {}
        return;
    }
    var localMode = document.getElementById('voice-mode').value === 'local';
    if (localMode && !window._sgielLocalLanguage) { status.textContent = 'Comprobá español local antes de iniciar; podés escribir manualmente.'; return; }
    var rec = new SpeechRec(), finalIndexes = {}, gotFinal = false, timer;
    if (localMode) {
        try { if (!('processLocally' in rec)) throw new Error(); rec.processLocally = true; if (rec.processLocally !== true) throw new Error(); }
        catch (e) { window._sgielLocalLanguage = ''; status.textContent = 'No se pudo activar el dictado local. Comprobá de nuevo o escribí.'; return; }
    }
    rec.lang = localMode ? window._sgielLocalLanguage : 'es-AR'; rec.continuous = true; rec.interimResults = true;
    var traceOutput = document.getElementById('voice-trace'), traceDetails = document.getElementById('voice-trace-details');
    var traceStart = Date.now(), events = [], permission = 'desconocido', sawResult = false;
    window._sgielVoiceTrace = rec;
    var local = 'processLocally' in rec ? String(rec.processLocally) : 'no soportado';
    function renderTrace() {
        traceOutput.value = 'API disponible: sí\nContexto seguro: ' + (window.isSecureContext ? 'sí' : 'no') +
            '\nIdioma: ' + rec.lang + '\nprocessLocally efectivo: ' + local + '\nPermiso micrófono: ' + permission +
            '\nServicio de reconocimiento: desconocido\n' + events.join('\n');
    }
    function trace(name, extra) {
        if (window._sgielVoiceTrace !== rec) return;
        events.push(new Date().toISOString() + ' +' + (Date.now() - traceStart) + 'ms ' + name + (extra ? ' ' + extra : ''));
        if (events.length > 60) events.shift();
        renderTrace();
    }
    if (navigator.permissions && navigator.permissions.query) {
        try { navigator.permissions.query({name:'microphone'}).then(function(p) {
            if (window._sgielVoiceTrace === rec) { permission = p.state; renderTrace(); }
        }).catch(function() {}); } catch (e) {}
    }
    window._sgielVoiceRec = rec; window._sgielVoiceActive = true;
    label.textContent = 'Detener dictado'; badge.textContent = 'Iniciando';
    status.textContent = 'Iniciando dictado; esperando al navegador o permiso de micrófono.';
    interim.textContent = '';
    function current() { return window._sgielVoiceRec === rec; }
    renderTrace();
    function finish(message, abort) {
        if (!current()) return;
        clearTimeout(timer); window._sgielVoiceRec = null; window._sgielVoiceActive = false;
        label.textContent = 'Dictar por voz (Micrófono)'; badge.textContent = 'es-AR';
        interim.textContent = ''; status.textContent = message;
        if (abort) { try { rec.abort ? rec.abort() : rec.stop(); } catch (e) {} }
    }
    rec.onstart = function() { trace('start'); if (current()) { clearTimeout(timer); badge.textContent = 'Grabando'; status.textContent = 'Escuchando; hablá cerca del micrófono.'; } };
    rec.onaudiostart = function() { trace('audiostart'); if (current()) status.textContent = 'Audio iniciado; esperando voz.'; };
    rec.onaudioend = function() { trace('audioend'); };
    rec.onsoundstart = function() { trace('soundstart'); };
    rec.onsoundend = function() { trace('soundend'); };
    rec.onspeechstart = function() { trace('speechstart'); if (current()) status.textContent = 'Voz detectada; escuchando.'; };
    rec.onspeechend = function() { trace('speechend'); if (current()) status.textContent = 'Procesando reconocimiento.'; };
    rec.onnomatch = function() { trace('nomatch'); };
    rec.onresult = function(ev) {
        if (!current() || !textarea) return;
        sawResult = true;
        var flags = []; for (var j = 0; j < ev.results.length; j++) flags.push(!!ev.results[j].isFinal);
        trace('result', 'count=' + ev.results.length + ' final=' + flags.join(','));
        var preview = '';
        for (var i = ev.resultIndex; i < ev.results.length; i++) {
            var result = ev.results[i], text = result[0].transcript;
            if (result.isFinal && !finalIndexes[i]) {
                finalIndexes[i] = true; gotFinal = true;
                textarea.value = textarea.value ? textarea.value.replace(/\s+$/, '') + ' ' + text.trim() : text.trim();
            } else if (!result.isFinal) preview += text;
        }
        interim.textContent = preview ? 'Vista previa: ' + preview : '';
    };
    rec.onerror = function(ev) {
        var code = ev && ev.error || 'desconocido';
        trace('error', 'code=' + code); if (current()) traceDetails.open = true;
        var message = localMode ? 'Falló el dictado local (' + code + '). Podés comprobar de nuevo o escribir; no se cambió al dictado del navegador.' : code === 'network' ? 'Servicio de reconocimiento no disponible por red. Revisá la conexión o probá Chrome o Edge; podés escribir o reintentar.' :
            (code === 'not-allowed' || code === 'service-not-allowed') ? 'Permiso de micrófono o servicio denegado. Revisá los permisos del sitio en el navegador o escribí tus notas.' :
            code === 'no-speech' ? 'No se detectó voz. Podés reintentar o escribir.' : 'Error de reconocimiento (' + code + '). Podés reintentar o escribir.';
        finish(message, true);
    };
    rec.onend = function() { trace('end'); if (window._sgielVoiceTrace === rec && !sawResult) traceDetails.open = true; finish(gotFinal ? 'Dictado finalizado. Podés reintentar o escribir.' : 'Dictado finalizado sin texto reconocido. Podés reintentar o escribir.', false); };
    timer = setTimeout(function() { trace('timeout'); traceDetails.open = true; finish('No inició el reconocimiento. Revisá el permiso o reintentá; también podés escribir.', true); }, 10000);
    trace('startattempt');
    try { rec.start(); } catch (e) { trace('start-exception'); traceDetails.open = true; finish('No se pudo iniciar el reconocimiento. Podés reintentar o escribir.', true); }
};

window.openVoiceHookModal = function() {
    if (window.SGIELModal && typeof window.SGIELModal.open === 'function') {
        window.SGIELModal.open({
            title: 'Dictado por voz (Micrófono) — es-AR',
            subtitle: 'Secretario Administrativo Institucional S.G.I.E.L. · Web Speech API',
            badge: 'es-AR',
            size: 'md',
            bodyHtml: '<p style="margin-top:0;line-height:1.55;">Tu navegador actual no expone <code>SpeechRecognition</code>. En Chrome o Edge podés usar el dictado <code>es-AR</code> directamente dentro de <strong>Notas Crudas / Relato Libre del Período</strong>.</p><p style="margin-bottom:0;font-size:0.85rem;color:var(--text-muted);">También podés escribir o pegar tus notas directamente en el cuadro de texto.</p>',
            footerHtml: '<button type="button" class="btn btn-primary" data-sgiel-modal-close style="margin:0;background:#1E4D2B;color:#ffffff;padding:0.5rem 1rem;">Entendido</button>'
        });
    } else if (typeof window.showToast === 'function') {
        window.showToast('Tu navegador no soporta Web Speech API (es-AR).', 'info');
    }
};

window.previewDraftInModal = function() {
    var esc = function(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    };
    var textarea = document.getElementById('txt-approve-final') || document.getElementById('txt-save-draft');
    var content = textarea ? textarea.value : '';
    var escaped = esc(content);
    var __annCfg = JSON.parse((document.getElementById("annual-ui-script") || {}).getAttribute("data-config") || "{}"); var periodTxt = esc(__annCfg.periodLabel || "");
    var tplTitle = esc(__annCfg.tplTitle || "");

    if (window.SGIELModal && typeof window.SGIELModal.open === 'function') {
        window.SGIELModal.open({
            title: 'Vista Previa Institucional (Borrador A4)',
            subtitle: 'Fundación "Esperanza de Luz" · Barrio A-4, Posadas, Misiones · Personería Jurídica A-3288',
            badge: 'Borrador Preliminar',
            size: 'xl',
            bodyHtml:
                '<div class="annual-preview-surface" style="border:1px solid var(--border);border-radius:8px;padding:1.75rem 2rem;font-family:Georgia,serif;max-height:62vh;overflow:auto;">' +
                    '<div style="text-align:center;border-bottom:2px solid var(--primary);padding-bottom:0.75rem;margin-bottom:1.15rem;">' +
                        '<div class="annual-preview-heading" style="font-size:0.78rem;font-weight:700;letter-spacing:0.06em;">FUNDACIÓN "ESPERANZA DE LUZ" · JARDÍN MATERNAL "RAYITO DE LUZ" · PERSONERÍA JURÍDICA A-3288</div>' +
                        '<h3 style="margin:0.45rem 0 0.2rem;font-size:1.15rem;">' + tplTitle + '</h3>' +
                        '<div class="annual-preview-help" style="font-size:0.85rem;">' + periodTxt + ' · Sujeto a validación humana obligatoria</div>' +
                    '</div>' +
                    '<div style="white-space:pre-wrap;font-size:0.96rem;line-height:1.68;">' + escaped + '</div>' +
                '</div>',
            footerHtml:
                '<button type="button" class="btn btn-secondary" onclick="window.printCurrentDraftA4()" style="margin:0;padding:0.5rem 0.95rem;"><i class="fa-solid fa-print"></i> Imprimir A4</button>' +
                '<button type="button" class="btn btn-primary" data-sgiel-modal-close style="margin:0;background:#1E4D2B;color:#ffffff;padding:0.5rem 1rem;">Cerrar</button>'
        });
    }
};

window.printCurrentDraftA4 = function() {
    var textarea = document.getElementById('txt-approve-final') || document.getElementById('txt-save-draft');
    var printMirror = document.getElementById('sgiel-print-draft-body');
    if (textarea && printMirror) {
        printMirror.textContent = textarea.value;
    }
    var sheet = document.getElementById('sgiel-a4-print-sheet');
    var restoreHidden = false;
    if (sheet && sheet.style.display === 'none') {
        sheet.style.display = 'block';
        restoreHidden = true;
    }
    window.print();
    if (restoreHidden && sheet) {
        setTimeout(function() { sheet.style.display = 'none'; }, 350);
    }
};

window.openReopenApprovedModal = function(btn) {
    if (!btn || !window.SGIELModal || typeof window.SGIELModal.open !== 'function') return;
    var id = btn.getAttribute('data-id') || '';
    var anio = btn.getAttribute('data-anio') || '';
    var tpl = btn.getAttribute('data-plantilla') || 'memoria_anual_dgpjrp';
    var mes = btn.getAttribute('data-mes') || '0';
    var snapshot = btn.getAttribute('data-snapshot') || '';
    var docTitle = btn.getAttribute('data-title') || '';
    var __annCfg = JSON.parse((document.getElementById("annual-ui-script") || {}).getAttribute("data-config") || "{}"); var csrf = __annCfg.csrf || "";
    var actionUrl = __annCfg.reopenUrl || "";

    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };
    var safeTitle = esc(docTitle);

    var formHtml =
        '<form id="sgiel-reopen-modal-form" method="post" action="' + esc(actionUrl) + '" style="display:flex;flex-direction:column;gap:0.85rem;">' +
            '<input type="hidden" name="csrf" value="' + esc(csrf) + '">' +
            '<input type="hidden" name="anio" value="' + esc(anio) + '">' +
            '<input type="hidden" name="id_memoria" value="' + esc(id) + '">' +
            '<input type="hidden" name="tipo_plantilla" value="' + esc(tpl) + '">' +
            '<input type="hidden" name="periodo_mes" value="' + esc(mes) + '">' +
            '<input type="hidden" name="snapshot" value="' + esc(snapshot) + '">' +
            '<div class="sgiel-callout sgiel-callout--warning" style="font-size:0.85rem;">' +
                'Al confirmar, se resguardará automáticamente una copia oficial inmutable en el historial auditado y el documento <strong>' + safeTitle + '</strong> volverá a estado <em>Borrador Preliminar</em>.' +
            '</div>' +
            '<label style="display:block;font-weight:700;font-size:0.86rem;">Motivo obligatorio de reapertura (1 a 255 caracteres):' +
                '<textarea name="motivo" maxlength="255" required rows="3" placeholder="Ej.: Corrección de fecha de cierre solicitada por Dirección / DGPJRP..." style="width:100%;margin-top:0.35rem;padding:0.6rem;border:1.5px solid var(--border);border-radius:6px;font-size:0.9rem;"></textarea>' +
            '</label>' +
            '<label style="display:flex;align-items:flex-start;gap:0.5rem;font-size:0.85rem;font-weight:700;cursor:pointer;">' +
                '<input type="checkbox" name="confirmar" value="1" required style="margin-top:0.15rem;">' +
                '<span>Confirmo explícitamente la reapertura auditada de este documento aprobado oficial.</span>' +
            '</label>' +
        '</form>';

    window.SGIELModal.open({
        title: 'Reabrir documento aprobado',
        subtitle: 'Reapertura auditada — Fundación "Esperanza de Luz"',
        badge: 'Auditoría',
        size: 'md',
        bodyHtml: formHtml,
        footerHtml:
            '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;padding:0.5rem 0.95rem;">Cancelar</button>' +
            '<button type="submit" form="sgiel-reopen-modal-form" class="btn btn-primary" style="margin:0;background:#b45309;color:#ffffff;border:none;padding:0.52rem 1.15rem;font-weight:700;"><i class="fa-solid fa-rotate-left"></i> Confirmar Reapertura</button>'
    });
};

window.markMetricOverride = function (input) {
    if (!input) return;
    var box = input.closest('.ra-metric-box');
    if (!box) return;
    var realVal = input.getAttribute('data-real');
    var modified = realVal !== null && String(input.value).trim() !== '' && Number(input.value) !== Number(realVal);
    box.style.borderLeft = modified ? '3px solid var(--accent)' : '1px solid var(--border)';
    var btn = box.querySelector('button');
    if (btn) btn.style.display = modified ? '' : 'none';
};

window.restoreMetricOverride = function (btn) {
    if (!btn) return;
    var box = btn.closest('.ra-metric-box');
    if (!box) return;
    var input = box.querySelector('input[data-real]');
    if (!input) return;
    input.value = input.getAttribute('data-real') || '';
    window.markMetricOverride(input);
};

window.previewLocalEvidenceFile = function (input) {
    var wrap = document.getElementById('ra-local-preview');
    var img = document.getElementById('ra-local-preview-img');
    var nameEl = document.getElementById('ra-local-preview-name');
    if (!wrap || !img || !nameEl) return;
    var file = input && input.files && input.files[0];
    if (!file) {
        wrap.style.display = 'none';
        img.style.display = 'none';
        img.removeAttribute('src');
        nameEl.textContent = '';
        return;
    }
    wrap.style.display = 'flex';
    nameEl.textContent = file.name + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB)';
    if (file.type && file.type.indexOf('image/') === 0) {
        var reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target && e.target.result ? String(e.target.result) : '';
            img.style.display = img.src ? 'block' : 'none';
        };
        reader.readAsDataURL(file);
    } else {
        img.style.display = 'none';
        img.removeAttribute('src');
    }
};
