<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-7 col-xl-6">

      <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= BASE_URL ?>/index.php?page=sucursales"
           class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-arrow-left"></i>
        </a>
        <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
          <i class="bi bi-building-add me-2" style="color:#e8a020;"></i>Nueva Sucursal
        </h4>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill"></i><?= e($error) ?>
      </div>
      <?php endif; ?>

      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <form method="POST"
                action="<?= BASE_URL ?>/index.php?page=sucursales&action=create"
                class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="row g-3">
              <div class="col-12 col-md-7">
                <label class="form-label fw-semibold required-field">Nombre de la sucursal</label>
                <input type="text" name="nombre" class="form-control"
                       value="<?= e($datos['nombre'] ?? '') ?>"
                       placeholder="Sucursal Piura" maxlength="100" required>
                <div class="invalid-feedback">El nombre es requerido.</div>
              </div>
              <div class="col-12 col-md-5">
                <label class="form-label fw-semibold required-field">Ciudad</label>
                <input type="text" name="ciudad" class="form-control"
                       value="<?= e($datos['ciudad'] ?? '') ?>"
                       placeholder="Piura" maxlength="100" required>
                <div class="invalid-feedback">La ciudad es requerida.</div>
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Dirección</label>
                <input type="text" name="direccion" class="form-control"
                       value="<?= e($datos['direccion'] ?? '') ?>"
                       placeholder="Av. Principal 123, Urb. Centro">
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Teléfono</label>
                <input type="text" name="telefono" class="form-control"
                       value="<?= e($datos['telefono'] ?? '') ?>"
                       placeholder="073-345000">
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Correo</label>
                <input type="email" name="correo" class="form-control"
                       value="<?= e($datos['correo'] ?? '') ?>"
                       placeholder="sucursal@casatornillo.pe">
              </div>
            </div>

            <hr class="my-4">

            <div class="d-flex gap-2 justify-content-end">
              <a href="<?= BASE_URL ?>/index.php?page=sucursales"
                 class="btn btn-outline-secondary">
                <i class="bi bi-x me-1"></i>Cancelar
              </a>
              <button type="submit" class="btn fw-semibold" style="background:#1a3c5e;color:#fff;">
                <i class="bi bi-floppy me-1"></i>Guardar sucursal
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
