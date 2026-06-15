<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-7 col-xl-6">

      <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= BASE_URL ?>/index.php?page=dashboard" class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-arrow-left"></i>
        </a>
        <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
          <i class="bi bi-box-arrow-in-down me-2" style="color:#28a745;"></i>
          Registrar Entrada de Inventario
        </h4>
      </div>

      <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'danger' ?> d-flex align-items-center gap-2 auto-dismiss">
        <i class="bi bi-<?= $flash['tipo'] === 'success' ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
        <?= e($flash['mensaje']) ?>
      </div>
      <?php endif; ?>

      <div class="card border-0 shadow-sm">
        <div class="card-header py-3" style="background:#1a3c5e;">
          <h6 class="mb-0 text-white">
            <i class="bi bi-clipboard-plus me-2" style="color:#e8a020;"></i>Datos de la Entrada
          </h6>
        </div>
        <div class="card-body p-4">
          <form method="POST"
                action="<?= BASE_URL ?>/index.php?page=inventario&action=registrarEntrada"
                class="needs-validation" novalidate id="entradaForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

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
              <div class="form-text"><i class="bi bi-info-circle me-1"></i>Como Admin puedes registrar para cualquier sucursal.</div>
              <div class="invalid-feedback">Seleccione una sucursal.</div>
            </div>
            <?php else: ?>
            <input type="hidden" name="id_sucursal" value="<?= e($_SESSION['id_sucursal'] ?? '') ?>">
            <?php if (!empty($_SESSION['sucursal_nombre'])): ?>
            <div class="alert alert-info py-2 mb-3 d-flex align-items-center gap-2">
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
            <div id="stockPreview" class="alert alert-info d-none mb-3 py-2">
              <div class="row text-center g-0">
                <div class="col-4 border-end">
                  <div class="small text-muted">Stock actual</div>
                  <div class="fw-bold fs-5" id="stockActualVal">—</div>
                </div>
                <div class="col-4 border-end">
                  <div class="small text-muted">Entrada</div>
                  <div class="fw-bold fs-5 text-success" id="cantidadVal">+0</div>
                </div>
                <div class="col-4">
                  <div class="small text-muted">Stock después</div>
                  <div class="fw-bold fs-5 text-primary" id="stockDespuesVal">—</div>
                </div>
              </div>
            </div>

            <!-- Cantidad -->
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Cantidad</label>
              <input type="number" name="cantidad" id="cantidadInput"
                     class="form-control" min="1" placeholder="1" required
                     oninput="recalcularPreview('entrada')">
              <div class="invalid-feedback">Ingrese una cantidad mayor a cero.</div>
            </div>

            <!-- Motivo de ingreso -->
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Motivo de ingreso</label>
              <select name="motivo_ingreso" class="form-select" required>
                <?php foreach ($motivosIngreso as $clave => $etiqueta): ?>
                <option value="<?= $clave ?>"><?= match($clave) {
                  'COMPRA'             => '🛒 Compra a proveedor',
                  'INVENTARIO_INICIAL' => '📦 Inventario inicial',
                  'AJUSTE_INVENTARIO'  => '⚖️ Ajuste por inventario físico',
                  'DEVOLUCION_CLIENTE' => '↩️ Devolución de cliente',
                  'TRANSFERENCIA'      => '🚚 Transferencia entre almacenes',
                  'OTRO'               => '📋 Otro',
                  default              => $etiqueta,
                } ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback">Seleccione el motivo de ingreso.</div>
            </div>

            <!-- Fecha -->
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Fecha (RN-03)</label>
              <input type="date" name="fecha" class="form-control"
                     value="<?= date('Y-m-d') ?>" required>
              <div class="invalid-feedback">La fecha es obligatoria.</div>
            </div>

            <!-- Observación -->
            <div class="mb-4">
              <label class="form-label fw-semibold">Observación</label>
              <textarea name="observacion" class="form-control" rows="2"
                        placeholder="Detalles adicionales (opcional)"></textarea>
            </div>

            <div class="d-flex gap-2 justify-content-end">
              <a href="<?= BASE_URL ?>/index.php?page=dashboard" class="btn btn-outline-secondary">
                <i class="bi bi-x me-1"></i>Cancelar
              </a>
              <button type="submit" class="btn fw-semibold"
                      style="background:#28a745;border-color:#28a745;color:#fff;">
                <i class="bi bi-box-arrow-in-down me-1"></i>Registrar Entrada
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
    // Inicializar Select2 AJAX para el producto
    initProductoSelect2('#selectProducto', 'entrada');
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
