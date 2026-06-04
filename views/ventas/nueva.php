<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">

  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-cart3 me-2" style="color:#e8a020;"></i>Nueva Venta
    </h4>
    <div class="d-flex gap-2">
      <?php if (!empty($carrito)): ?>
      <form method="POST" action="<?= BASE_URL ?>/index.php?page=ventas&action=limpiar"
            onsubmit="return confirm('¿Vaciar el carrito?')">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <button type="submit" class="btn btn-sm btn-outline-danger">
          <i class="bi bi-trash me-1"></i>Vaciar carrito
        </button>
      </form>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/index.php?page=reportes&action=misventas"
         class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-clock-history me-1"></i>Mis ventas
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
  <div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'danger' ?> d-flex align-items-center gap-2 auto-dismiss">
    <i class="bi bi-<?= $flash['tipo'] === 'success' ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
    <?= e($flash['mensaje']) ?>
  </div>
  <?php endif; ?>

  <div class="row g-4">

    <!-- ════ PANEL IZQUIERDO: Buscador con Select2 ════ -->
    <div class="col-12 col-lg-5">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header py-3" style="background:#1a3c5e;">
          <h6 class="mb-0 text-white">
            <i class="bi bi-search me-2" style="color:#e8a020;"></i>Agregar Producto al Carrito
          </h6>
        </div>
        <div class="card-body p-3">

          <!-- Select2 AJAX para buscar producto -->
          <div class="mb-3">
            <label class="form-label fw-semibold small">Buscar producto</label>
            <select id="buscarProductoS2" class="form-select">
              <option value=""></option>
            </select>
          </div>

          <!-- Panel de adición (se muestra al seleccionar un producto) -->
          <div id="panelAgregar" class="d-none">
            <div class="card border border-primary-subtle">
              <div class="card-body p-3">
                <div class="d-flex align-items-start justify-content-between mb-2">
                  <div>
                    <div class="fw-bold" id="nombreProductoSelec">—</div>
                    <code class="text-muted small" id="codigoProductoSelec"></code>
                  </div>
                  <span class="badge" id="badgeStock" style="background:#e8a020;color:#1a3c5e;">Stock: 0</span>
                </div>

                <div class="row g-2 mb-3">
                  <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Cantidad</label>
                    <div class="input-group input-group-sm">
                      <button type="button" class="btn btn-outline-secondary" id="btnMenos">−</button>
                      <input type="number" id="cantidadAgregar" class="form-control text-center"
                             value="1" min="1" max="9999">
                      <button type="button" class="btn btn-outline-secondary" id="btnMas">+</button>
                    </div>
                  </div>
                  <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Precio unit. (S/.)</label>
                    <input type="number" id="precioAgregar" class="form-control form-control-sm"
                           step="0.01" min="0" placeholder="0.00">
                  </div>
                </div>

                <div class="alert alert-info py-2 mb-3 d-flex justify-content-between align-items-center">
                  <small>Subtotal:</small>
                  <strong id="subtotalPreview">S/. 0.00</strong>
                </div>

                <button type="button" id="btnAgregarCarrito"
                        class="btn w-100 fw-semibold"
                        style="background:#1a3c5e;color:#fff;">
                  <i class="bi bi-plus-circle me-1"></i>Agregar al carrito
                </button>
              </div>
            </div>
          </div>

          <div id="panelVacio" class="text-center text-muted py-4">
            <i class="bi bi-box-seam fs-1 d-block mb-2 opacity-25"></i>
            <small>Busque y seleccione un producto</small>
          </div>

        </div>
      </div>
    </div>

    <!-- ════ PANEL DERECHO: Carrito ════ -->
    <div class="col-12 col-lg-7">

      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header py-3 d-flex align-items-center justify-content-between"
             style="background:#1a3c5e;">
          <h6 class="mb-0 text-white">
            <i class="bi bi-cart3 me-2" style="color:#e8a020;"></i>Carrito
          </h6>
          <span class="badge" style="background:#e8a020;color:#1a3c5e;" id="badgeItemsHeader">
            <?= count($carrito) ?> ítem(s)
          </span>
        </div>
        <div class="card-body p-0" id="contenedorCarrito">
          <?php if (empty($carrito)): ?>
          <div class="text-center text-muted py-5" id="carritoVacioMsg">
            <i class="bi bi-cart-x fs-2 d-block mb-2 opacity-50"></i>El carrito está vacío
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="table align-middle mb-0" id="tablaCarrito">
              <thead class="table-light" style="font-size:.8rem;">
                <tr>
                  <th class="ps-3">Producto</th>
                  <th class="text-center">Cant.</th>
                  <th class="text-end">P. Unit.</th>
                  <th class="text-end">Subtotal</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="tbodyCarrito">
                <?php foreach ($carrito as $idProd => $item): ?>
                <tr id="fila-<?= $idProd ?>">
                  <td class="ps-3">
                    <div class="fw-semibold small"><?= e($item['nombre']) ?></div>
                    <code class="text-muted" style="font-size:.75rem;"><?= e($item['codigo']) ?></code>
                  </td>
                  <td class="text-center fw-bold"><?= $item['cantidad'] ?></td>
                  <td class="text-end small">
                    <input type="number" class="form-control form-control-sm text-end precio-input"
                           style="width:90px;display:inline-block;"
                           data-id="<?= $idProd ?>"
                           value="<?= number_format($item['precio_unitario'], 2, '.', '') ?>"
                           step="0.01" min="0">
                  </td>
                  <td class="text-end fw-bold" id="sub-<?= $idProd ?>">
                    <?= formatMonto($item['subtotal']) ?>
                  </td>
                  <td>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-quitar"
                            data-id="<?= $idProd ?>" title="Quitar">
                      <i class="bi bi-trash3"></i>
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
        <div class="card-footer bg-white">
          <div class="d-flex justify-content-between align-items-center">
            <span class="text-muted">Total de la venta:</span>
            <span class="fs-4 fw-bold" id="totalCarrito" style="color:#1a3c5e;"><?= formatMonto($total) ?></span>
          </div>
        </div>
      </div>

      <!-- Datos del comprobante -->
      <div class="card border-0 shadow-sm">
        <div class="card-header py-3" style="background:#f8f9fa;">
          <h6 class="mb-0 fw-bold" style="color:#1a3c5e;">
            <i class="bi bi-person-vcard me-2"></i>Datos del comprobante
          </h6>
        </div>
        <div class="card-body p-3">
          <form method="POST" action="<?= BASE_URL ?>/index.php?page=ventas&action=confirmar"
                id="formConfirmar" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold small">Cliente / Referencia</label>
                <div class="input-group input-group-sm">
                  <span class="input-group-text"><i class="bi bi-person"></i></span>
                  <input type="text" name="cliente" class="form-control"
                         placeholder="Nombre del cliente (opcional)" maxlength="200">
                </div>
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small">Comprobante</label>
                <select name="comprobante" class="form-select form-select-sm">
                  <option value="TICKET">Ticket</option>
                  <option value="BOLETA">Boleta</option>
                  <option value="FACTURA">Factura</option>
                  <option value="NOTA">Nota de venta</option>
                </select>
              </div>
              <?php if (hasRole('ADMIN') && !empty($sucursales)): ?>
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small required-field">Sucursal</label>
                <select name="id_sucursal" class="form-select form-select-sm" required>
                  <option value="">— Sucursal —</option>
                  <?php foreach ($sucursales as $s): ?>
                  <option value="<?= $s['id_sucursal'] ?>"><?= e($s['nombre']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <?php else: ?>
              <input type="hidden" name="id_sucursal" value="<?= e($_SESSION['id_sucursal'] ?? '') ?>">
              <?php endif; ?>
              <div class="col-12">
                <label class="form-label fw-semibold small">Observación</label>
                <input type="text" name="observacion" class="form-control form-control-sm"
                       placeholder="Observaciones adicionales (opcional)" maxlength="300">
              </div>
            </div>

            <div class="d-grid mt-3">
              <button type="submit" id="btnConfirmar"
                      class="btn btn-lg fw-bold py-3"
                      style="background:#1a3c5e;color:#fff;"
                      <?= empty($carrito) ? 'disabled' : '' ?>>
                <i class="bi bi-check-circle me-2"></i>Confirmar venta y emitir ticket
                <span class="ms-2 badge" style="background:#e8a020;color:#1a3c5e;"
                      id="badgeTotalBtn"><?= formatMonto($total) ?></span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
'use strict';
const CSRF = '<?= e($csrfToken) ?>';
const BASE = window.BASE_URL;
let productoSelec = null;

$(document).ready(function () {

    /* ── Select2 AJAX para buscar producto ─────────────────── */
    $('#buscarProductoS2').select2({
        theme:              'bootstrap-5',
        width:              '100%',
        placeholder:        '🔍 Escriba nombre o código del producto...',
        allowClear:         true,
        minimumInputLength: 1,
        ajax: {
            url:      BASE + '/index.php?page=productos&action=search',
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
                    precio_costo: parseFloat(p.precio_costo || 0),
                })),
            }),
            cache: true,
        },
        templateResult:    formatProdResult,
        templateSelection: formatProdSel,
    });

    /* Al seleccionar un producto, mostrar panel de adición */
    $('#buscarProductoS2').on('select2:select', function (e) {
        const p = e.params.data;
        productoSelec = p;
        document.getElementById('nombreProductoSelec').textContent = p.nombre;
        document.getElementById('codigoProductoSelec').textContent = p.codigo;
        const badge = document.getElementById('badgeStock');
        badge.textContent = 'Stock: ' + p.stock_actual;
        badge.style.background = p.stock_actual > 0 ? '#e8a020' : '#dc3545';
        document.getElementById('cantidadAgregar').value = 1;
        document.getElementById('cantidadAgregar').max   = p.stock_actual;
        document.getElementById('precioAgregar').value   = p.precio_costo.toFixed(2);
        document.getElementById('panelAgregar').classList.remove('d-none');
        document.getElementById('panelVacio').classList.add('d-none');
        calcularSubtotalPreview();
    });

    $('#buscarProductoS2').on('select2:clear', function () {
        productoSelec = null;
        document.getElementById('panelAgregar').classList.add('d-none');
        document.getElementById('panelVacio').classList.remove('d-none');
    });

    /* Inicializar select2 para comprobante y sucursal */
    initSelect2(document);
});

