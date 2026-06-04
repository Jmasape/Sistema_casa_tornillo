/**
 * La Casa del Tornillo S.R.L. — app.js
 * Inicialización global de Select2, utilidades y lógica de inventario.
 */
'use strict';

/* ============================================================
   1. SELECT2 — INICIALIZACIÓN GLOBAL (requiere jQuery)
   ============================================================ */

/**
 * Inicializa Select2 en el contexto dado (documento o modal).
 * @param {HTMLElement|Document} ctx - Contexto de búsqueda
 * @param {jQuery|null} dropdownParent - Padre del dropdown (para modales)
 */
function initSelect2(ctx, dropdownParent) {
    ctx = ctx || document;
    const parent = dropdownParent || null;

    function s2(selector, opts) {
        const baseOpts = { theme: 'bootstrap-5', width: '100%', language: 'es_CT' };
        if (parent) baseOpts.dropdownParent = parent;
        $(ctx).find(selector).not('.select2-hidden-accessible').select2(
            Object.assign({}, baseOpts, opts)
        );
    }

    // Proveedor
    s2('select[name="id_proveedor"]', {
        placeholder: '— Seleccione proveedor —',
        allowClear: true,
    });

    // Categoría
    s2('select[name="id_categoria"]', {
        placeholder: '— Sin categoría —',
        allowClear: true,
    });

    // Rol
    s2('select[name="id_rol"]', {
        placeholder: '— Seleccione rol —',
        minimumResultsForSearch: Infinity,
    });

    // Sucursal (estática)
    s2('select[name="id_sucursal"]:not(.select2-ajax)', {
        placeholder: '— Seleccione sucursal —',
        allowClear: true,
    });

    // Tipo de salida
    s2('select[name="tipo_salida"]', {
        minimumResultsForSearch: Infinity,
    });

    // Tipo de comprobante
    s2('select[name="comprobante"]', {
        minimumResultsForSearch: Infinity,
    });

    // Filtro: tipo movimiento (ENTRADA/SALIDA)
    s2('select[name="tipo"]', {
        placeholder: '— Todos —',
        allowClear: true,
        minimumResultsForSearch: Infinity,
    });

    // Filtro: estado de OC
    s2('select[name="estado"]', {
        placeholder: '— Todos los estados —',
        allowClear: true,
        minimumResultsForSearch: Infinity,
    });

    // Filtro: id_producto estático (reportes, filtros)
    s2('select[name="id_producto"].s2-static', {
        placeholder: '— Todos los productos —',
        allowClear: true,
    });

    // Cualquier select con clase .select2
    s2('select.select2:not(.select2-ajax)', {
        placeholder: '— Seleccione —',
        allowClear: true,
    });
}

/* Idioma mínimo en español */
$.fn.select2.defaults.set('language', {
    noResults:    () => 'Sin resultados',
    searching:    () => 'Buscando...',
    inputTooShort: d => `Escriba ${d.minimum - d.input.length} caracter(es) más`,
    loadingMore:  () => 'Cargando más...',
    errorLoading: () => 'Error al cargar resultados.',
});

/* ── Inicializar al cargar el DOM ─────────────────────────── */
$(document).ready(function () {

    // Limpiar el TEXTO de todas las opciones vacías (value="") ANTES
    // de que Select2 las lea, para evitar que el placeholder aparezca
    // duplicado: una vez en el widget y otra en el dropdown.
    limpiarOpcionesVacias(document);

    initSelect2(document);

    // Re-inicializar dentro de modales Bootstrap al abrirse
    $(document).on('shown.bs.modal', function (e) {
        const modal = e.target;
        limpiarOpcionesVacias(modal); // limpiar también en modales
        initSelect2(modal, $(modal));
    });

    // Destruir Select2 al cerrar modal (evita duplicados)
    $(document).on('hidden.bs.modal', function (e) {
        $(e.target).find('.select2-hidden-accessible').each(function () {
            $(this).select2('destroy');
        });
    });
});

/**
 * Vacía el texto de la primera <option value=""> de cada select.
 * Select2 usa esa opción como "estado vacío" y muestra su propio
 * placeholder encima; si la opción tiene texto propio, aparece
 * duplicado en el desplegable.
 */
function limpiarOpcionesVacias(ctx) {
    $(ctx).find('select').each(function () {
        $(this).find('option[value=""]').first().text('');
    });
}

/* ============================================================
   2. SELECT2 CON AJAX PARA BÚSQUEDA DE PRODUCTOS
   ============================================================ */

