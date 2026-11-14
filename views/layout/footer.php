<footer style="margin-top: 3rem; padding-top: 1.5rem; border-top: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <?php if (isset($_SESSION['user_id'])): ?>
    <form method="post" action="<?= escape(BASE_PATH) ?>/logout" style="margin: 0;">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <button type="submit" class="btn-secondary" style="margin: 0; padding: 0.45rem 1rem;"><i class="fa-solid fa-arrow-right-from-bracket mr-1"></i> Cerrar sesión</button>
    </form>
    <?php else: ?>
    <div></div>
    <?php endif; ?>
    <p style="margin: 0; font-size: 0.85rem; color: var(--text-muted);">
        S.G.I.E.L. &bull; Versión 1.0 &bull; Fundación "Esperanza de Luz" (Posadas, Misiones)
    </p>
</footer>
</main>
</body>
</html>