function formatProdResult(p) {
    if (!p.id) return $('<span class="text-muted">' + p.text + '</span>');
    const s   = parseInt(p.stock_actual);
    const cls = s === 0 ? 'bg-danger' : 'bg-success';
    return $(`<div class="d-flex justify-content-between align-items-center py-1">
        <div><code class="text-muted small">${esc(p.codigo||'')}</code>
        <div class="fw-semibold">${esc(p.nombre||p.text)}</div></div>
        <span class="badge ${cls} ms-2">Stock: ${s}</span></div>`);
}
function formatProdSel(p) {
    if (!p.id) return p.text;
    return $(`<span><code class="me-1 text-muted">${esc(p.codigo||'')}</code>${esc(p.nombre||p.text)}</span>`);
}

/* ── Controles de cantidad ─────────────────────────────────── */
document.getElementById('btnMenos').addEventListener('click', () => {
    const i = document.getElementById('cantidadAgregar');
    if (parseInt(i.value) > 1) { i.value = parseInt(i.value) - 1; calcularSubtotalPreview(); }
});
document.getElementById('btnMas').addEventListener('click', () => {
    const i = document.getElementById('cantidadAgregar');
    const max = parseInt(i.max) || 9999;
    if (parseInt(i.value) < max) { i.value = parseInt(i.value) + 1; calcularSubtotalPreview(); }
});
document.getElementById('cantidadAgregar').addEventListener('input', calcularSubtotalPreview);
document.getElementById('precioAgregar').addEventListener('input', calcularSubtotalPreview);

