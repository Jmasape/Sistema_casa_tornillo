<?php
$esVendedor = hasRole('VENDEDOR') && !hasRole('ALMACEN') && !hasRole('ADMIN');
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-7 col-xl-6">

      <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= BASE_URL ?>/index.php?page=dashboard" class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-arrow-left"></i>
        </a>
        <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
          <i class="bi bi-<?= $esVendedor ? 'cart-plus' : 'box-arrow-up' ?> me-2" style="color:#dc3545;"></i>
          <?= $esVendedor ? 'Registrar Venta' : 'Registrar Salida de Inventario' ?>
        </h4>
      </div>

      <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'danger' ?> d-flex align-items-center gap-2 auto-dismiss">
        <i class="bi bi-<?= $flash['tipo'] === 'success' ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
        <?= e($flash['mensaje']) ?>
      </div>
      <?php endif; ?>

      <div class="card border-0 shadow-sm">
        <div class="card-header py-3" style="background:#dc3545;">
          <h6 class="mb-0 text-white">
            <i class="bi bi-clipboard-minus me-2"></i>
            <?= $esVendedor ? 'Datos de la Venta' : 'Datos de la Salida (RN-02: valida stock)' ?>
          </h6>
        </div>
        <div class="card-body p-4">
          <form method="POST"
                action="<?= BASE_URL ?>/index.php?page=inventario&action=registrarSalida"
                class="needs-validation" novalidate id="salidaForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <?php if ($esVendedor): ?><input type="hidden" name="tipo_salida" value="VENTA"><?php endif; ?>

            <!-- SUCURSAL (solo ADMIN) -->
            <?php if (hasRole('ADMIN') && !empty($sucursales)): ?>
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Sucursal de registro</label>
              <select name="id_sucursal" class="form-select" required>
                <option value="">— Seleccione sucursal —</option>
                <?php foreach ($sucursales as $s): ?>
                <option value="<?= $s['id_sucursal'] ?>"><?= e($s['nombre']) ?> — <?= e($s['ciudad']) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback">Seleccione una sucursal.</div>
            </div>
            <?php else: ?>
            <input type="hidden" name="id_sucursal" value="<?= e($_SESSION['id_sucursal'] ?? '') ?>">
            <?php if (!empty($_SESSION['sucursal_nombre'])): ?>
            <div class="alert alert-secondary py-2 mb-3 d-flex align-items-center gap-2">
              <i class="bi bi-geo-alt-fill"></i>
              Registrando para: <strong><?= e($_SESSION['sucursal_nombre']) ?></strong>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <!-- PRODUCTO con Select2 AJAX -->
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Producto</label>
              <select id="selectProducto" name="id_producto" class="form-select" required>
                <option value=""></option>
              </select>
              <div class="form-text small text-muted">
                <i class="bi bi-search me-1"></i>Escriba al menos 1 carácter para buscar
              </div>
              <div class="invalid-feedback">Seleccione un producto.</div>
            </div>

            <!-- Vista previa de stock -->
            <div id="stockPreview" class="alert alert-secondary d-none mb-3 py-2">
              <div class="row text-center g-0">
                <div class="col border-end">
                  <div class="small text-muted">Stock global</div>
                  <div class="fw-bold fs-5" id="stockActualVal">—</div>
                </div>
                <?php if (!empty($_SESSION['id_sucursal'])): ?>
                <div class="col border-end">
                  <div class="small text-muted"><?= e($_SESSION['sucursal_nombre'] ?? 'Sucursal') ?></div>
                  <div class="fw-bold fs-5 text-info" id="stockSucursalVal">—</div>
                </div>
                <?php endif; ?>
                <div class="col border-end">
                  <div class="small text-muted">Salida</div>
                  <div class="fw-bold fs-5 text-danger" id="cantidadVal">-0</div>
                </div>
                <div class="col">
                  <div class="small text-muted">Stock después</div>
                  <div class="fw-bold fs-5" id="stockDespuesVal">—</div>
                </div>
              </div>
              <div id="avisoMinimo" class="d-none mt-2 small text-warning fw-semibold">
                <i class="bi bi-exclamation-triangle me-1"></i>Quedará por debajo del stock mínimo
              </div>
              <div id="avisoInsuficiente" class="d-none mt-2 small text-danger fw-semibold">
                <i class="bi bi-x-circle me-1"></i>Stock insuficiente — no se puede registrar (RN-02)
              </div>
            </div>

            <!-- Cantidad -->
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Cantidad</label>
              <input type="number" name="cantidad" id="cantidadInput"
                     class="form-control" min="1" placeholder="1" required
                     oninput="recalcularPreview('salida')">
              <div class="invalid-feedback">Ingrese una cantidad mayor a cero.</div>
            </div>

            <!-- Tipo de salida (ALMACEN/ADMIN) -->
            <?php if (!$esVendedor): ?>
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Tipo de salida</label>
              <select name="tipo_salida" class="form-select" required>
                <?php foreach ($tiposSalida as $ts): ?>
                <option value="<?= $ts ?>"><?= match($ts) {
                  'VENTA'    => '🛒 Venta al cliente',
                  'TRASLADO' => '🚚 Traslado entre sucursales',
                  'MERMA'    => '🗑️ Merma / daño',
                  'AJUSTE'   => '⚖️ Ajuste de inventario',
                  'OTRO'     => '📋 Otro motivo',
                  default    => $ts,
                } ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php endif; ?>

            <!-- Fecha -->
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Fecha (RN-03)</label>
              <input type="date" name="fecha" class="form-control"
                     value="<?= date('Y-m-d') ?>" required>
              <div class="invalid-feedback">La fecha es obligatoria.</div>
            </div>

            <!-- Motivo -->
            <div class="mb-4">
              <label class="form-label fw-semibold">
                <?= $esVendedor ? 'Cliente / Referencia' : 'Motivo / Destino' ?>
              </label>
              <textarea name="motivo" class="form-control" rows="2"
                        placeholder="<?= $esVendedor ? 'Nombre del cliente o nro. de comprobante' : 'Venta, traslado, merma, etc.' ?>"></textarea>
            </div>

            <div class="d-flex gap-2 justify-content-end">
              <a href="<?= BASE_URL ?>/index.php?page=dashboard" class="btn btn-outline-secondary">
                <i class="bi bi-x me-1"></i>Cancelar
              </a>
              <button type="submit" id="btnRegistrarSalida" class="btn fw-semibold"
                      style="background:#dc3545;border-color:#dc3545;color:#fff;">
                <i class="bi bi-<?= $esVendedor ? 'cart-check' : 'box-arrow-up' ?> me-1"></i>
                <?= $esVendedor ? 'Confirmar Venta' : 'Registrar Salida' ?>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function () {
    initProductoSelect2('#selectProducto', 'salida');
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
