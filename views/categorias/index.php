<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;"><i class="bi bi-tags me-2" style="color:#e8a020;"></i>Categorías de Productos</h4>
    <a href="<?= BASE_URL ?>/index.php?page=categorias&action=create" class="btn btn-sm fw-semibold" style="background:#1a3c5e;color:#fff;">
      <i class="bi bi-plus-circle me-1"></i>Nueva categoría
    </a>
  </div>
  <div class="row g-3">
    <?php if (empty($categorias)): ?>
    <div class="col-12"><div class="card border-0 shadow-sm text-center py-5 text-muted"><i class="bi bi-tags fs-2 d-block mb-2"></i>Sin categorías</div></div>
    <?php else: ?>
    <?php foreach ($categorias as $cat): ?>
    <div class="col-12 col-sm-6 col-xl-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body d-flex align-items-center gap-3 py-3">
          <div class="category-icon"><i class="bi bi-tag-fill fs-4" style="color:#e8a020;"></i></div>
          <div class="flex-grow-1">
            <div class="fw-bold"><?= e($cat['nombre']) ?></div>
            <div class="text-muted small"><?= e($cat['descripcion'] ?? '—') ?></div>
          </div>
          <span class="badge" style="background:#e8a020;color:#1a3c5e;"><?= $cat['total_productos'] ?></span>
        </div>
        <div class="card-footer bg-white d-flex gap-2 justify-content-end py-2">
          <a href="<?= BASE_URL ?>/index.php?page=categorias&action=edit&id=<?= $cat['id_categoria'] ?>"
             class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Editar</a>
          <form method="POST" action="<?= BASE_URL ?>/index.php?page=categorias&action=delete&id=<?= $cat['id_categoria'] ?>"
                onsubmit="return confirmDelete('¿Desactivar la categoría &quot;<?= e(addslashes($cat['nombre'])) ?>&quot;?')">
            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-toggle-off"></i></button>
          </form>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