/**
 * Inicializa un select de producto con búsqueda AJAX.
 *
 * @param {string}  selector - Selector jQuery del elemento select
 * @param {string}  tipo     - 'entrada' | 'salida' | null
 * @param {Object}  opts     - Opciones adicionales para Select2
 */
function initProductoSelect2(selector, tipo, opts) {
    opts = opts || {};

    $(selector).select2(Object.assign({
        theme:              'bootstrap-5',
        width:              '100%',
        placeholder:        '🔍 Buscar producto por nombre o código...',
        allowClear:         true,
        minimumInputLength: 1,
        ajax: {
            url:      window.BASE_URL + '/index.php?page=productos&action=search',
            dataType: 'json',
            delay:    250,
            data:     params => ({ q: params.term }),
            processResults: data => ({
                results: data.map(p => ({
                    id:           p.id_producto,
                    text:         '[' + p.codigo + '] ' + p.nombre,
                    codigo:       p.codigo,
                    nombre:       p.nombre,
                    stock_actual: parseInt(p.stock_actual),
                    stock_minimo: parseInt(p.stock_minimo),
                    precio_costo: parseFloat(p.precio_costo || 0),
                })),
            }),
            cache: true,
        },
        templateResult:    _formatProductoResult,
        templateSelection: _formatProductoSelection,
    }, opts));

    // Al seleccionar un producto, actualizar preview de stock
    if (tipo) {
        $(selector).on('select2:select', function (e) {
            const p = e.params.data;
            _setStockGlobal(p.stock_actual, p.stock_minimo);
            _renderStockPreview(p.stock_actual, p.stock_minimo, tipo);
        });

        $(selector).on('select2:clear', function () {
            _setStockGlobal(0, 0);
            document.getElementById('stockPreview')?.classList.add('d-none');
        });
    }
}

function _formatProductoResult(p) {
    if (!p.id) {
        return $('<span class="text-muted">' + p.text + '</span>');
    }
    const s    = parseInt(p.stock_actual);
    const min  = parseInt(p.stock_minimo);
    const cls  = s === 0 ? 'bg-danger' : s < min ? 'bg-warning text-dark' : 'bg-success';
    return $(`
        <div class="d-flex justify-content-between align-items-center py-1">
            <div style="min-width:0;">
                <code class="text-muted small">${esc(p.codigo || '')}</code>
                <div class="fw-semibold text-truncate">${esc(p.nombre || p.text)}</div>
            </div>
            <span class="badge ${cls} ms-2 flex-shrink-0">Stock: ${s}</span>
        </div>`);
}

function _formatProductoSelection(p) {
    if (!p.id) return p.text;
    return $(`<span><code class="me-1 text-muted">${esc(p.codigo || '')}</code>${esc(p.nombre || p.text)}</span>`);
}

/* ============================================================
   3. VISTA PREVIA DE STOCK (entrada / salida)
   ============================================================ */

let _stockActual = 0;
let _stockMinimo = 0;

function _setStockGlobal(stock, minimo) {
    _stockActual = parseInt(stock) || 0;
    _stockMinimo = parseInt(minimo) || 0;
}

/**
 * Actualiza la vista previa de stock fetcheando desde la API.
 * Compatiple con Select2 AJAX y con selects estáticos.
 *
 * @param {number|string} idProducto
 * @param {string}        tipo  'entrada' | 'salida'
 */
function actualizarStockPreview(idProducto, tipo) {
    const preview = document.getElementById('stockPreview');
    if (!preview || !idProducto) {
        preview?.classList.add('d-none');
        return;
    }

    // Intentar leer datos del Select2 ya cargado (sin fetch)
    const $sel   = $('#selectProducto');
    const s2data = $sel.length ? $sel.select2('data') : null;

    if (s2data && s2data[0] && s2data[0].stock_actual !== undefined) {
        const p = s2data[0];
        _setStockGlobal(p.stock_actual, p.stock_minimo);
        _renderStockPreview(p.stock_actual, p.stock_minimo, tipo);
    } else {
        // Fallback: fetch desde la API
        const sucursalId = window._sucursalSeleccionada || '';
        const url = `${window.BASE_URL}/index.php?page=inventario&action=getstock&id=${idProducto}` +
                    (sucursalId ? `&sucursal=${sucursalId}` : '');

        fetch(url)
            .then(r => r.json())
            .then(data => {
                if (data.error) return;
                _setStockGlobal(data.stock_actual, data.stock_minimo);
                _renderStockPreview(data.stock_actual, data.stock_minimo, tipo);

                const sucEl = document.getElementById('stockSucursalVal');
                if (sucEl && data.stock_sucursal !== undefined) {
                    sucEl.textContent = data.stock_sucursal;
                }
            })
            .catch(() => {});
    }
}

