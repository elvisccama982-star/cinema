/* CineEstación SaaS shell interactions. No AdminLTE navigation runtime required. */
(function () {
    'use strict';

    var accentLabels = {
        morado: 'Morado',
        fucsia: 'Fucsia',
        oceano: 'Océano',
        esmeralda: 'Esmeralda',
        azul: 'Azul',
        cielo: 'Cielo',
        lima: 'Lima',
        ambar: 'Ámbar',
        naranja: 'Naranja',
        rosa: 'Rosa',
        elegante: 'Elegante'
    };

    function safeStorageSet(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (error) {
            // La preferencia visual es opcional; el panel sigue funcionando.
        }
    }

    function closeSidebar() {
        document.body.classList.remove('hp-sidebar-open');
        var toggle = document.querySelector('[data-hp-sidebar-toggle]');
        if (toggle) {
            toggle.setAttribute('aria-expanded', 'false');
        }
    }

    function bootSidebar() {
        var toggle = document.querySelector('[data-hp-sidebar-toggle]');
        var closeButtons = document.querySelectorAll('[data-hp-sidebar-close]');

        if (toggle) {
            toggle.addEventListener('click', function () {
                var open = document.body.classList.toggle('hp-sidebar-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        closeButtons.forEach(function (button) {
            button.addEventListener('click', closeSidebar);
        });

        document.querySelectorAll('.hp-sidebar a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) {
                    closeSidebar();
                }
            });
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) {
                closeSidebar();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeSidebar();
                document.querySelectorAll('.hp-popover[open]').forEach(function (popover) {
                    popover.removeAttribute('open');
                });
            }
        });
    }

    function bootAppearance() {
        var root = document.documentElement;
        var body = document.body;
        var summary = document.getElementById('hp-appearance-summary');
        var modeButtons = document.querySelectorAll('[data-theme-mode]');
        var accentButtons = document.querySelectorAll('[data-theme-accent]');
        var appearancePopover = document.querySelector('.hp-appearance');

        function closeAppearance() {
            if (appearancePopover) {
                appearancePopover.removeAttribute('open');
            }
        }

        function applyMode(mode, persist) {
            var selected = mode === 'dark' ? 'dark' : 'light';
            root.dataset.hpTheme = selected;
            root.dataset.cinemaTheme = selected;
            body.classList.toggle('dark-mode', selected === 'dark');

            modeButtons.forEach(function (button) {
                var isSelected = button.dataset.themeMode === selected;
                button.classList.toggle('is-selected', isSelected);
                button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            });

            if (persist) {
                safeStorageSet('hp-theme', selected);
            }
        }

        function applyAccent(accent, persist) {
            var selected = Object.prototype.hasOwnProperty.call(accentLabels, accent) ? accent : 'oceano';
            root.dataset.hpAccent = selected;
            root.dataset.cinemaAccent = selected;

            accentButtons.forEach(function (button) {
                var isSelected = button.dataset.themeAccent === selected;
                button.classList.toggle('is-selected', isSelected);
                button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            });

            if (persist) {
                safeStorageSet('hp-accent', selected);
            }
        }

        function updateSummary() {
            if (summary) {
                summary.textContent = (root.dataset.hpTheme === 'dark' ? 'Oscuro' : 'Claro') + ' · ' + (accentLabels[root.dataset.hpAccent] || 'Océano');
            }
        }

        applyMode(root.dataset.hpTheme || 'light', false);
        applyAccent(root.dataset.hpAccent || 'oceano', false);
        updateSummary();

        modeButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                applyMode(button.dataset.themeMode, true);
                updateSummary();
                closeAppearance();
            });
        });

        accentButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                applyAccent(button.dataset.themeAccent, true);
                updateSummary();
                closeAppearance();
            });
        });

        document.addEventListener('click', function (event) {
            if (appearancePopover && appearancePopover.hasAttribute('open') && !appearancePopover.contains(event.target)) {
                closeAppearance();
            }
        });
    }

    function bootSessionGuard() {
        var sessionStatusUrl = document.body.dataset.sessionStatusUrl;
        var loginUrl = document.body.dataset.loginUrl;
        var checking = false;

        if (!sessionStatusUrl || !loginUrl || !window.fetch) {
            return;
        }

        function check() {
            if (checking) {
                return;
            }

            checking = true;
            fetch(sessionStatusUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function (response) {
                if (response.status === 401 || response.status === 419) {
                    return response.json().catch(function () { return {}; }).then(function (payload) {
                        safeStorageSet('cinema-session-message', payload.message || 'Tu sesión ya no está activa.');
                        window.location.href = payload.redirect || loginUrl;
                    });
                }

                if (response.ok) {
                    return response.json().then(function (payload) {
                        if (payload.active === false) {
                            safeStorageSet('cinema-session-message', 'Fuiste desconectado porque tu cuenta fue inactivada por un administrador.');
                            window.location.href = loginUrl;
                        }
                    });
                }
            }).catch(function () {
                // Una caída temporal del endpoint no bloquea el trabajo actual.
            }).finally(function () {
                checking = false;
            });
        }

        window.setInterval(check, 15000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                check();
            }
        });
    }

    function boot() {
        bootSidebar();
        bootAppearance();
        bootSessionGuard();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
}());
