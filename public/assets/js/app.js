/* ============================================================
   BEST COPY CENTER - Global UI helpers
   ============================================================ */
(function () {
    'use strict';

    const BCC = window.BCC || {};
    window.BCC = BCC;

    BCC.baseUrl = (BCC.baseUrl || '').replace(/\/$/, '');
    BCC.escapeHtml = function (value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    BCC.formatRupiah = function (number) {
        const n = Number(number) || 0;
        return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(n);
    };

    BCC.formatNumber = function (number) {
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(number) || 0);
    };

    BCC.debounce = function (fn, delay) {
        let timer;
        return function () {
            const args = arguments;
            const context = this;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(context, args); }, delay);
        };
    };

    function iconSvg(name) {
        return '<svg class="icon" aria-hidden="true"><use href="#i-' + name + '"></use></svg>';
    }

    BCC.toast = function (type, message, timeout) {
        const wrap = document.getElementById('toastWrap');
        if (!wrap) return;
        const iconName = type === 'success' ? 'check' : (type === 'error' ? 'alert' : 'info');
        const el = document.createElement('div');
        el.className = 'toast toast-' + (type || 'info');
        el.setAttribute('role', 'status');
        el.innerHTML = iconSvg(iconName) + '<div>' + BCC.escapeHtml(message) + '</div>';
        wrap.appendChild(el);
        const remove = function () {
            if (!el.parentNode) return;
            el.classList.add('hide');
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 260);
        };
        el.addEventListener('click', remove);
        setTimeout(remove, timeout || 4800);
    };

    BCC.setLoading = function (button, loading, loadingText) {
        if (!button) return;
        if (loading) {
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.classList.add('is-loading');
            button.innerHTML = '<span class="spinner"></span> ' + BCC.escapeHtml(loadingText || 'Memproses…');
        } else {
            button.disabled = false;
            button.classList.remove('is-loading');
            if (button.dataset.originalHtml) {
                button.innerHTML = button.dataset.originalHtml;
                delete button.dataset.originalHtml;
            }
        }
    };

    /**
     * Fetch API wrapper with CSRF and JSON parsing.
     */
    BCC.api = async function (path, options) {
        options = options || {};
        const url = /^https?:\/\//i.test(path) ? path : BCC.baseUrl + '/' + String(path).replace(/^\//, '');
        const method = (options.method || 'GET').toUpperCase();
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }, options.headers || {});

        if (method !== 'GET' && method !== 'HEAD') {
            headers['X-CSRF-Token'] = BCC.csrf || '';
        }

        let body = options.body;
        if (body && !(body instanceof FormData) && typeof body === 'object') {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        const response = await fetch(url, {
            method: method,
            headers: headers,
            body: body,
            credentials: 'same-origin'
        });

        let payload = null;
        const contentType = response.headers.get('content-type') || '';
        if (contentType.indexOf('application/json') !== -1) {
            try { payload = await response.json(); } catch (e) { payload = null; }
        } else {
            try { payload = await response.text(); } catch (e) { payload = null; }
        }

        if (response.status === 401) {
            BCC.toast('error', (payload && payload.message) || 'Sesi Anda telah berakhir. Silakan login kembali.', 3500);
            setTimeout(function () { window.location.href = BCC.baseUrl + '/login'; }, 1200);
            throw new Error('Unauthorized');
        }

        if (!response.ok || (payload && payload.success === false)) {
            const message = (payload && payload.message) ? payload.message : 'Terjadi kesalahan. Silakan coba lagi.';
            const error = new Error(message);
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    };

    /* ---------- Sidebar ---------- */
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const sidebarToggle = document.getElementById('sidebarToggle');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('open');
        if (backdrop) backdrop.classList.add('show');
        document.body.classList.add('nav-open');
    }
    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
        document.body.classList.remove('nav-open');
    }
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            if (sidebar && sidebar.classList.contains('open')) closeSidebar();
            else openSidebar();
        });
    }
    if (backdrop) backdrop.addEventListener('click', closeSidebar);
    if (sidebar) {
        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 1080) closeSidebar();
            });
        });
    }
    window.addEventListener('resize', function () {
        if (window.innerWidth > 1080) closeSidebar();
    });

    /* ---------- User dropdown ---------- */
    const userMenu = document.getElementById('userMenu');
    const userButton = document.getElementById('userMenuButton');
    if (userButton && userMenu) {
        userButton.addEventListener('click', function (event) {
            event.stopPropagation();
            const open = userMenu.classList.toggle('open');
            userButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (event) {
            if (!userMenu.contains(event.target)) {
                userMenu.classList.remove('open');
                userButton.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* ---------- Modal engine ---------- */
    const openModals = [];

    BCC.openModal = function (id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        if (openModals.indexOf(id) === -1) openModals.push(id);
        if (userMenu) {
            userMenu.classList.remove('open');
            if (userButton) userButton.setAttribute('aria-expanded', 'false');
        }
        const autofocus = modal.querySelector('[autofocus]');
        if (autofocus) setTimeout(function () { autofocus.focus(); }, 80);
    };

    BCC.closeModal = function (id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        const index = openModals.indexOf(id);
        if (index !== -1) openModals.splice(index, 1);
        if (openModals.length === 0) document.body.classList.remove('modal-open');
    };

    BCC.closeAllModals = function () {
        Array.from(document.querySelectorAll('.modal.open')).forEach(function (modal) {
            BCC.closeModal(modal.id);
        });
    };

    document.addEventListener('click', function (event) {
        const opener = event.target.closest('[data-open-modal]');
        if (opener) {
            event.preventDefault();
            BCC.openModal(opener.getAttribute('data-open-modal'));
            return;
        }
        const closer = event.target.closest('[data-close-modal]');
        if (closer) {
            const modal = closer.closest('.modal');
            if (modal) BCC.closeModal(modal.id);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && openModals.length) {
            BCC.closeModal(openModals[openModals.length - 1]);
        }
    });

    /* ---------- Confirm dialog ---------- */
    let confirmResolver = null;
    const confirmModal = document.getElementById('confirmModal');
    const confirmTitle = document.getElementById('confirmTitle');
    const confirmMessage = document.getElementById('confirmMessage');
    const confirmButton = document.getElementById('confirmButton');

    function resolveConfirm(value) {
        if (confirmModal) BCC.closeModal('confirmModal');
        if (confirmResolver) {
            const resolver = confirmResolver;
            confirmResolver = null;
            resolver(value);
        }
    }

    BCC.confirm = function (options) {
        options = options || {};
        if (!confirmModal) return Promise.resolve(window.confirm(options.message || 'Apakah Anda yakin?'));
        if (confirmTitle) confirmTitle.textContent = options.title || 'Konfirmasi';
        if (confirmMessage) confirmMessage.textContent = options.message || 'Apakah Anda yakin?';
        if (confirmButton) {
            confirmButton.textContent = options.confirmText || 'Ya, Lanjutkan';
            confirmButton.className = 'btn ' + (options.tone === 'primary' ? 'btn-primary' : 'btn-danger');
        }
        BCC.openModal('confirmModal');
        return new Promise(function (resolve) {
            confirmResolver = resolve;
        });
    };

    if (confirmButton) {
        confirmButton.addEventListener('click', function () { resolveConfirm(true); });
    }
    document.querySelectorAll('[data-confirm-cancel]').forEach(function (el) {
        el.addEventListener('click', function () { resolveConfirm(false); });
    });

    /* ---------- Login form ---------- */
    const togglePassword = document.getElementById('togglePassword');
    if (togglePassword) {
        const passwordInput = document.getElementById('password');
        const eyeShow = togglePassword.querySelector('.eye-show');
        const eyeHide = togglePassword.querySelector('.eye-hide');
        togglePassword.addEventListener('click', function () {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePassword.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
            if (eyeShow) eyeShow.hidden = isPassword;
            if (eyeHide) eyeHide.hidden = !isPassword;
        });
    }

    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        const loginButton = document.getElementById('loginButton');

        const showFieldError = function (name, message) {
            const el = loginForm.querySelector('[data-error-for="' + name + '"]');
            if (el) {
                el.textContent = message;
                el.classList.add('show');
            }
        };
        const clearFieldError = function (name) {
            const el = loginForm.querySelector('[data-error-for="' + name + '"]');
            if (el) {
                el.textContent = '';
                el.classList.remove('show');
            }
        };

        [usernameInput, passwordInput].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', function () { clearFieldError(input.name); });
        });

        loginForm.addEventListener('submit', function (event) {
            let valid = true;
            if (!usernameInput.value.trim()) {
                showFieldError('username', 'Username wajib diisi.');
                valid = false;
            }
            if (!passwordInput.value) {
                showFieldError('password', 'Password wajib diisi.');
                valid = false;
            }
            if (!valid) {
                event.preventDefault();
                return;
            }
            if (loginButton) {
                loginButton.disabled = true;
                loginButton.classList.add('loading');
                loginButton.querySelector('.btn-label').textContent = 'Memproses…';
            }
        });

        document.querySelectorAll('[data-demo-user]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                usernameInput.value = chip.getAttribute('data-demo-user');
                passwordInput.value = chip.getAttribute('data-demo-pass');
                clearFieldError('username');
                clearFieldError('password');
                usernameInput.focus();
            });
        });
    }

    /* ---------- Global search behavior for simple tables ---------- */
    BCC.filterRows = function (selector, predicate) {
        document.querySelectorAll(selector).forEach(function (row) {
            row.hidden = !predicate(row);
        });
    };

    /* ---------- Initial flashes ---------- */
    document.addEventListener('DOMContentLoaded', function () {
        if (Array.isArray(BCC.flashes)) {
            BCC.flashes.forEach(function (flash, index) {
                setTimeout(function () {
                    BCC.toast(flash.type === 'error' ? 'error' : (flash.type === 'success' ? 'success' : 'info'), flash.message);
                }, index * 250);
            });
        }
    });
})();