function calcularSubtotalPreview() {
    const c = parseInt(document.getElementById('cantidadAgregar').value) || 0;
    const p = parseFloat(document.getElementById('precioAgregar').value) || 0;
    document.getElementById('subtotalPreview').textContent = 'S/. ' + (c * p).toFixed(2);
}

/* ── Agregar al carrito ────────────────────────────────────── */
document.getElementById('btnAgregarCarrito').addEventListener('click', () => {
    if (!productoSelec) return;
    const cant   = parseInt(document.getElementById('cantidadAgregar').value) || 1;
    const precio = parseFloat(document.getElementById('precioAgregar').value) || 0;
    if (cant <= 0) { alert('Ingrese una cantidad válida.'); return; }

    fetch(`${BASE}/index.php?page=ventas&action=agregar`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ csrf_token: CSRF, id_producto: productoSelec.id, cantidad: cant, precio_unitario: precio }),
    })
    .then(r => r.json())
    .then(data => {
        if (!data.ok) { alert(data.error || 'Error al agregar.'); return; }
        renderCarrito(data.carrito, data.total);
        // Reset
        $('#buscarProductoS2').val(null).trigger('change');
        productoSelec = null;
        document.getElementById('panelAgregar').classList.add('d-none');
        document.getElementById('panelVacio').classList.remove('d-none');
        // Feedback
        const btn = document.getElementById('btnAgregarCarrito');
        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>¡Agregado!';
        btn.style.background = '#28a745';
        setTimeout(() => {
            btn.innerHTML = '<i class="bi bi-plus-circle me-1"></i>Agregar al carrito';
            btn.style.background = '#1a3c5e';
        }, 1500);
    }).catch(() => alert('Error de red.'));
});

