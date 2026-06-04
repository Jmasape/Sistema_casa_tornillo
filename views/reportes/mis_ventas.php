<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">

  <!-- Encabezado -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-receipt me-2" style="color:#e8a020;"></i>
      Mis Ventas
    </h4>
    <a href="<?= BASE_URL ?>/index.php?page=reportes&action=exportarcsv&tipo=ventas"
       class="btn btn-sm btn-success">
      <i class="bi bi-download me-1"></i>Exportar CSV
    </a>
  </div>

  <!-- Filtros de fecha -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-2">
      <form method="GET" action="<?= BASE_URL ?>/index.php" class="row g-2 align-items-end">
        <input type="hidden" name="page"   value="reportes">
        <input type="hidden" name="action" value="misventas">
        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">Desde</label>
          <input type="date" name="desde" class="form-control form-control-sm"
                 value="<?= e($desde) ?>">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">Hasta</label>
          <input type="date" name="hasta" class="form-control form-control-sm"
                 value="<?= e($hasta) ?>">
        </div>
        <div class="col-12 col-md-2">
          <button type="submit" class="btn btn-sm w-100" style="background:#1a3c5e;color:#fff;">
            <i class="bi bi-funnel me-1"></i>Filtrar
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Resumen -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm text-center py-3">
        <div class="metric-value"><?= count($ventas) ?></div>
        <div class="metric-label">Ventas en el período</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm text-center py-3">
        <div class="metric-value"><?= array_sum(array_column($ventas, 'cantidad')) ?></div>
        <div class="metric-label">Unidades vendidas</div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm text-center py-3">
        <div class="metric-value text-success"><?= formatMonto($totalMonto) ?></div>
        <div class="metric-label">Total (costo referencial)</div>
      </div>
    </div>
  </div>

  <!-- Tabla de ventas -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead style="background:#1a3c5e;color:#fff;">
            <tr>
              <th class="ps-3">Fecha</th>
              <th>Código</th>
              <th>Producto</th>
              <th class="text-center">Cantidad</th>
              <th>Cliente / Referencia</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($ventas)): ?>
            <tr>
              <td colspan="5" class="text-center text-muted py-5">
                <i class="bi bi-cart-x fs-2 d-block mb-2"></i>
                Sin ventas en el período seleccionado
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($ventas as $v): ?>
            <tr>
              <td class="ps-3"><?= formatFecha($v['fecha']) ?></td>
              <td><code><?= e($v['codigo']) ?></code></td>
              <td class="fw-semibold"><?= e($v['nombre_producto']) ?></td>
              <td class="text-center fw-bold text-danger"><?= number_format((int)$v['cantidad']) ?></td>
              <td class="text-muted small"><?= e($v['motivo'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center gap-2 flex-wrap">
      <small class="text-muted">Total: <strong><?= $total ?></strong> venta(s)</small>
      <?= paginacion($totalPages, $page, [
          'page'   => 'reportes',
          'action' => 'misventas',
          'desde'  => $desde,
          'hasta'  => $hasta,
      ]) ?>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
