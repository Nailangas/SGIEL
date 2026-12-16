document.addEventListener('DOMContentLoaded', function() {
    var esc = (window.SgielUI && window.SgielUI.escapeHtml) ? window.SgielUI.escapeHtml : function(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };

    // 1. Filtrado de tabla de plantel (buscador + pills)
    var searchInput = document.getElementById('liq-search');
    var pills = Array.prototype.slice.call(document.querySelectorAll('.liq-pill'));
    var rows = Array.prototype.slice.call(document.querySelectorAll('#liq-staff-table tbody tr.liq-staff-row'));
    var counterEl = document.getElementById('liq-filtered-counter');
    var emptyRow = document.getElementById('liq-empty-row');
    var __liqCfg = JSON.parse((document.getElementById("liq-ui-script") || {}).getAttribute("data-config") || "{}"); var totalVols = Number(__liqCfg.totalVols || 0);
    var activeFilter = __liqCfg.activeFilter || "all";

    function applyLiqFilters() {
        var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        var visible = 0;
        rows.forEach(function(row) {
            var matchSearch = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
            var status = row.getAttribute('data-status') || '';
            var matchStatus = activeFilter === 'all' || status === activeFilter;
            var show = matchSearch && matchStatus;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (counterEl) counterEl.textContent = 'Mostrando ' + visible + ' de ' + totalVols + ' colaboradores';
        if (emptyRow) emptyRow.style.display = (visible === 0 && totalVols > 0) ? '' : 'none';
    }

    if (searchInput) searchInput.addEventListener('input', applyLiqFilters);
    pills.forEach(function(pill) {
        pill.addEventListener('click', function() {
            activeFilter = pill.getAttribute('data-liq-filter') || 'all';
            pills.forEach(function(p) { p.classList.remove('is-active'); });
            pill.classList.add('is-active');
            applyLiqFilters();
        });
    });
    if (rows.length) applyLiqFilters();

    // 2. Modal directo de Pre-liquidación
    function openPreviewModalFromTemplate(tpl) {
        if (!tpl || !window.SGIELModal) return false;
        var wrapper = document.createElement('div');
        wrapper.innerHTML = tpl.innerHTML;
        var footerNode = wrapper.querySelector('[data-liq-footer]');
        var footer = '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>';
        if (footerNode) {
            footer = footerNode.innerHTML;
            footerNode.parentNode.removeChild(footerNode);
        }
        window.SGIELModal.open({
            title: tpl.getAttribute('data-title') || 'Pre-liquidación',
            subtitle: tpl.getAttribute('data-subtitle') || '',
            badge: tpl.getAttribute('data-badge') || '',
            size: 'lg',
            bodyHtml: wrapper.innerHTML,
            footerHtml: footer
        });

        // Ajuste en tiempo real + envío atómico sin dejar modal abierto ni pantalla blanca
        var emitForm = document.getElementById('modal-liq-emit-form');
        var adjInput = document.getElementById('liq-ajuste-monto');
        var adjBox = document.getElementById('liq-modal-ajuste-box');
        var adjValEl = document.getElementById('liq-modal-ajuste-val');
        var totalValEl = document.getElementById('liq-modal-total-val');
        var adjErrEl = document.getElementById('liq-ajuste-error');
        var confirmBtn = document.getElementById('btn-liq-confirm-emit');

        function formatMoney(n) {
            return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function updateAdjustmentTotals() {
            if (!emitForm || !totalValEl) return true;
            var subtotal = parseFloat(emitForm.getAttribute('data-subtotal') || '0') || 0;
            var raw = adjInput ? adjInput.value.trim() : '';
            var adj = raw === '' ? 0 : parseFloat(raw);
            if (isNaN(adj)) adj = 0;
            var total = Math.round((subtotal + adj) * 100) / 100;

            if (adjBox && adjValEl) {
                if (Math.abs(adj) > 0.0001) {
                    adjBox.style.display = '';
                    adjValEl.textContent = (adj >= 0 ? '+' : '-') + formatMoney(Math.abs(adj));
                    adjValEl.style.color = adj >= 0 ? 'var(--success)' : 'var(--danger)';
                } else {
                    adjBox.style.display = 'none';
                }
            }
            totalValEl.textContent = formatMoney(Math.max(0, total));
            var valid = total >= 0;
            if (adjErrEl) {
                adjErrEl.textContent = valid ? '' : 'El ajuste negativo no puede superar el subtotal de horas.';
                adjErrEl.style.display = valid ? 'none' : 'block';
            }
            if (confirmBtn) confirmBtn.disabled = !valid;
            return valid;
        }

        if (adjInput) {
            adjInput.addEventListener('input', updateAdjustmentTotals);
            updateAdjustmentTotals();
        }

        if (emitForm && window.fetch) {
            emitForm.addEventListener('submit', function(e) {
                e.preventDefault();
                if (!updateAdjustmentTotals()) return;
                if (confirmBtn) {
                    confirmBtn.disabled = true;
                    confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Emitiendo...';
                }
                fetch(emitForm.getAttribute('action'), {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' },
                    body: new FormData(emitForm)
                })
                .then(function(res) { return res.json().catch(function() { return null; }); })
                .then(function(data) {
                    if (window.SGIELModal && window.SGIELModal.close) window.SGIELModal.close();
                    if (data && data.ok && data.pdf_url) {
                        var dl = document.createElement('a');
                        dl.href = data.pdf_url;
                        dl.style.display = 'none';
                        document.body.appendChild(dl);
                        dl.click();
                        setTimeout(function() {
                            window.location.href = data.redirect_url || window.location.pathname;
                        }, 350);
                    } else if (data && data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function() {
                    emitForm.submit();
                });
            });
        }
        return true;
    }

    var initialTpl = document.getElementById('liq-preview-tpl');
    if (initialTpl) {
        openPreviewModalFromTemplate(initialTpl);
    }

    document.querySelectorAll('.btn-liq-open').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!window.SGIELModal || !window.fetch || !window.DOMParser) return;
            e.preventDefault();
            var url = link.getAttribute('href');
            var origHtml = link.innerHTML;
            link.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Cargando...';
            fetch(url, { headers: { 'X-Requested-With': 'fetch' } })
                .then(function(res) { return res.text(); })
                .then(function(html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var tpl = doc.getElementById('liq-preview-tpl');
                    if (tpl && openPreviewModalFromTemplate(tpl)) {
                        link.innerHTML = origHtml;
                    } else {
                        window.location.href = url;
                    }
                })
                .catch(function() {
                    window.location.href = url;
                });
        });
    });

    // 3. Vista previa en modal del recibo emitido ("Ver")
    document.querySelectorAll('.btn-liq-receipt').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!window.SGIELModal) return;
            e.preventDefault();
            var url = link.getAttribute('href') || '';
            var title = link.getAttribute('data-receipt-title') || 'Recibo de Liquidación';
            window.SGIELModal.open({
                title: title,
                subtitle: 'Comprobante interno inmutable',
                badge: 'Emitido',
                size: 'lg',
                bodyHtml: '<iframe src="' + esc(url) + '" title="' + esc(title) + '" style="width:100%;height:65vh;border:1px solid var(--border);border-radius:10px;background:#fff;"></iframe>',
                footerHtml: '<a href="' + esc(url) + '" target="_blank" rel="noopener" class="btn btn-secondary" style="margin:0;text-decoration:none;"><i class="fa-solid fa-up-right-from-square mr-1"></i> Abrir aparte</a><button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
            });
        });
    });
});
