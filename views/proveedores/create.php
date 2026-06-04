<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-7">
      <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= BASE_URL ?>/index.php?page=proveedores" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h4 class="fw-bold mb-0" style="color:#1a3c5e;"><i class="bi bi-truck me-2" style="color:#e8a020;"></i>Nuevo Proveedor</h4>
      </div>
      <?php if ($error): ?>
      <div class="alert alert-danger d-flex gap-2"><i class="bi bi-exclamation-triangle-fill"></i><?= e($error) ?></div>
      <?php endif; ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <form method="POST" action="<?= BASE_URL ?>/index.php?page=proveedores&action=create" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="row g-3">
              <div class="col-12 col-md-8">
                <label class="form-label fw-semibold required-field">Razón social / Nombre</label>
                <input type="text" name="nombre" class="form-control" value="<?= e($datos['nombre'] ?? '') ?>" required maxlength="200">
              </div>
              <div class="col-12 col-md-4">
                <label class="form-label fw-semibold required-field">RUC (11 dígitos)</label>
                <input type="text" name="ruc" class="form-control" value="<?= e($datos['ruc'] ?? '') ?>" required maxlength="11" pattern="\d{11}">
                <div class="invalid-feedback">RUC debe tener 11 dígitos.</div>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Teléfono</label>
                <input type="text" name="telefono" class="form-control" value="<?= e($datos['telefono'] ?? '') ?>" placeholder="074-000000">
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Correo electrónico</label>
                <input type="email" name="correo" class="form-control" value="<?= e($datos['correo'] ?? '') ?>" placeholder="ventas@proveedor.pe">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Dirección</label>
                <input type="text" name="direccion" class="form-control" value="<?= e($datos['direccion'] ?? '') ?>">
              </div>
            </div>
            <hr class="my-4">
            <div class="d-flex gap-2 justify-content-end">
              <a href="<?= BASE_URL ?>/index.php?page=proveedores" class="btn btn-outline-secondary"><i class="bi bi-x me-1"></i>Cancelar</a>
              <button type="submit" class="btn fw-semibold" style="background:#1a3c5e;color:#fff;"><i class="bi bi-floppy me-1"></i>Guardar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
