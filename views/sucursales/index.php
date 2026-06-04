<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">

  <div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-building me-2" style="color:#e8a020;"></i>Sucursales
    </h4>
    <a href="<?= BASE_URL ?>/index.php?page=sucursales&action=create"
       class="btn btn-sm fw-semibold" style="background:#1a3c5e;color:#fff;">
      <i class="bi bi-plus-circle me-1"></i>Nueva sucursal
    </a>
  </div>

  <div class="row g-4">
    <?php if (empty($sucursales)): ?>
    <div class="col-12">
      <div class="card border-0 shadow-sm text-center py-5 text-muted">
        <i class="bi bi-building fs-2 d-block mb-2"></i>
        No hay sucursales registradas
      </div>
    </div>
    <?php else: ?>
    <?php foreach ($sucursales as $s): ?>
    <div class="col-12 col-md-6 col-xl-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header py-3" style="background:#1a3c5e;">
          <div class="d-flex align-items-center justify-content-between">
            <h6 class="mb-0 text-white fw-bold">
              <i class="bi bi-building me-2" style="color:#e8a020;"></i><?= e($s['nombre']) ?>
            </h6>
            <span class="badge" style="background:#e8a020;color:#1a3c5e;"><?= e($s['ciudad']) ?></span>
          </div>
        </div>
        <div class="card-body">
          <ul class="list-unstyled mb-0">
            <?php if ($s['direccion']): ?>
            <li class="mb-2">
              <i class="bi bi-geo-alt text-muted me-2"></i>
              <span class="small"><?= e($s['direccion']) ?></span>
            </li>
            <?php endif; ?>
            <?php if ($s['telefono']): ?>
            <li class="mb-2">
              <i class="bi bi-telephone text-muted me-2"></i>
              <span class="small"><?= e($s['telefono']) ?></span>
            </li>
            <?php endif; ?>
            <?php if ($s['correo']): ?>
            <li class="mb-2">
              <i class="bi bi-envelope text-muted me-2"></i>
              <span class="small"><?= e($s['correo']) ?></span>
            </li>
            <?php endif; ?>
            <li class="mt-3 pt-2 border-top">
              <i class="bi bi-people text-muted me-2"></i>
              <span class="small fw-semibold"><?= (int)$s['total_usuarios'] ?> usuario(s) asignado(s)</span>
            </li>
          </ul>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between">
          <span class="badge bg-<?= $s['activo'] ? 'success' : 'secondary' ?>">
            <?= $s['activo'] ? 'Activa' : 'Inactiva' ?>
          </span>
          <small class="text-muted">ID: <?= $s['id_sucursal'] ?></small>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
