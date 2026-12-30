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
        var minDigits = parseInt(input.getAttribute ? (input.getAttribute('data-dni-min') || '') : '', 10);
        var maxDigits = parseInt(input.getAttribute ? (input.getAttribute('data-dni-max') || '') : '', 10);
        if (!(minDigits >= 1 && minDigits <= 15)) minDigits = 8;
        if (!(maxDigits >= minDigits && maxDigits <= 15)) maxDigits = Math.max(8, minDigits);
        var maxDots = Math.floor((maxDigits - 1) / 3);
        input.maxLength = maxDigits + maxDots;
        input.removeAttribute('minlength');
        input.pattern = (minDigits === 8 && maxDigits === 8)
            ? '(?:[0-9]{8}|[0-9]{2}\\.[0-9]{3}\\.[0-9]{3})'
            : '[0-9.]{' + minDigits + ',' + (maxDigits + maxDots) + '}';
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
        if (input.form) {
            input.form.addEventListener('formdata', function (event) {
                if (!input.disabled && input.name) event.formData.set(input.name, raw(input.value));
            });
        }
        update();
    }
    return {format: format, attach: attach};
});
