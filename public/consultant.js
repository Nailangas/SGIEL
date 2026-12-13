(function () {
    'use strict';
    var panel = document.getElementById('consultant-panel');
    if (!panel) return;
    var triggers = document.querySelectorAll('[data-consultant-open]');
    var close = panel.querySelector('[data-consultant-close]');
    var draft = document.getElementById('consultant-draft');
    var form = panel.querySelector('[data-consultant-form]');
    var send = panel.querySelector('[data-consultant-send]');
    var conversation = panel.querySelector('[data-consultant-conversation]');
    var status = panel.querySelector('[data-consultant-status]');
    var mobile = window.matchMedia('(max-width: 900px)');
    var opener = null;
    var previousOverflow = '';
    var context = [];
    var pending = null;
    var generation = 0;

    function expanded(value) { triggers.forEach(function (button) { button.setAttribute('aria-expanded', String(value)); }); }
    function hide() {
        if (panel.hidden) return;
        panel.hidden = true;
        expanded(false);
        document.body.style.overflow = previousOverflow;
        if (opener) opener.focus({ preventScroll: true });
    }
    function show(button) {
        opener = button;
        previousOverflow = document.body.style.overflow;
        if (!mobile.matches && button && button.getBoundingClientRect) {
            var rect = button.getBoundingClientRect();
            var vh = window.innerHeight || document.documentElement.clientHeight;
            var bottomPx = Math.max(16, Math.round(vh - rect.top + 8));
            var leftPx = Math.max(12, Math.round(rect.left));
            panel.style.left = leftPx + 'px';
            panel.style.bottom = bottomPx + 'px';
            panel.style.maxHeight = 'calc(100vh - ' + (bottomPx + 20) + 'px)';
        } else {
            panel.style.left = '';
            panel.style.bottom = '';
            panel.style.maxHeight = '';
        }
        panel.hidden = false;
        expanded(true);
        if (mobile.matches) { document.body.style.overflow = 'hidden'; close.focus({ preventScroll: true }); }
    }
    var fields = {
        nombre: 'Nombre', apellido: 'Apellido', sala: 'Sala', fecha: 'Fecha', estado: 'Estado',
        hora: 'Hora', retirado: 'Retirado', hora_entrada: 'Hora de entrada', hora_salida: 'Hora de salida',
        fecha_vencimiento: 'Fecha de vencimiento', tipo_cobertura: 'Tipo de cobertura'
    };
    function validResult(result) {
        return result && ['answer', 'clarify', 'unsupported'].indexOf(result.status) !== -1 &&
            typeof result.answer === 'string' && result.answer.trim() && result.answer.length <= 100000 &&
            Array.isArray(result.rows) && result.rows.length <= 100 && result.rows.every(function (row) {
                return row && typeof row === 'object' && !Array.isArray(row) && Object.keys(row).every(function (key) {
                    return typeof row[key] !== 'number' || Number.isFinite(row[key]);
                }) && Object.keys(fields).every(function (key) {
                    var value = row[key];
                    return value === undefined || value === null || typeof value === 'boolean' ||
                        (typeof value === 'number' && Number.isFinite(value)) || (typeof value === 'string' && value.length <= 4000);
                });
            }) && Array.isArray(result.sources) && result.sources.length <= 100 && result.sources.every(function (source) {
                return typeof source === 'string' && source.length <= 1000;
            }) && (result.consulted_at === null || (typeof result.consulted_at === 'string' && result.consulted_at.length <= 100));
    }
    function appendMessage(label, text, sources, time, rows) {
        var nearBottom = conversation.scrollHeight - conversation.scrollTop - conversation.clientHeight < 48;
        var message = document.createElement('article');
        message.className = 'consultant__message';
        var heading = document.createElement('strong');
        heading.textContent = label;
        var body = document.createElement('p');
        body.textContent = text;
        message.appendChild(heading);
        message.appendChild(body);
        if (rows) rows.forEach(function (row) {
            var list = document.createElement('dl');
            list.className = 'consultant__row';
            Object.keys(fields).forEach(function (key) {
                if (!Object.prototype.hasOwnProperty.call(row, key)) return;
                var term = document.createElement('dt');
                var value = document.createElement('dd');
                term.textContent = fields[key];
                value.textContent = row[key] === null ? 'Sin dato' : key === 'retirado' ? (row[key] ? 'Sí' : 'No') : String(row[key]);
                list.appendChild(term);
                list.appendChild(value);
            });
            if (list.children.length) message.appendChild(list);
        });
        if (Array.isArray(sources) && sources.length) {
            var source = document.createElement('p');
            source.className = 'consultant__source';
            source.textContent = 'Fuentes: ' + sources.filter(function (item) { return typeof item === 'string'; }).join('; ');
            message.appendChild(source);
        }
        if (typeof time === 'string' && time) {
            var stamp = document.createElement('p');
            stamp.className = 'consultant__source';
            stamp.textContent = 'Consultado: ' + time;
            message.appendChild(stamp);
        }
        conversation.appendChild(message);
        if (nearBottom) conversation.scrollTop = conversation.scrollHeight;
        return nearBottom;
    }
    function bounded(text) {
        var result = '';
        for (var character of text) {
            if (new TextEncoder().encode(result + character).length > 1000) break;
            result += character;
        }
        return result;
    }
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (pending || !draft.value.trim()) return;
        var question = draft.value;
        var current = generation;
        var controller = new AbortController();
        var request = { controller: controller, timer: null, timedOut: false };
        pending = request;
        send.disabled = true;
        status.textContent = 'Consultando…';
        try {
            var body = new URLSearchParams();
            body.set('csrf', form.querySelector('[name="csrf"]').value);
            body.set('question', question);
            body.set('context', JSON.stringify(context));
            var deadline = new Promise(function (resolve, reject) {
                request.timer = setTimeout(function () {
                    request.timedOut = true;
                    reject(new Error('timeout'));
                    controller.abort();
                }, 130000);
            });
            var operation = (async function () {
                var response = await fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }, body: body.toString(), signal: controller.signal });
                var contentType = response.headers.get('content-type') || '';
                if (response.redirected || !response.ok || !/^application\/json(?:\s*;|\s*$)/i.test(contentType)) throw new Error('response');
                return response.json();
            })();
            var result = await Promise.race([operation, deadline]);
            if (current !== generation) return;
            if (!validResult(result)) throw new Error('response');
            // Data answers repeat each row after the summary; keep those records out of context.
            var answer = result.rows.length ? result.answer.split('\n')[0] : result.answer;
            var nearBottom = conversation.scrollHeight - conversation.scrollTop - conversation.clientHeight < 48;
            appendMessage('Usted', question);
            appendMessage('Consultor', answer, result.sources, result.consulted_at, result.rows);
            context.push({ role: 'user', content: bounded(question) }, { role: 'assistant', content: bounded(answer) });
            context = context.slice(-6);
            if (draft.value === question) draft.value = '';
            status.textContent = nearBottom ? 'Respuesta recibida.' : 'Respuesta nueva al final de la conversación.';
        } catch (error) {
            if (current === generation) status.textContent = request.timedOut ? 'Se agotó el tiempo de espera. Inténtelo de nuevo.' : 'No se pudo consultar. Revise su sesión e inténtelo de nuevo.';
        } finally {
            clearTimeout(request.timer);
            if (current === generation) { pending = null; send.disabled = false; }
        }
    });
    triggers.forEach(function (button) { button.addEventListener('click', function (e) { e.stopPropagation(); if (panel.hidden) show(button); else hide(); }); });
    close.addEventListener('click', hide);
    document.addEventListener('click', function (event) {
        if (panel.hidden) return;
        if (panel.contains(event.target) || event.target.closest('[data-consultant-open]')) return;
        hide();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !panel.hidden) { event.preventDefault(); hide(); return; }
        if (event.key !== 'Tab' || panel.hidden || !mobile.matches) return;
        var controls = [close, draft, send];
        if (event.shiftKey && document.activeElement === controls[0]) { event.preventDefault(); controls[2].focus({ preventScroll: true }); }
        else if (!event.shiftKey && document.activeElement === controls[2]) { event.preventDefault(); controls[0].focus({ preventScroll: true }); }
    });
    window.addEventListener('pagehide', function () {
        generation++;
        if (pending) { clearTimeout(pending.timer); pending.controller.abort(); }
        pending = null;
        send.disabled = false;
        status.textContent = '';
        context = [];
        conversation.replaceChildren();
        draft.value = '';
        hide();
    });
})();
