<div class="consultant no-print" data-consultant>
    <button type="button" class="consultant__launcher btn btn-accent" data-consultant-open aria-controls="consultant-panel" aria-expanded="false">✦ Consultor Asistente</button>
    <section id="consultant-panel" class="consultant__panel" aria-labelledby="consultant-title" hidden>
        <header class="consultant__header">
            <div><h2 id="consultant-title">✦ Consultor Asistente</h2><p>Consultas institucionales y guía de uso</p></div>
            <button type="button" class="consultant__close" data-consultant-close aria-label="Cerrar Consultor Asistente" title="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </header>
        <div class="consultant__conversation" data-consultant-conversation aria-label="Conversación"></div>
        <form class="consultant__compose" data-consultant-form action="<?= escape(BASE_PATH . '/consultor-asistente/consultar') ?>" method="post">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <label for="consultant-draft">Consulta</label>
            <textarea id="consultant-draft" name="question" rows="3" placeholder="Escriba aquí su consulta" required></textarea>
            <button type="submit" data-consultant-send>Enviar</button>
            <p role="status" data-consultant-status></p>
        </form>
    </section>
</div>
