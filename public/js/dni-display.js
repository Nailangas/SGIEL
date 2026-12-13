(function (root, factory) {
    var api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    if (root && root.document) {
        root.DniDisplay = api;
        function initialize() {
            root.document.querySelectorAll('[data-dni-display]').forEach(api.attach);
        }
        if (root.document.readyState === 'loading') root.document.addEventListener('DOMContentLoaded', initialize);
        else initialize();
        new root.MutationObserver(initialize).observe(root.document.documentElement, {childList: true, subtree: true});
    }
})(typeof window !== 'undefined' ? window : null, function () {
    'use strict';
    function raw(value) {
        return /^[0-9.]*$/.test(value) ? value.replace(/\./g, '') : value;
    }
    function format(value) {
        var digits = raw(value);
        return /^[0-9]*$/.test(digits) ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : value;
    }
    function position(value, offset) {
        var prefix = offset;
        if (!prefix) return 0;
        var seen = 0;
        for (var i = 0; i < value.length; i++) {
            if (value[i] !== '.') seen++;
            if (seen === prefix) return i + 1;
        }
        return value.length;
    }
    function attach(input) {
        if (input._dniDisplay) return;
        input._dniDisplay = true;
        input.maxLength = 10;
        input.removeAttribute('minlength');
        input.pattern = '(?:[0-9]{8}|[0-9]{2}\\.[0-9]{3}\\.[0-9]{3})';
        function update() {
            var original = input.value, start = input.selectionStart, end = input.selectionEnd;
            var formatted = format(original);
            input.value = formatted;
            if (start !== null && end !== null) {
                input.setSelectionRange(position(formatted, start - (original.slice(0, start).match(/\./g) || []).length), position(formatted, end - (original.slice(0, end).match(/\./g) || []).length));
            }
        }
        input.addEventListener('keydown', function (event) {
            var start = input.selectionStart, end = input.selectionEnd;
            if (start === null || start !== end) return;
            if (event.key === 'Backspace' && start > 1 && input.value[start - 1] === '.') {
                event.preventDefault();
                input.value = input.value.slice(0, start - 2) + input.value.slice(start);
                input.setSelectionRange(start - 2, start - 2);
                update();
            } else if (event.key === 'Delete' && input.value[start] === '.' && start + 1 < input.value.length) {
                event.preventDefault();
                input.value = input.value.slice(0, start) + input.value.slice(start + 2);
                input.setSelectionRange(start, start);
                update();
            }
        });
        input.addEventListener('input', update);
        input.form.addEventListener('formdata', function (event) {
            if (!input.disabled && input.name) event.formData.set(input.name, raw(input.value));
        });
        update();
    }
    return {format: format, attach: attach};
});