function _renderStockPreview(stock, minimo, tipo) {
    const preview   = document.getElementById('stockPreview');
    const stockEl   = document.getElementById('stockActualVal');
    const cantEl    = document.getElementById('cantidadVal');
    const despEl    = document.getElementById('stockDespuesVal');
    if (!preview) return;

    preview.classList.remove('d-none');
    if (stockEl) stockEl.textContent = stock;
    if (cantEl)  cantEl.textContent  = tipo === 'entrada' ? '+0' : '-0';
    if (despEl)  despEl.textContent  = stock;

    // Recalcular si ya hay cantidad ingresada
    const cantInput = document.getElementById('cantidadInput');
    if (cantInput && parseInt(cantInput.value) > 0) {
        recalcularPreview(tipo);
    }
}

/**
 * Recalcula la vista previa al cambiar la cantidad.
 * @param {string} tipo 'entrada' | 'salida'
 */
function recalcularPreview(tipo) {
    const cantInput = document.getElementById('cantidadInput');
    const cantEl    = document.getElementById('cantidadVal');
    const despEl    = document.getElementById('stockDespuesVal');
    if (!cantInput) return;

    const cantidad = parseInt(cantInput.value) || 0;
    if (cantidad <= 0) return;

    const despues = tipo === 'entrada'
        ? _stockActual + cantidad
        : _stockActual - cantidad;

    if (cantEl) cantEl.textContent = (tipo === 'entrada' ? '+' : '−') + cantidad;

    if (despEl) {
        despEl.textContent = despues;
        despEl.className   = 'fw-bold fs-5';
        if (tipo === 'salida') {
            if (despues < 0)          despEl.classList.add('text-danger');
            else if (despues < _stockMinimo) despEl.classList.add('text-warning');
            else                      despEl.classList.add('text-primary');
        } else {
            despEl.classList.add('text-primary');
        }
    }

    // Avisos en formulario de salida
    if (tipo === 'salida') {
        const avisoMin  = document.getElementById('avisoMinimo');
        const avisoIns  = document.getElementById('avisoInsuficiente');
        const btnSalida = document.getElementById('btnRegistrarSalida');

        if (despues < 0) {
            avisoMin?.classList.add('d-none');
            avisoIns?.classList.remove('d-none');
            if (btnSalida) btnSalida.disabled = true;
            document.getElementById('stockPreview')?.classList.replace('alert-secondary', 'alert-danger');
        } else if (despues < _stockMinimo) {
            avisoIns?.classList.add('d-none');
            avisoMin?.classList.remove('d-none');
            if (btnSalida) btnSalida.disabled = false;
            document.getElementById('stockPreview')?.classList.replace('alert-danger', 'alert-warning');
        } else {
            avisoMin?.classList.add('d-none');
            avisoIns?.classList.add('d-none');
            if (btnSalida) btnSalida.disabled = false;
            document.getElementById('stockPreview')?.classList.remove('alert-danger', 'alert-warning');
        }
    }
}

/* ============================================================
   4. UTILIDADES GENERALES
   ============================================================ */

/** Confirmar antes de eliminar/desactivar */
function confirmDelete(msg) {
    return window.confirm(msg || '¿Está seguro de realizar esta acción?');
}

/** Escapa HTML para uso en innerHTML */
function esc(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/* ============================================================
   5. INICIALIZACIÓN GENERAL (DOM listo)
   ============================================================ */
document.addEventListener('DOMContentLoaded', function () {

    // Tooltips Bootstrap
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el, { trigger: 'hover' });
    });

    // Auto-dismiss de alertas de éxito (4 segundos)
    document.querySelectorAll('.auto-dismiss').forEach(alert => {
        setTimeout(() => {
            const inst = bootstrap.Alert.getOrCreateInstance(alert);
            if (inst) inst.close();
        }, 4500);
    });

    // Validación Bootstrap en todos los formularios .needs-validation
    document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Mayúsculas automáticas en campos de código
    document.querySelectorAll('input[name="codigo"]').forEach(inp => {
        inp.addEventListener('input', function () { this.value = this.value.toUpperCase(); });
    });

    // Cerrar sidebar al hacer clic en un enlace (móvil)
    document.querySelectorAll('.sidebar-link').forEach(link => {
        link.addEventListener('click', () => {
            const el = document.getElementById('sidebarOffcanvas');
            if (el) bootstrap.Offcanvas.getInstance(el)?.hide();
        });
    });
});
