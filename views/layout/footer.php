</main>
</div>

<!-- Pie de página institucional estructural (sticky footer) -->
<footer class="institutional-footer no-print">
    <div class="institutional-footer__inner">
        <div class="institutional-footer__top">
            <!-- Centro: Mensaje Institucional de Desarrollo Infantil y Huerta -->
            <div class="institutional-footer__quote-wrap">
                <span class="institutional-footer__quote-pill">
                    <i class="fa-solid fa-sun" style="color: #f59e0b;"></i>
                    <span id="daily-botanical-quote">&ldquo;Sembrar en la huerta y acompañar en la sala es lo mismo: dar luz, agua limpia y tiempo para crecer&rdquo;</span>
                    <i class="fa-solid fa-seedling" style="color: #10b981;"></i>
                </span>
            </div>
        </div>

        <!-- Crédito Institucional -->
        <div class="institutional-footer__credit">
            <p class="institutional-footer__credit-text">
                S.G.I.E.L. &bull; Sistema de Gestión Integral &bull; Fundación "Esperanza de Luz" — Actividades Educativas, Comunitarias y Formativas &bull; Posadas, Misiones &bull; Resguardo Institucional y Protección de Datos Personales (Ley N.º 25.326)
            </p>
        </div>
    </div>
</footer>
<?php if (!empty($showConsultant)): require __DIR__ . '/consultant.php'; endif; ?>
<?php require __DIR__ . '/modal.php'; ?>
</body>
</html>
