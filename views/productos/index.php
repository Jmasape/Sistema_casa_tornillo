<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">

  <!-- Encabezado -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-box-seam me-2" style="color:#e8a020;"></i>Productos
    </h4>
    <?php if (hasRole('ADMIN')): ?>
    <a href="<?= BASE_URL ?>/index.php?page=productos&action=create"
       class="btn btn-sm fw-semibold" style="background:#1a3c5e;color:#fff;">
      <i class="bi bi-plus-circle me-1"></i>Nuevo producto
    </a>
    <?php endif; ?>
  </div>

  <!-- Barra de búsqueda -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3">
      <div class="row g-2 align-items-center">
        <div class="col-12 col-md-6">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input type="text" id="buscarInput" class="form-control border-start-0"
                   placeholder="Buscar por código o nombre..." autocomplete="off">
            <button class="btn btn-outline-secondary" type="button" id="limpiarBusqueda">
              <i class="bi bi-x"></i>
            </button>
          </div>
        </div>
        <div class="col-12 col-md-6 text-md-end">
          <small class="text-muted">Total: <strong><?= $total ?></strong> producto(s)</small>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabla -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tablaProductos">
          <thead style="background:#1a3c5e;color:#fff;">
            <tr>
              <th class="ps-3">Código</th>
              <th>Nombre</th>
              <th>Proveedor</th>
              <th class="text-center">Stock Actual</th>
              <th class="text-center">Stock Mín.</th>
              <th class="text-center">Estado</th>
              <?php if (hasRole('ADMIN')): ?><th class="text-center">Acciones</th><?php endif; ?>
            </tr>
          </thead>
          <tbody id="tbodyProductos">
            <?php if (empty($productos)): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-5">
                <i class="bi bi-inbox fs-2 d-block mb-2"></i>No hay productos registrados
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($productos as $p): ?>
            <?php $bajoBadge = (int)$p['stock_actual'] < (int)$p['stock_minimo']; ?>
            <tr class="<?= $bajoBadge ? 'table-warning' : '' ?>">
              <td class="ps-3">
                <code class="fw-semibold"><?= e($p['codigo']) ?></code>
              </td>
              <td>
                <span class="fw-semibold"><?= e($p['nombre']) ?></span>
                <?php if (!empty($p['descripcion'])): ?>
                <br><small class="text-muted"><?= e(mb_substr($p['descripcion'], 0, 60)) ?>…</small>
                <?php endif; ?>
              </td>
              <td><?= e($p['nombre_proveedor'] ?? '—') ?></td>
              <td class="text-center fw-bold <?= $bajoBadge ? 'text-danger' : 'text-success' ?>">
                <?= number_format((int)$p['stock_actual']) ?>
              </td>
              <td class="text-center text-muted"><?= number_format((int)$p['stock_minimo']) ?></td>
              <td class="text-center">
                <?php if ((int)$p['stock_actual'] === 0): ?>
                  <span class="badge bg-danger">Crítico</span>
                <?php elseif ($bajoBadge): ?>
                  <span class="badge bg-warning text-dark">Bajo</span>
                <?php else: ?>
                  <span class="badge bg-success">Normal</span>
                <?php endif; ?>
              </td>
              <?php if (hasRole('ADMIN')): ?>
              <td class="text-center">
                <a href="<?= BASE_URL ?>/index.php?page=productos&action=edit&id=<?= $p['id_producto'] ?>"
                   class="btn btn-sm btn-outline-primary me-1" title="Editar">
                  <i class="bi bi-pencil"></i>
                </a>
                <form method="POST"
                      action="<?= BASE_URL ?>/index.php?page=productos&action=delete&id=<?= $p['id_producto'] ?>"
                      class="d-inline"
                      onsubmit="return confirmDelete('¿Desactivar el producto &quot;<?= e(addslashes($p['nombre'])) ?>&quot;?')">
                  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Desactivar">
                    <i class="bi bi-toggle-off"></i>
                  </button>
                </form>
              </td>
              <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white border-top">
      <?= paginacion($totalPages, $page, ['page' => 'productos']) ?>
    </div>
    <?php endif; ?>
  </div>

</div><!-- /container -->

<script>
const buscarInput = document.getElementById('buscarInput');
const limpiarBtn  = document.getElementById('limpiarBusqueda');
const tbody       = document.getElementById('tbodyProductos');
let   searchTimer = null;

// Guardar el HTML original del tbody para restaurarlo al limpiar
// (evita location.reload() que causaba que solo se pudiera escribir una letra)
const tbodyOriginal = tbody ? tbody.innerHTML : '';

buscarInput.addEventListener('input', function () {
  clearTimeout(searchTimer);
  const q = this.value.trim();

  if (q.length < 2) {
    // Restaurar filas originales SIN recargar la página
    if (tbody) tbody.innerHTML = tbodyOriginal;
    return;
  }

  searchTimer = setTimeout(() => {
    fetch(`<?= BASE_URL ?>/index.php?page=productos&action=search&q=` + encodeURIComponent(q))
      .then(r => r.json())
      .then(data => renderTabla(data))
      .catch(() => {});
  }, 350);
});

limpiarBtn.addEventListener('click', () => {
  buscarInput.value = '';
  if (tbody) tbody.innerHTML = tbodyOriginal; // Restaurar sin recargar
  buscarInput.focus();
});

function renderTabla(productos) {
  if (!tbody) return;

  if (!productos.length) {
    tbody.innerHTML = `<tr>
      <td colspan="7" class="text-center text-muted py-5">
        <i class="bi bi-search fs-2 d-block mb-2 opacity-50"></i>
        Sin resultados para la búsqueda
      </td></tr>`;
    return;
  }

  tbody.innerHTML = productos.map(p => {
    const bajo        = parseInt(p.stock_actual) < parseInt(p.stock_minimo);
    const critico     = parseInt(p.stock_actual) === 0;
    const estadoBadge = critico
      ? '<span class="badge bg-danger">Crítico</span>'
      : bajo
        ? '<span class="badge bg-warning text-dark">Bajo</span>'
        : '<span class="badge bg-success">Normal</span>';
    const stockClass  = bajo ? 'text-danger' : 'text-success';

    <?php if (hasRole('ADMIN')): ?>
    const acciones = `
      <td class="text-center">
        <a href="<?= BASE_URL ?>/index.php?page=productos&action=edit&id=${p.id_producto}"
           class="btn btn-sm btn-outline-primary me-1" title="Editar">
          <i class="bi bi-pencil"></i>
        </a>
        <a href="<?= BASE_URL ?>/index.php?page=productos&action=kardex&id=${p.id_producto}"
           class="btn btn-sm btn-outline-secondary" title="Kardex">
          <i class="bi bi-journal-text"></i>
        </a>
      </td>`;
    <?php else: ?>
    const acciones = '';
    <?php endif; ?>

    return `<tr class="${bajo ? 'table-warning' : ''}">
      <td class="ps-3"><code class="fw-semibold">${esc(p.codigo)}</code></td>
      <td>
        <span class="fw-semibold">${esc(p.nombre)}</span>
        ${p.descripcion ? `<br><small class="text-muted">${esc(p.descripcion.substring(0,60))}…</small>` : ''}
      </td>
      <td>${esc(p.nombre_proveedor || '—')}</td>
      <td class="text-center fw-bold ${stockClass}">${p.stock_actual}</td>
      <td class="text-center text-muted">${p.stock_minimo}</td>
      <td class="text-center">${estadoBadge}</td>
      ${acciones}
    </tr>`;
  }).join('');
}

function esc(s) {
  return String(s ?? '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
