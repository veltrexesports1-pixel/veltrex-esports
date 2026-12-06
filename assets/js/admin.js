/* VELTREX ADMIN — dashboard interactions */
(function () {
    'use strict';

    // Mobile sidebar
    var toggle = document.getElementById('admin-mobile-toggle');
    var sidebar = document.getElementById('admin-sidebar');
    var scrim = document.getElementById('admin-scrim');
    function closeSidebar() { if (sidebar) sidebar.classList.remove('open'); if (scrim) scrim.remove(); }
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (sidebar.classList.contains('open')) {
                scrim = document.createElement('div');
                scrim.className = 'admin-scrim';
                scrim.id = 'admin-scrim';
                scrim.addEventListener('click', closeSidebar);
                document.body.appendChild(scrim);
            } else { closeSidebar(); }
        });
    }

    // Confirmation dialogs (native <dialog> fallback to confirm())
    document.addEventListener('click', function (ev) {
        var trigger = ev.target.closest('[data-confirm-dialog]');
        if (!trigger) return;
        var dialogId = trigger.getAttribute('data-confirm-dialog');
        var dialog = document.getElementById(dialogId);
        if (dialog && typeof dialog.showModal === 'function') {
            ev.preventDefault();
            // wire confirm button to submit the originating form
            var form = trigger.closest('form');
            var confirmBtn = dialog.querySelector('[data-dialog-confirm]');
            if (confirmBtn) {
                confirmBtn.onclick = function () {
                    dialog.close();
                    if (form) { form.submit(); }
                    else if (trigger.tagName === 'A') { window.location.href = trigger.href; }
                };
            }
            var cancelBtn = dialog.querySelector('[data-dialog-cancel]');
            if (cancelBtn) cancelBtn.onclick = function () { dialog.close(); };
            dialog.showModal();
        }
    });

    // Status-change selects auto-submit forms
    document.querySelectorAll('form[data-autosubmit]').forEach(function (form) {
        form.querySelectorAll('select').forEach(function (sel) {
            sel.addEventListener('change', function () { form.submit(); });
        });
    });

    // Filter/search forms auto-submit on change
    document.querySelectorAll('form[data-filter]').forEach(function (form) {
        form.querySelectorAll('select').forEach(function (sel) {
            sel.addEventListener('change', function () { form.submit(); });
        });
    });
})();
