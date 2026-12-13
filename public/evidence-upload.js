(function (root, factory) {
    'use strict';
    var api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    if (root && root.document) {
        var input = root.document.getElementById('evidence-file');
        if (input) api.attach(input, input.form, root.document.getElementById('evidence-status'), root.document.getElementById('evidence-preview'), root, root.URL);
    }
})(typeof window !== 'undefined' ? window : null, function () {
    'use strict';
    function attach(input, form, status, image, page, urls) {
        var currentUrl = null;
        function clear() {
            if (currentUrl) urls.revokeObjectURL(currentUrl);
            currentUrl = null;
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
            if (expected !== 'application/pdf' && urls && urls.createObjectURL) {
                currentUrl = urls.createObjectURL(file);
                image.src = currentUrl;
                image.hidden = false;
            }
        });
        form.addEventListener('reset', clear);
        page.addEventListener('pagehide', clear);
    }
    return {attach: attach};
});
