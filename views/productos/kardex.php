<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">

  <div class="d-flex align-items-center gap-2 mb-4">
    <a href="<?= BASE_URL ?>/index.php?page=productos" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-journal-text me-2" style="color:#e8a020;"></i>
      Kardex — <?= e($producto['nombre']) ?>
    </h4>
  </div>

  <!-- Resumen del producto -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-6 col-md-3 text-center">
          <div class="text-muted small">Código</div>
          <div class="fw-bold"><code><?= e($producto['codigo']) ?></code></div>
        </div>
        <div class="col-6 col-md-3 text-center">
          <div class="text-muted small">Stock Actual</div>
          <div class="fw-bold fs-4 <?= (int)$producto['stock_actual'] < (int)$producto['stock_minimo'] ? 'text-danger' : 'text-success' ?>">
            <?= number_format((int)$producto['stock_actual']) ?>
          </div>
        </div>
        <div class="col-6 col-md-3 text-center">
          <div class="text-muted small">Stock Mínimo</div>
          <div class="fw-bold"><?= number_format((int)$producto['stock_minimo']) ?></div>
        </div>
        <div class="col-6 col-md-3 text-center">
          <div class="text-muted small">Total movimientos</div>
          <div class="fw-bold"><?= count($movimientos) ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabla kardex -->
  <div class="card border-0 shadow-sm">
    <div class="card-header py-3 d-flex justify-content-between align-items-center" style="background:#1a3c5e;">
      <h6 class="mb-0 text-white fw-semibold"><i class="bi bi-list-ul me-2" style="color:#e8a020;"></i>Historial de Movimientos</h6>
      <span class="badge bg-light text-dark"><?= count($movimientos) ?> movimiento(s)</span>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.875rem;">
          <thead class="table-light">
            <tr>
              <th class="ps-3">#</th>
              <th>Fecha</th>
              <th class="text-center">Tipo</th>
              <th class="text-end">Cantidad</th>
              <th class="text-end fw-bold">Saldo</th>
              <th>Detalle</th>
              <th>Usuario</th>
              <th class="d-none d-md-table-cell">Sucursal</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($movimientos)): ?>
            <tr><td colspan="8" class="text-center text-muted py-5">Sin movimientos registrados</td></tr>
            <?php else: ?>
            <?php foreach ($movimientos as $i => $mov): ?>
            <tr class="<?= $mov['tipo'] === 'ENTRADA' ? 'table-success table-success-light' : '' ?>">
              <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
              <td><?= formatFecha($mov['fecha']) ?></td>
              <td class="text-center">
                <?php if ($mov['tipo'] === 'ENTRADA'): ?>
                <span class="badge badge-entrada"><i class="bi bi-arrow-down me-1"></i>Entrada</span>
                <?php else: ?>
                <span class="badge badge-salida"><i class="bi bi-arrow-up me-1"></i>Salida</span>
                <?php endif; ?>
              </td>
              <td class="text-end fw-semibold <?= $mov['tipo'] === 'ENTRADA' ? 'text-success' : 'text-danger' ?>">
                <?= $mov['tipo'] === 'ENTRADA' ? '+' : '−' ?><?= number_format((int)$mov['cantidad']) ?>
              </td>
              <td class="text-end fw-bold <?= (int)$mov['saldo'] < (int)$producto['stock_minimo'] ? 'text-warning' : '' ?>">
                <?= number_format((int)$mov['saldo']) ?>
              </td>
              <td class="text-muted small"><?= e(mb_substr($mov['detalle'] ?? '', 0, 50)) ?></td>
              <td class="small"><?= e($mov['usuario']) ?></td>
              <td class="small text-muted d-none d-md-table-cell"><?= e($mov['sucursal'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
      <small class="text-muted">Saldo final verificado: <strong><?= number_format((int)$producto['stock_actual']) ?> unidades</strong></small>
      <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-printer me-1"></i>Imprimir
      </button>
    </div>
  </div>

</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
