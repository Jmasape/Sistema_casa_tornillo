<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8">

      <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= BASE_URL ?>/index.php?page=productos" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h4 class="fw-bold mb-0" style="color:#1a3c5e;"><i class="bi bi-file-earmark-arrow-up me-2" style="color:#e8a020;"></i>Importar Productos desde CSV</h4>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if ($resultado): ?>
      <div class="alert <?= $resultado['importados'] > 0 ? 'alert-success' : 'alert-warning' ?> mb-4">
        <h5 class="fw-bold">Resultado de la importación</h5>
        <div class="row g-2 mt-1">
          <div class="col-6 col-md-3">
            <div class="text-center p-2 bg-white rounded border">
              <div class="fw-bold fs-4 text-success"><?= $resultado['importados'] ?></div>
              <div class="small">Importados</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="text-center p-2 bg-white rounded border">
              <div class="fw-bold fs-4 text-warning"><?= $resultado['omitidos'] ?></div>
              <div class="small">Omitidos</div>
            </div>
          </div>
        </div>
        <?php if (!empty($resultado['errores'])): ?>
        <div class="mt-3">
          <strong>Detalles:</strong>
          <ul class="mb-0 mt-1">
            <?php foreach ($resultado['errores'] as $err): ?>
            <li class="small"><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <div class="row g-4">
        <!-- Formulario de carga -->
        <div class="col-12 col-md-7">
          <div class="card border-0 shadow-sm">
            <div class="card-header py-3" style="background:#1a3c5e;">
              <h6 class="mb-0 text-white"><i class="bi bi-upload me-2" style="color:#e8a020;"></i>Cargar archivo CSV</h6>
            </div>
            <div class="card-body p-4">
              <form method="POST" action="<?= BASE_URL ?>/index.php?page=productos&action=importar"
                    enctype="multipart/form-data" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-4">
                  <label class="form-label fw-semibold required-field">Archivo CSV</label>
                  <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
                  <div class="form-text">Máximo 2MB. Codificación UTF-8 o UTF-8 con BOM.</div>
                  <div class="invalid-feedback">Seleccione un archivo CSV.</div>
                </div>
                <div class="alert alert-info py-2">
                  <small><i class="bi bi-info-circle me-1"></i>Solo se importarán productos con códigos nuevos. Los existentes serán omitidos.</small>
                </div>
                <button type="submit" class="btn fw-semibold w-100" style="background:#1a3c5e;color:#fff;">
                  <i class="bi bi-file-earmark-arrow-up me-1"></i>Importar productos
                </button>
              </form>
            </div>
          </div>
        </div>

        <!-- Instrucciones y plantilla -->
        <div class="col-12 col-md-5">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header py-3" style="background:#f8f9fa;">
              <h6 class="mb-0 fw-bold" style="color:#1a3c5e;"><i class="bi bi-file-text me-2"></i>Formato del CSV</h6>
            </div>
            <div class="card-body">
              <p class="small text-muted">La primera fila debe contener los encabezados:</p>
              <div class="bg-light rounded p-2 font-monospace small mb-3" style="font-size:.75rem;">
                codigo,nombre,descripcion,stock_actual,stock_minimo,precio_costo,id_proveedor,id_categoria
              </div>
              <p class="small text-muted mb-2"><strong>Columnas requeridas:</strong></p>
              <ul class="small text-muted mb-3">
                <li><code>codigo</code> — Código único (requerido)</li>
                <li><code>nombre</code> — Nombre del producto</li>
                <li><code>stock_actual</code> — Stock inicial (número)</li>
                <li><code>stock_minimo</code> — Stock mínimo (número)</li>
                <li><code>precio_costo</code> — Precio en S/. (decimal)</li>
                <li><code>id_proveedor</code> — ID del proveedor</li>
                <li><code>id_categoria</code> — ID de la categoría</li>
              </ul>
              <p class="small text-muted mb-2"><strong>Ejemplo de línea:</strong></p>
              <div class="bg-light rounded p-2 font-monospace" style="font-size:.72rem;">
                TOR-100,Tornillo hex 1/4,Grado 5,100,30,0.08,1,1
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
