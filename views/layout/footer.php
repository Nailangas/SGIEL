<!-- Pie de página con plantitas y brotes SVG animados: "Cuidar es Hacer Crecer" -->
<footer class="garden-footer">
    <div style="display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
        <!-- Grupo Izquierdo de Plantitas Creciendo SVG -->
        <div style="display: flex; align-items: flex-end; gap: 0.65rem;">
            <svg class="sprout-grow" style="width: 32px; height: 38px; color: #10B981;" viewBox="0 0 36 40" fill="none">
                <path d="M18 38V18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M18 24C10 24 6 18 6 12C12 12 18 16 18 24Z" fill="#10B981"/>
                <path d="M18 20C26 20 30 14 30 8C24 8 18 12 18 20Z" fill="#34D399"/>
            </svg>
            <svg class="sprout-grow-delayed" style="width: 26px; height: 32px; color: #4A235A;" viewBox="0 0 36 40" fill="none">
                <path d="M18 38V20" stroke="#059669" stroke-width="2.2" stroke-linecap="round"/>
                <circle cx="18" cy="14" r="5" fill="#A855F7"/>
                <circle cx="18" cy="14" r="2" fill="#FDE047"/>
            </svg>
            <svg class="sprout-grow" style="width: 28px; height: 34px; color: #f59e0b;" viewBox="0 0 36 40" fill="none">
                <path d="M18 38V22" stroke="#d97706" stroke-width="2.2" stroke-linecap="round"/>
                <path d="M18 22C13 18 9 14 11 9C15 9 17 14 18 22Z" fill="#FBBF24"/>
                <circle cx="18" cy="9" r="3.5" fill="#F43F5E"/>
            </svg>
        </div>

        <!-- Centro: Mensaje Institucional de Desarrollo Infantil y Huerta -->
        <div style="text-align: center; flex: 1; min-width: 280px;">
            <span style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.84rem; font-weight: 800; color: #4A235A; background: rgba(255,255,255,0.9); padding: 0.45rem 1.15rem; border-radius: 999px; border: 1.5px solid #d8b4fe; box-shadow: 0 2px 6px rgba(74,35,90,0.08);">
                <i class="fa-solid fa-sun" style="color: #f59e0b;"></i>
                &ldquo;Sembrar en la huerta y acompañar en la sala es lo mismo: dar luz, agua limpia y tiempo para crecer&rdquo;
                <i class="fa-solid fa-seedling" style="color: #10b981;"></i>
            </span>
        </div>

        <!-- Grupo Derecho de Plantitas Creciendo SVG -->
        <div style="display: flex; align-items: flex-end; gap: 0.65rem;">
            <svg class="sprout-grow" style="width: 26px; height: 32px; color: #8B5CF6;" viewBox="0 0 36 40" fill="none">
                <path d="M18 38V21" stroke="#059669" stroke-width="2.2" stroke-linecap="round"/>
                <circle cx="18" cy="13" r="4.5" fill="#A855F7"/>
                <circle cx="18" cy="13" r="1.8" fill="#FDE047"/>
            </svg>
            <svg class="sprout-grow-delayed" style="width: 30px; height: 36px; color: #059669;" viewBox="0 0 36 40" fill="none">
                <path d="M18 38V16" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M18 22C11 22 7 16 7 11C13 11 18 15 18 22Z" fill="#059669"/>
                <path d="M18 17C25 17 29 11 29 6C23 6 18 10 18 17Z" fill="#10B981"/>
            </svg>
            <svg class="sprout-grow" style="width: 24px; height: 30px; color: #d97706;" viewBox="0 0 36 40" fill="none">
                <path d="M18 38V21" stroke="#059669" stroke-width="2.2" stroke-linecap="round"/>
                <circle cx="18" cy="15" r="4.5" fill="#F59E0B"/>
            </svg>
        </div>
    </div>

    <!-- Controles de Sesión y Pie Institucional -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding-top: 0.75rem; border-top: 1px solid rgba(216, 180, 254, 0.4); font-size: 0.85rem;">
        <?php if (isset($_SESSION['user_id'])): ?>
        <form method="post" action="<?= escape(BASE_PATH) ?>/logout" style="margin: 0;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <button type="submit" class="btn-secondary" style="margin: 0; padding: 0.4rem 0.95rem; font-size: 0.82rem; font-weight: 700; border-radius: 8px;">
                <i class="fa-solid fa-arrow-right-from-bracket mr-1"></i> Cerrar sesión
            </button>
        </form>
        <?php else: ?>
        <div></div>
        <?php endif; ?>

        <p style="margin: 0; font-size: 0.82rem; font-weight: 600;">
            S.G.I.E.L. &bull; Sistema de Gestión Integral &bull; Fundación "Esperanza de Luz" — Jardín Maternal "Rayito de Luz" y Huerta Educativa &bull; Posadas, Misiones &bull; Resguardo Institucional y Protección de Datos Personales (Ley N.º 25.326)
        </p>
    </div>
</footer>
</main>
</body>
</html>
