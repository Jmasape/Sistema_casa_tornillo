<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">
  <div class="d-flex align-items-center gap-2 mb-4">
    <a href="<?= BASE_URL ?>/index.php?page=ordenes" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;"><i class="bi bi-cart-plus me-2" style="color:#e8a020;"></i>Nuevo Registro de Compra</h4>
  </div>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

  <form method="POST" action="<?= BASE_URL ?>/index.php?page=ordenes&action=create" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="row g-4">

      <!-- Cabecera -->
      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-header py-3" style="background:#1a3c5e;">
            <h6 class="mb-0 text-white"><i class="bi bi-info-circle me-2" style="color:#e8a020;"></i>Datos del Registro</h6>
          </div>
          <div class="card-body p-3">
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Proveedor</label>
              <select name="id_proveedor" class="form-select" required>
                <option value="">— Seleccione —</option>
                <?php foreach ($proveedores as $p): ?>
                <option value="<?= $p['id_proveedor'] ?>"><?= e($p['nombre']) ?> (<?= e($p['ruc']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Fecha de emisión</label>
              <input type="date" name="fecha_emision" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Fecha esperada de entrega</label>
              <input type="date" name="fecha_esperada" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Sucursal destino</label>
              <select name="id_sucursal" class="form-select">
                <option value="">— Sucursal actual —</option>
                <?php foreach ($sucursales as $s): ?>
                <option value="<?= $s['id_sucursal'] ?>"><?= e($s['nombre']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-0">
              <label class="form-label fw-semibold">Observaciones</label>
              <textarea name="observacion" class="form-control" rows="3" placeholder="Notas o instrucciones especiales..."></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Detalle de productos -->
      <div class="col-12 col-md-8">
        <div class="card border-0 shadow-sm">
          <div class="card-header py-3 d-flex justify-content-between align-items-center" style="background:#1a3c5e;">
            <h6 class="mb-0 text-white"><i class="bi bi-list-ul me-2" style="color:#e8a020;"></i>Productos del registro</h6>
            <button type="button" class="btn btn-sm btn-light" id="addRow"><i class="bi bi-plus"></i> Agregar fila</button>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table mb-0" id="tablaDetalle">
                <thead class="table-light">
                  <tr>
                    <th style="width:45%">Producto</th>
                    <th style="width:20%">Cantidad</th>
                    <th style="width:25%">Precio unit. (S/.)</th>
                    <th style="width:10%"></th>
                  </tr>
                </thead>
                <tbody id="detalleBody">
                  <?php for ($i = 0; $i < 3; $i++): ?>
                  <tr class="det-row">
                    <td>
                      <select name="det_producto[]" class="form-select form-select-sm">
                        <option value="">— Seleccione producto —</option>
                        <?php foreach ($productos as $p): ?>
                        <option value="<?= $p['id_producto'] ?>">[<?= e($p['codigo']) ?>] <?= e($p['nombre']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                    <td><input type="number" name="det_cantidad[]" class="form-control form-control-sm" min="1" placeholder="0"></td>
                    <td><input type="number" name="det_precio[]" class="form-control form-control-sm" min="0" step="0.01" placeholder="0.00"></td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger del-row"><i class="bi bi-trash"></i></button></td>
                  </tr>
                  <?php endfor; ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="card-footer bg-white d-flex justify-content-end gap-2">
            <a href="<?= BASE_URL ?>/index.php?page=ordenes" class="btn btn-outline-secondary"><i class="bi bi-x me-1"></i>Cancelar</a>
            <button type="submit" class="btn fw-semibold" style="background:#1a3c5e;color:#fff;"><i class="bi bi-floppy me-1"></i>Crear Registro de Compra</button>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<script>
// Plantilla de fila
const rowTemplate = `
<tr class="det-row">
  <td>
    <select name="det_producto[]" class="form-select form-select-sm">
      <option value="">— Seleccione producto —</option>
      <?php foreach ($productos as $p): ?>
      <option value="<?= $p['id_producto'] ?>">[<?= e($p['codigo']) ?>] <?= e($p['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
  </td>
  <td><input type="number" name="det_cantidad[]" class="form-control form-control-sm" min="1" placeholder="0"></td>
  <td><input type="number" name="det_precio[]" class="form-control form-control-sm" min="0" step="0.01" placeholder="0.00"></td>
  <td><button type="button" class="btn btn-sm btn-outline-danger del-row"><i class="bi bi-trash"></i></button></td>
</tr>`;

document.getElementById('addRow').addEventListener('click', () => {
  document.getElementById('detalleBody').insertAdjacentHTML('beforeend', rowTemplate);
});

document.getElementById('detalleBody').addEventListener('click', e => {
  if (e.target.closest('.del-row')) {
    const rows = document.querySelectorAll('.det-row');
    if (rows.length > 1) e.target.closest('tr').remove();
  }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
