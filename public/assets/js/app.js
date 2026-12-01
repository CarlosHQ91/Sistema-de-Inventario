/* =============================================================================
   app.js — Sistema de Inventario
   ============================================================================= */

'use strict';

/* ---------------------------------------------------------------------------
   Sidebar toggle (móvil)
   --------------------------------------------------------------------------- */
(function initSidebar() {
    const sidebar  = document.getElementById('sidebar');
    const toggle   = document.getElementById('sidebarToggle');
    if (!sidebar) return;

    // Crear overlay si no existe
    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
    }

    function openSidebar() {
        sidebar.classList.add('show');
        overlay.classList.add('show');
    }

    function closeSidebar() {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            if (sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    overlay.addEventListener('click', closeSidebar);

    // En pantallas grandes, asegurarse de que el sidebar esté visible
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            closeSidebar(); // limpia clases de móvil
        }
    });
})();

/* ---------------------------------------------------------------------------
   DataTables — inicialización global con español
   --------------------------------------------------------------------------- */
document.addEventListener('DOMContentLoaded', function () {
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        const dtElements = document.querySelectorAll('table.datatable');
        dtElements.forEach(function (el) {
            if (!$.fn.DataTable.isDataTable(el)) {
                $(el).DataTable({
                    language: {
                        url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json',
                    },
                    pageLength: 25,
                    responsive: true,
                    dom: '<"row align-items-center mb-3"<"col-sm-6"l><"col-sm-6 text-end"f>>t<"row align-items-center mt-3"<"col-sm-6"i><"col-sm-6"p>>',
                });
            }
        });
    }
});

/* ---------------------------------------------------------------------------
   Confirmaciones con SweetAlert2 (data-confirm)
   --------------------------------------------------------------------------- */
document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-confirm]');
        if (!btn) return;
        e.preventDefault();

        const message = btn.dataset.confirm || '¿Está seguro de esta acción?';
        const title   = btn.dataset.confirmTitle || 'Confirmar';
        const icon    = btn.dataset.confirmIcon || 'warning';

        if (typeof Swal === 'undefined') {
            if (!window.confirm(message)) return;
            triggerConfirmedAction(btn);
            return;
        }

        Swal.fire({
            title:              title,
            text:               message,
            icon:               icon,
            showCancelButton:   true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor:  '#6c757d',
            confirmButtonText:  btn.dataset.confirmOk  || 'Sí, continuar',
            cancelButtonText:   btn.dataset.confirmCancel || 'Cancelar',
        }).then(function (result) {
            if (result.isConfirmed) {
                triggerConfirmedAction(btn);
            }
        });
    });

    function triggerConfirmedAction(btn) {
        const href = btn.getAttribute('href');
        if (href && href !== '#') {
            window.location.href = href;
            return;
        }
        const form = btn.closest('form');
        if (form) {
            form.submit();
            return;
        }
        // Disparar click nativo sin el handler de confirm
        btn.removeAttribute('data-confirm');
        btn.click();
    }
});

/* ---------------------------------------------------------------------------
   showToast — notificación global tipo Toast con SweetAlert2
   --------------------------------------------------------------------------- */
window.showToast = function (type, message, duration) {
    if (typeof Swal === 'undefined') {
        alert(message);
        return;
    }
    var iconMap = { success: 'success', error: 'error', warning: 'warning', info: 'info' };
    var Toast = Swal.mixin({
        toast:            true,
        position:         'top-end',
        showConfirmButton: false,
        timer:            duration || 3000,
        timerProgressBar: true,
        didOpen: function (toast) {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        },
    });
    Toast.fire({
        icon:  iconMap[type] || 'info',
        title: message,
    });
};

/* ---------------------------------------------------------------------------
   formatMoney — formateo de moneda en el cliente
   --------------------------------------------------------------------------- */
window.formatMoney = function (amount, symbol, decimals, decSep, thouSep) {
    symbol   = symbol   ?? '$';
    decimals = decimals ?? 2;
    decSep   = decSep   ?? '.';
    thouSep  = thouSep  ?? ',';

    var n = parseFloat(amount);
    if (isNaN(n)) n = 0;
    var parts = n.toFixed(decimals).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thouSep);
    return symbol + parts.join(decSep);
};

/* ---------------------------------------------------------------------------
   AJAX: añadir CSRF token a todas las peticiones fetch/XHR
   --------------------------------------------------------------------------- */
(function patchFetch() {
    if (typeof window.CSRF_TOKEN === 'undefined') return;
    var origFetch = window.fetch;
    window.fetch = function (resource, init) {
        init = init || {};
        if (!init.method || init.method.toUpperCase() === 'GET') {
            return origFetch(resource, init);
        }
        init.headers = init.headers || {};
        if (init.headers instanceof Headers) {
            init.headers.set('X-CSRF-Token', window.CSRF_TOKEN);
        } else {
            init.headers['X-CSRF-Token'] = window.CSRF_TOKEN;
        }
        return origFetch(resource, init);
    };
})();
