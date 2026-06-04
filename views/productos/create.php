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
          <i class="bi bi-plus-circle me-2" style="color:#e8a020;"></i>Nuevo Producto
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
                action="<?= BASE_URL ?>/index.php?page=productos&action=create"
                class="needs-validation"
                novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="row g-3">

              <!-- Código -->
              <div class="col-12 col-md-4">
                <label class="form-label fw-semibold required-field">Código</label>
                <input type="text" name="codigo" class="form-control text-uppercase"
                       value="<?= e($datos['codigo'] ?? '') ?>"
                       placeholder="TOR-001"
                       maxlength="50" required>
                <div class="invalid-feedback">El código es requerido.</div>
                <div class="form-text">Debe ser único (RN-01)</div>
              </div>

              <!-- Nombre -->
              <div class="col-12 col-md-8">
                <label class="form-label fw-semibold required-field">Nombre del producto</label>
                <input type="text" name="nombre" class="form-control"
                       value="<?= e($datos['nombre'] ?? '') ?>"
                       placeholder="Tornillo hexagonal 1/4&quot; x 1&quot;"
                       maxlength="200" required>
                <div class="invalid-feedback">El nombre es requerido.</div>
              </div>

              <!-- Descripción -->
              <div class="col-12">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="2"
                          placeholder="Descripción detallada del producto (opcional)"><?= e($datos['descripcion'] ?? '') ?></textarea>
              </div>

              <!-- Stock inicial -->
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold">Stock inicial</label>
                <input type="number" name="stock_actual" class="form-control"
                       value="<?= e($datos['stock_actual'] ?? '0') ?>"
                       min="0" placeholder="0">
              </div>

              <!-- Stock mínimo -->
              <div class="col-6 col-md-3">
                <label class="form-label fw-semibold">Stock mínimo</label>
                <input type="number" name="stock_minimo" class="form-control"
                       value="<?= e($datos['stock_minimo'] ?? '0') ?>"
                       min="0" placeholder="0">
              </div>

              <!-- Precio costo -->
              <div class="col-12 col-md-3">
                <label class="form-label fw-semibold">Precio costo (S/.)</label>
                <input type="number" name="precio_costo" class="form-control"
                       value="<?= e($datos['precio_costo'] ?? '') ?>"
                       min="0" step="0.01" placeholder="0.00">
              </div>

              <!-- Proveedor -->
              <div class="col-12 col-md-3">
                <label class="form-label fw-semibold">Proveedor</label>
                <select name="id_proveedor" class="form-select">
                  <option value="">— Sin proveedor —</option>
                  <?php foreach ($proveedores as $prov): ?>
                  <option value="<?= $prov['id_proveedor'] ?>"
                    <?= (($datos['id_proveedor'] ?? '') == $prov['id_proveedor']) ? 'selected' : '' ?>>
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
                <i class="bi bi-floppy me-1"></i>Guardar producto
              </button>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
