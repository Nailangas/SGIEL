        </div>
        <?php if (!empty($modalFooterHtml)): ?>
        <footer class="glass-modal__footer"><?= $modalFooterHtml ?></footer>
        <?php endif; ?>
    </div>
</div>
<?php if ($modalCloseUrl !== ''): ?>
<script>
(function() {
    var backdrop = document.querySelector('.js-route-modal-backdrop');
    if (!backdrop) return;
    var closeUrl = backdrop.getAttribute('data-close-url');
    if (!closeUrl) return;
    document.body.classList.add('sgiel-modal-open');
    backdrop.addEventListener('click', function(e) {
        if (e.target === backdrop) window.location.href = closeUrl;
    });
    document.addEventListener('keydown', function(e) {
        var globalBackdrop = document.getElementById('sgiel-global-modal-backdrop');
        if (globalBackdrop && globalBackdrop.classList.contains('is-open')) return;
        if (e.key === 'Escape' || e.key === 'Esc') window.location.href = closeUrl;
    });
})();
</script>
<?php endif; ?>
<?php if (!empty($hasRouteLayout)): ?>
<?php require __DIR__ . '/footer.php'; ?>
<?php else: ?>
</main>
</body>
</html>
<?php endif; ?>
