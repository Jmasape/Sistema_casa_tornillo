<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-7">

      <!-- Encabezado -->
      <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= BASE_URL ?>/index.php?page=productos"
           class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-arrow-left"></i>
        </a>
        <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
          <i class="bi bi-pencil-square me-2" style="color:#e8a020;"></i>
          Editar Producto
          <code class="fs-6 ms-2"><?= e($producto['codigo']) ?></code>
        </h4>
      </div>

      <!-- Error -->
      <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <?= e($error) ?>
      </div>
      <?php endif; ?>

      <!-- Formulario -->
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <form method="POST"
                action="<?= BASE_URL ?>/index.php?page=productos&action=edit&id=<?= $producto['id_producto'] ?>"
                class="needs-validation"
                novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="row g-3">

              <!-- Código -->
              <div class="col-12 col-md-4">
                <label class="form-label fw-semibold required-field">Código</label>
                <input type="text" name="codigo" class="form-control text-uppercase"
                       value="<?= e($producto['codigo']) ?>"
                       maxlength="50" required>
                <div class="invalid-feedback">El código es requerido.</div>
              </div>

              <!-- Nombre -->
              <div class="col-12 col-md-8">
                <label class="form-label fw-semibold required-field">Nombre del producto</label>
                <input type="text" name="nombre" class="form-control"
                       value="<?= e($producto['nombre']) ?>"
                       maxlength="200" required>
                <div class="invalid-feedback">El nombre es requerido.</div>
              </div>

              <!-- Descripción -->
              <div class="col-12">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="2"><?= e($producto['descripcion'] ?? '') ?></textarea>
              </div>

              <!-- Stock actual (solo lectura) -->
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold">Stock actual</label>
                <input type="text"
                       class="form-control bg-light fw-bold <?= (int)$producto['stock_actual'] < (int)$producto['stock_minimo'] ? 'text-danger' : 'text-success' ?>"
                       value="<?= (int)$producto['stock_actual'] ?>"
                       readonly>
                <div class="form-text">Solo se modifica con entradas/salidas</div>
              </div>

              <!-- Stock inicial (solo lectura) -->
              <?php if (isset($producto['stock_inicial'])): ?>
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold">Stock inicial</label>
                <input type="text" class="form-control bg-light text-muted"
                       value="<?= (int)$producto['stock_inicial'] ?>"
                       readonly>
                <div class="form-text">Registrado al crear el producto</div>
              </div>
              <?php endif; ?>

              <!-- Stock mínimo -->
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold">Stock mínimo</label>
                <input type="number" name="stock_minimo" class="form-control"
                       value="<?= e($producto['stock_minimo']) ?>"
                       min="0">
              </div>

              <!-- Precio costo -->
              <div class="col-12 col-md-3">
                <label class="form-label fw-semibold">Precio costo (S/.)</label>
                <input type="number" name="precio_costo" class="form-control"
                       value="<?= e($producto['precio_costo'] ?? '') ?>"
                       min="0" step="0.01">
              </div>

              <!-- Proveedor -->
              <div class="col-12 col-md-3">
                <label class="form-label fw-semibold">Proveedor</label>
                <select name="id_proveedor" class="form-select">
                  <option value="">— Sin proveedor —</option>
                  <?php foreach ($proveedores as $prov): ?>
                  <option value="<?= $prov['id_proveedor'] ?>"
                    <?= ((string)$producto['id_proveedor'] === (string)$prov['id_proveedor']) ? 'selected' : '' ?>>
                    <?= e($prov['nombre']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>

            </div><!-- /row -->

            <hr class="my-4">

            <div class="d-flex gap-2 justify-content-end">
              <a href="<?= BASE_URL ?>/index.php?page=productos"
                 class="btn btn-outline-secondary">
                <i class="bi bi-x me-1"></i>Cancelar
              </a>
              <button type="submit" class="btn fw-semibold"
                      style="background:#1a3c5e;color:#fff;">
                <i class="bi bi-floppy me-1"></i>Actualizar producto
              </button>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
