/* VELTREX STORE — product gallery, size/color selectors, quantity, cart count */
(function () {
    'use strict';

    // ---- Product image gallery ----
    document.querySelectorAll('[data-gallery]').forEach(function (gallery) {
        var main = gallery.querySelector('[data-gallery-main]');
        var thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
        thumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                var src = thumb.getAttribute('data-gallery-thumb');
                if (main && src) {
                    main.src = src;
                    // mirror logo-class state
                    main.classList.toggle('is-logo', thumb.classList.contains('is-logo'));
                }
                thumbs.forEach(function (t) { t.classList.remove('active'); });
                thumb.classList.add('active');
            });
        });
    });

    // ---- Option selectors (size / color) ----
    document.querySelectorAll('[data-option-group]').forEach(function (group) {
        var hidden = document.querySelector(group.getAttribute('data-option-group'));
        group.querySelectorAll('button[data-value]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.classList.contains('disabled')) return;
                group.querySelectorAll('button').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                if (hidden) hidden.value = btn.getAttribute('data-value');
            });
        });
    });

    // ---- Quantity stepper ----
    document.querySelectorAll('[data-qty]').forEach(function (qty) {
        var input = qty.querySelector('input');
        var dec = qty.querySelector('[data-qty-dec]');
        var inc = qty.querySelector('[data-qty-inc]');
        var max = parseInt(qty.getAttribute('data-qty-max'), 10);
        function clamp() {
            var v = parseInt(input.value, 10);
            if (isNaN(v) || v < 1) v = 1;
            if (!isNaN(max) && max >= 0 && v > max) v = Math.max(1, max);
            input.value = v;
        }
        if (dec) dec.addEventListener('click', function () { input.value = (parseInt(input.value, 10) || 1) - 1; clamp(); });
        if (inc) inc.addEventListener('click', function () { input.value = (parseInt(input.value, 10) || 1) + 1; clamp(); });
        input.addEventListener('change', clamp);
    });

    // ---- Cart count badge from server-rendered value / localStorage fallback ----
    function refreshCartCount() {
        var badge = document.getElementById('cart-count');
        if (!badge) return;
        // server renders count; nothing else needed
    }
    refreshCartCount();

    // ---- Prevent submitting store forms without required selections ----
    document.querySelectorAll('form[data-require-option]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var requirements = form.getAttribute('data-require-option').split(',');
            for (var i = 0; i < requirements.length; i++) {
                var field = form.querySelector('[name="' + requirements[i].trim() + '"]');
                if (field && field.tagName === 'INPUT' && field.type === 'hidden' && !field.value) {
                    ev.preventDefault();
                    window.vtxToast ? window.vtxToast('Please choose a ' + requirements[i].trim() + '.', 'error') : alert('Please choose a ' + requirements[i].trim() + '.');
                    return;
                }
            }
        });
    });
})();
