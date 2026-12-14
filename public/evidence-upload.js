(function (root, factory) {
    'use strict';
    var api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    if (root && root.document) {
        var input = root.document.getElementById('evidence-file');
        if (input) api.attach(input, input.form, root.document.getElementById('evidence-status'), root.document.getElementById('evidence-preview'), root);
    }
})(typeof window !== 'undefined' ? window : null, function () {
    'use strict';
    function attach(input, form, status, image, page) {
        var reader = null, generation = 0;
        function clear() {
            generation++;
            if (reader) { var pending = reader; reader = null; pending.abort(); }
            image.removeAttribute('src');
            image.hidden = true;
            status.textContent = '';
            input.setCustomValidity('');
        }
        input.addEventListener('change', function () {
            clear();
            var file = input.files[0];
            if (!file) return;
            var types = {pdf: 'application/pdf', png: 'image/png', jpg: 'image/jpeg', jpeg: 'image/jpeg'};
            var match = /\.(pdf|png|jpg|jpeg)$/.exec(file.name.toLowerCase());
            var expected = match && types[match[1]];
            var error = '';
            if (!file.size) error = 'El archivo está vacío.';
            else if (file.size > 5 * 1024 * 1024) error = 'El archivo supera el límite de 5 MiB.';
            else if (!expected || (file.type && file.type !== expected)) error = 'Elegí un archivo PDF, JPG o PNG válido.';
            if (error) {
                input.setCustomValidity(error);
                status.textContent = error;
                return;
            }
            status.textContent = file.name + ' — ' + (file.size / 1048576).toFixed(2) + ' MiB';
            if (expected !== 'application/pdf') {
                var selected = generation;
                reader = new page.FileReader();
                reader.onload = function () {
                    if (selected !== generation) return;
                    image.src = this.result;
                    image.hidden = false;
                    reader = null;
                };
                reader.onerror = function () {
                    if (selected !== generation) return;
                    reader = null;
                    status.textContent = file.name + ' — No se pudo mostrar la vista previa.';
                };
                reader.readAsDataURL(file);
            }
        });
        form.addEventListener('reset', clear);
        page.addEventListener('pagehide', clear);
    }
    return {attach: attach};
});
