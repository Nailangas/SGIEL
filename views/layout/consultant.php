<div class="consultant no-print" data-consultant>
    <button type="button" class="consultant__launcher btn btn-accent" data-consultant-open aria-controls="consultant-panel" aria-expanded="false">✦ Consultor Asistente</button>
    <section id="consultant-panel" class="consultant__panel" aria-labelledby="consultant-title" hidden>
        <header class="consultant__header">
            <div><h2 id="consultant-title">✦ Consultor Asistente</h2><p>Consultor en preparación</p></div>
            <button type="button" class="consultant__close" data-consultant-close aria-label="Cerrar Consultor Asistente" title="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </header>
        <div class="consultant__conversation" data-consultant-conversation>
            <p class="consultant__notice"><strong>Consultor en preparación.</strong> La conexión con los datos y Ollama está pendiente; todavía no hay respuestas en vivo.</p>
            <h3>Cómo podrá ayudarle</h3>
            <p>Este espacio está preparado para explorar consultas institucionales sin interrumpir su trabajo.</p>
            <p>Puede escribir un borrador para revisar la interfaz. Al cerrar el panel se conserva; al salir, recargar o cerrar la pestaña se borra. No se envía.</p>
        </div>
        <div class="consultant__compose">
            <label for="consultant-draft">Borrador de consulta</label>
            <textarea id="consultant-draft" rows="3" placeholder="Escriba aquí su consulta"></textarea>
            <p role="status">Sin conexión: no se envían consultas.</p>
        </div>
    </section>
</div>