/* ── Render del carrito ────────────────────────────────────── */
function renderCarrito(items, total) {
    const badge    = document.getElementById('badgeItemsHeader');
    const badgeBtn = document.getElementById('badgeTotalBtn');
    const btnCfm   = document.getElementById('btnConfirmar');
    const totalEl  = document.getElementById('totalCarrito');

    const fmt = v => 'S/. ' + parseFloat(v).toFixed(2);
    totalEl.textContent  = fmt(total);
    badgeBtn.textContent = fmt(total);
    badge.textContent    = items.length + ' ítem(s)';
    btnCfm.disabled      = items.length === 0;

    if (!items.length) {
        document.getElementById('contenedorCarrito').innerHTML =
            '<div class="text-center text-muted py-5" id="carritoVacioMsg">' +
            '<i class="bi bi-cart-x fs-2 d-block mb-2 opacity-50"></i>El carrito está vacío</div>';
        return;
    }

    document.getElementById('contenedorCarrito').innerHTML = `
        <div class="table-responsive">
          <table class="table align-middle mb-0" id="tablaCarrito">
            <thead class="table-light" style="font-size:.8rem;">
              <tr><th class="ps-3">Producto</th><th class="text-center">Cant.</th>
                  <th class="text-end">P. Unit.</th><th class="text-end">Subtotal</th><th></th></tr>
            </thead>
            <tbody id="tbodyCarrito">
              ${items.map(item => `
              <tr id="fila-${item.id_producto}">
                <td class="ps-3">
                  <div class="fw-semibold small">${esc(item.nombre)}</div>
                  <code class="text-muted" style="font-size:.75rem;">${esc(item.codigo)}</code>
                </td>
                <td class="text-center fw-bold">${item.cantidad}</td>
                <td class="text-end small">
                  <input type="number" class="form-control form-control-sm text-end precio-input"
                         style="width:90px;display:inline-block;"
                         data-id="${item.id_producto}"
                         value="${parseFloat(item.precio_unitario).toFixed(2)}"
                         step="0.01" min="0">
                </td>
                <td class="text-end fw-bold">S/. ${parseFloat(item.subtotal).toFixed(2)}</td>
                <td>
                  <button type="button" class="btn btn-sm btn-outline-danger btn-quitar"
                          data-id="${item.id_producto}">
                    <i class="bi bi-trash3"></i>
                  </button>
                </td>
              </tr>`).join('')}
            </tbody>
          </table>
        </div>`;

    bindCarritoEvents();
}

function bindCarritoEvents() {
    document.querySelectorAll('.btn-quitar').forEach(btn => {
        btn.addEventListener('click', function () {
            fetch(`${BASE}/index.php?page=ventas&action=quitar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ csrf_token: CSRF, id_producto: this.dataset.id }),
            }).then(r => r.json()).then(d => { if (d.ok) renderCarrito(d.carrito, d.total); }).catch(() => {});
        });
    });
    document.querySelectorAll('.precio-input').forEach(input => {
        let t;
        input.addEventListener('input', function () {
            clearTimeout(t);
            const id = this.dataset.id; const p = parseFloat(this.value) || 0;
            t = setTimeout(() => {
                fetch(`${BASE}/index.php?page=ventas&action=actualizarprecio`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ csrf_token: CSRF, id_producto: id, precio_unitario: p }),
                }).then(r => r.json()).then(d => {
                    if (d.ok) {
                        const fmt = v => 'S/. ' + parseFloat(v).toFixed(2);
                        document.getElementById('totalCarrito').textContent  = fmt(d.total);
                        document.getElementById('badgeTotalBtn').textContent = fmt(d.total);
                    }
                }).catch(() => {});
            }, 500);
        });
    });
}
bindCarritoEvents();

function esc(s) {
    return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
