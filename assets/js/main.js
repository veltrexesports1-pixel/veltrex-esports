/* VELTREX ESPORTS — global UI interactions (vanilla JS, no frameworks) */
(function () {
    'use strict';

    var header = document.getElementById('site-header');
    var navToggle = document.getElementById('nav-toggle');
    var mainNav = document.getElementById('main-nav');

    // Sticky header shadow on scroll
    function onScroll() {
        if (!header) return;
        if (window.scrollY > 12) header.classList.add('scrolled');
        else header.classList.remove('scrolled');
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Mobile menu
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function () {
            var open = mainNav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        // Close on link click (mobile)
        mainNav.addEventListener('click', function (ev) {
            var link = ev.target.closest('a');
            if (!link) return;
            // Accordion for dropdown parents on mobile
            if (window.innerWidth <= 900) {
                var item = link.closest('.nav-item');
                if (item && item.classList.contains('has-dropdown') && link.classList.contains('nav-link')) {
                    // allow navigation to page; still toggle dropdown
                }
            }
            if (window.innerWidth <= 900 && !link.closest('.dropdown')) {
                mainNav.classList.remove('open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                mainNav.classList.remove('open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Dropdown accordion on mobile (tap parent toggles)
    document.querySelectorAll('.nav-item.has-dropdown > .nav-link').forEach(function (link) {
        link.addEventListener('click', function (ev) {
            if (window.innerWidth <= 900) {
                var item = link.closest('.nav-item');
                // Only prevent navigation if it has children and user taps caret area; simpler: toggle + still navigate
                item.classList.toggle('open');
                link.setAttribute('aria-expanded', item.classList.contains('open') ? 'true' : 'false');
            }
        });
    });

    // Reveal on scroll
    var revealEls = document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale, .stagger');
    if ('IntersectionObserver' in window && revealEls.length) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
        revealEls.forEach(function (el) { io.observe(el); });
    } else {
        revealEls.forEach(function (el) { el.classList.add('in'); });
    }

    // Animated number counters (stats)
    var counters = document.querySelectorAll('[data-count]');
    function animateCount(el) {
        var target = parseFloat(el.getAttribute('data-count')) || 0;
        var duration = 1400;
        var start = null;
        var decimals = (el.getAttribute('data-count').split('.')[1] || '').length;
        function step(ts) {
            if (start === null) start = ts;
            var progress = Math.min((ts - start) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            var value = target * eased;
            el.textContent = decimals ? value.toFixed(decimals) : Math.floor(value).toLocaleString();
            if (progress < 1) requestAnimationFrame(step);
            else el.textContent = decimals ? target.toFixed(decimals) : target.toLocaleString();
        }
        requestAnimationFrame(step);
    }
    if ('IntersectionObserver' in window && counters.length) {
        var co = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) { animateCount(entry.target); co.unobserve(entry.target); }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { co.observe(el); });
    }

    // Confirm dialogs for destructive actions (progressive enhancement)
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!(form instanceof HTMLFormElement)) return;
        var msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { ev.preventDefault(); return; }
        // prevent double submit
        var btn = form.querySelector('button[type="submit"], input[type="submit"]');
        if (btn && !form.hasAttribute('data-no-lock')) {
            // re-enable shortly in case of validation block
            setTimeout(function () { btn.disabled = false; }, 4000);
        }
    });

    // Confirm links
    document.addEventListener('click', function (ev) {
        var el = ev.target.closest('[data-confirm]');
        if (el && el.tagName === 'A') {
            if (!window.confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
        }
    });

    // Toast helper
    window.vtxToast = function (message, type) {
        var t = document.createElement('div');
        t.className = 'toast flash-' + (type || 'info');
        t.textContent = message;
        document.body.appendChild(t);
        setTimeout(function () { t.remove(); }, 3200);
    };
})();
