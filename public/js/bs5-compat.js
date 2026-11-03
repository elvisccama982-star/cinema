/*
 * Compatibilidad Bootstrap 5 -> 4.6 (JS).
 * Traduce data-bs-* a data-* y expone window.bootstrap.Modal sobre el plugin jQuery de BS4,
 * para que las vistas escritas con BS5 funcionen sin cargar una segunda versión de Bootstrap.
 */
(function ($) {
    'use strict';

    if (!$ || !$.fn || !$.fn.modal) {
        return;
    }

    var attrs = ['toggle', 'target', 'dismiss', 'placement', 'parent', 'backdrop', 'keyboard', 'content', 'trigger'];

    function translate(el) {
        attrs.forEach(function (name) {
            var bs = el.getAttribute('data-bs-' + name);
            if (bs !== null && !el.hasAttribute('data-' + name)) {
                el.setAttribute('data-' + name, bs);
            }
        });
    }

    function translateAll(scope) {
        (scope || document).querySelectorAll('[data-bs-toggle], [data-bs-dismiss], [data-bs-target]').forEach(translate);
    }

    // Elementos agregados después de cargar: se traducen justo antes de que BS4 procese el clic.
    document.addEventListener('click', function (event) {
        var el = event.target.closest && event.target.closest('[data-bs-toggle], [data-bs-dismiss]');
        if (el) {
            translate(el);
        }
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { translateAll(); }, { once: true });
    } else {
        translateAll();
    }

    function element(target) {
        return typeof target === 'string' ? document.querySelector(target) : target;
    }

    function wrap(plugin) {
        function Component(target, options) {
            this._element = element(target);
            this._el = $(this._element);
            if (this._element && options) {
                // En BS4 pasar opciones a .modal() la abre; en BS5 el constructor no la abre.
                this._el[plugin](plugin === 'modal' ? $.extend({}, options, { show: false }) : options);
            }
            if (this._element) {
                this._element['__bs5' + plugin] = this;
            }
        }
        Component.getInstance = function (target) {
            var el = element(target);
            return el ? el['__bs5' + plugin] || null : null;
        };
        Component.getOrCreateInstance = function (target, options) {
            return Component.getInstance(target) || new Component(target, options);
        };
        ['show', 'hide', 'toggle', 'dispose'].forEach(function (method) {
            Component.prototype[method] = function () {
                if (this._element) {
                    this._el[plugin](method);
                }
            };
        });
        return Component;
    }

    window.bootstrap = window.bootstrap || {};
    // BS4 también define bootstrap.Modal, pero sin la API de BS5 (getOrCreateInstance...): se reemplaza.
    window.bootstrap.Modal = wrap('modal');
    if ($.fn.tooltip) { window.bootstrap.Tooltip = wrap('tooltip'); }
    if ($.fn.popover) { window.bootstrap.Popover = wrap('popover'); }
    if ($.fn.collapse) { window.bootstrap.Collapse = wrap('collapse'); }
    if ($.fn.alert) {
        window.bootstrap.Alert = wrap('alert');
        window.bootstrap.Alert.prototype.close = function () { if (this._element) { this._el.alert('close'); } };
    }
}(window.jQuery));
