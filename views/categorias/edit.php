<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-6">
      <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= BASE_URL ?>/index.php?page=categorias" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h4 class="fw-bold mb-0" style="color:#1a3c5e;"><i class="bi bi-pencil-square me-2" style="color:#e8a020;"></i>Editar Categoría</h4>
      </div>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <form method="POST" action="<?= BASE_URL ?>/index.php?page=categorias&action=edit&id=<?= $categoria['id_categoria'] ?>" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="mb-3">
              <label class="form-label fw-semibold required-field">Nombre</label>
              <input type="text" name="nombre" class="form-control" value="<?= e($categoria['nombre']) ?>" required maxlength="100">
            </div>
            <div class="mb-4">
              <label class="form-label fw-semibold">Descripción</label>
              <textarea name="descripcion" class="form-control" rows="2"><?= e($categoria['descripcion'] ?? '') ?></textarea>
            </div>
            <div class="d-flex gap-2 justify-content-end">
              <a href="<?= BASE_URL ?>/index.php?page=categorias" class="btn btn-outline-secondary"><i class="bi bi-x me-1"></i>Cancelar</a>
              <button type="submit" class="btn fw-semibold" style="background:#1a3c5e;color:#fff;"><i class="bi bi-floppy me-1"></i>Actualizar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
