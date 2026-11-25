<!-- Modal Global Reutilizable S.G.I.E.L. -->
<div id="sgiel-global-modal-backdrop" class="glass-modal-backdrop" role="presentation" aria-hidden="true" data-csrf="<?= escape(function_exists('csrfToken') ? csrfToken() : (string)($_SESSION['csrf'] ?? '')) ?>">
    <div id="sgiel-global-modal" class="glass-modal glass-modal--md" role="dialog" aria-modal="true" aria-labelledby="sgiel-modal-title" tabindex="-1">
        <header class="glass-modal__header">
            <div class="glass-modal__heading">
                <div class="glass-modal__title-row">
                    <h2 id="sgiel-modal-title" class="glass-modal__title">Detalle</h2>
                    <span id="sgiel-modal-badge" class="glass-modal__badge" hidden></span>
                </div>
                <p id="sgiel-modal-subtitle" class="glass-modal__subtitle" hidden></p>
            </div>
            <button type="button" id="sgiel-modal-close-btn" class="glass-modal__close" data-sgiel-modal-close aria-label="Cerrar ventana modal">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div id="sgiel-modal-body" class="glass-modal__body"></div>
        <footer id="sgiel-modal-footer" class="glass-modal__footer" hidden></footer>
    </div>
</div>
