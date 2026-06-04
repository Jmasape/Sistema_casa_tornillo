<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-truck me-2" style="color:#e8a020;"></i>Proveedores
    </h4>
    <?php if (hasRole('ADMIN')): ?>
    <a href="<?= BASE_URL ?>/index.php?page=proveedores&action=create"
       class="btn btn-sm fw-semibold" style="background:#1a3c5e;color:#fff;">
      <i class="bi bi-plus-circle me-1"></i>Nuevo proveedor
    </a>
    <?php endif; ?>
  </div>

  <div class="row g-3 mb-3">
    <?php if (empty($proveedores)): ?>
    <div class="col-12">
      <div class="card border-0 shadow-sm text-center py-5 text-muted">
        <i class="bi bi-truck fs-2 d-block mb-2"></i>No hay proveedores registrados
      </div>
    </div>
    <?php else: ?>
    <?php foreach ($proveedores as $prov): ?>
    <div class="col-12 col-md-6 col-xl-4">
      <div class="card border-0 shadow-sm h-100 proveedor-card">
        <div class="card-header d-flex justify-content-between align-items-center py-2" style="background:#f8f9fa;">
          <h6 class="mb-0 fw-bold" style="color:#1a3c5e;"><?= e($prov['nombre']) ?></h6>
          <span class="badge bg-secondary"><?= $prov['total_productos'] ?> prod.</span>
        </div>
        <div class="card-body py-2">
          <ul class="list-unstyled small text-muted mb-0">
            <li class="mb-1"><i class="bi bi-hash me-2" style="color:#e8a020;"></i>RUC: <strong><?= e($prov['ruc']) ?></strong></li>
            <?php if ($prov['telefono']): ?>
            <li class="mb-1"><i class="bi bi-telephone me-2"></i><?= e($prov['telefono']) ?></li>
            <?php endif; ?>
            <?php if ($prov['correo']): ?>
            <li class="mb-1"><i class="bi bi-envelope me-2"></i><?= e($prov['correo']) ?></li>
            <?php endif; ?>
            <?php if ($prov['direccion']): ?>
            <li><i class="bi bi-geo-alt me-2"></i><?= e($prov['direccion']) ?></li>
            <?php endif; ?>
          </ul>
        </div>
        <?php if (hasRole('ADMIN')): ?>
        <div class="card-footer bg-white d-flex gap-2 justify-content-end py-2">
          <a href="<?= BASE_URL ?>/index.php?page=proveedores&action=edit&id=<?= $prov['id_proveedor'] ?>"
             class="btn btn-sm btn-outline-primary">
            <i class="bi bi-pencil me-1"></i>Editar
          </a>
          <form method="POST"
                action="<?= BASE_URL ?>/index.php?page=proveedores&action=delete&id=<?= $prov['id_proveedor'] ?>"
                onsubmit="return confirmDelete('¿Desactivar proveedor <?= e(addslashes($prov['nombre'])) ?>?')">
            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger">
              <i class="bi bi-toggle-off"></i>
            </button>
          </form>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <?= paginacion($totalPages, $page, ['page' => 'proveedores']) ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
