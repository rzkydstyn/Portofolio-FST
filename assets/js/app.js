/* PortoFST — shared interactions */
(function () {
    'use strict';

    const app = window.PORTOFST || {};

    function showToast(message, type) {
        let wrap = document.getElementById('pfToastWrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'pfToastWrap';
            wrap.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            wrap.style.zIndex = '2055';
            document.body.appendChild(wrap);
        }

        const el = document.createElement('div');
        el.className = 'toast align-items-center border-0 shadow';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-live', 'polite');
        el.setAttribute('aria-atomic', 'true');
        const isDanger = type === 'danger';
        el.innerHTML =
            '<div class="d-flex text-white ' + (isDanger ? 'bg-danger' : 'bg-dark') + ' rounded-3 overflow-hidden">' +
            '<div class="toast-body d-flex align-items-center gap-2">' +
            '<i class="bi ' + (isDanger ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill') + '"></i>' +
            '<span></span></div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
            '</div>';
        el.querySelector('span').textContent = message;
        wrap.appendChild(el);
        const toast = new bootstrap.Toast(el, { delay: 2800 });
        el.addEventListener('hidden.bs.toast', () => el.remove());
        toast.show();
    }

    window.pfToast = showToast;

    // Confirmation for forms / links marked with data-confirm.
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const message = form.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
    });

    // Copy to clipboard buttons.
    document.addEventListener('click', async function (event) {
        const trigger = event.target.closest('[data-copy]');
        if (!trigger) return;

        event.preventDefault();
        const value = trigger.getAttribute('data-copy');
        try {
            await navigator.clipboard.writeText(value);
            showToast(app.copied || 'Copied!');
        } catch (error) {
            const area = document.createElement('textarea');
            area.value = value;
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            document.execCommand('copy');
            area.remove();
            showToast(app.copied || 'Copied!');
        }
    });

    // Password visibility toggles.
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            const target = document.querySelector(button.getAttribute('data-toggle-password'));
            if (!target) return;
            const type = target.getAttribute('type') === 'password' ? 'text' : 'password';
            target.setAttribute('type', type);
            const icon = button.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', type === 'password');
                icon.classList.toggle('bi-eye-slash', type === 'text');
            }
            button.setAttribute('aria-label', type === 'password' ? 'Show password' : 'Hide password');
        });
    });

    // Print buttons.
    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            window.print();
        });
    });

    // Show selected filename in custom file inputs.
    document.querySelectorAll('.js-file-input').forEach(function (input) {
        input.addEventListener('change', function () {
            const target = document.querySelector(input.getAttribute('data-file-label'));
            if (target && input.files && input.files[0]) {
                target.textContent = input.files[0].name;
            }
        });
    });

    // Auto-dismiss regular flash messages.
    document.querySelectorAll('.flash-stack .alert').forEach(function (alertEl) {
        window.setTimeout(function () {
            if (!document.body.contains(alertEl)) return;
            const instance = bootstrap.Alert.getOrCreateInstance(alertEl);
            instance.close();
        }, 9000);
    });

    // Bootstrap tooltips.
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
        new bootstrap.Tooltip(element);
    });

    // Close the mobile navbar after a link is clicked.
    const publicNav = document.getElementById('publicNavbar');
    if (publicNav) {
        publicNav.querySelectorAll('a.nav-link, .dropdown-item').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.matchMedia('(max-width: 991.98px)').matches && publicNav.classList.contains('show')) {
                    bootstrap.Collapse.getOrCreateInstance(publicNav).hide();
                }
            });
        });
    }
})();
