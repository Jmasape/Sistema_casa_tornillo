<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">

  <!-- Título -->
  <div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-speedometer2 me-2" style="color:#e8a020;"></i>Dashboard
    </h4>
    <span class="text-muted small"><i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y H:i') ?></span>
  </div>

  <!-- Alerta stock bajo -->
  <?php if ($cantBajoStock > 0): ?>
  <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <div>
      <strong><?= $cantBajoStock ?> producto(s)</strong> con stock por debajo del mínimo.
      <a href="<?= BASE_URL ?>/index.php?page=reportes&action=stock" class="alert-link ms-1">Ver reporte →</a>
    </div>
  </div>
  <?php endif; ?>

  <!-- Alerta saldo en nivel inicial -->
  <?php if ($cantNivelInicial > 0): ?>
  <div class="alert alert-info d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-arrow-counterclockwise fs-5"></i>
    <div>
      <strong><?= $cantNivelInicial ?> producto(s)</strong> con saldo igual o por debajo de su stock inicial.
      <a href="<?= BASE_URL ?>/index.php?page=reportes&action=stock" class="alert-link ms-1">Ver reporte →</a>
    </div>
  </div>
  <?php endif; ?>

  <!-- ══ KPIs FILA 1 ══ -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-sm-4 col-xl-2">
      <div class="card metric-card border-0 shadow-sm h-100">
        <div class="card-body text-center py-3">
          <div class="metric-icon bg-primary-soft mx-auto mb-2"><i class="bi bi-box-seam text-primary fs-4"></i></div>
          <div class="metric-value"><?= $totalProductos ?></div>
          <div class="metric-label">Productos</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-sm-4 col-xl-2">
      <div class="card metric-card border-0 shadow-sm h-100">
        <div class="card-body text-center py-3">
          <div class="metric-icon bg-success-soft mx-auto mb-2"><i class="bi bi-box-arrow-in-down text-success fs-4"></i></div>
          <div class="metric-value"><?= $entradasHoy ?></div>
          <div class="metric-label">Entradas hoy</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-sm-4 col-xl-2">
      <div class="card metric-card border-0 shadow-sm h-100">
        <div class="card-body text-center py-3">
          <div class="metric-icon bg-orange-soft mx-auto mb-2"><i class="bi bi-box-arrow-up text-warning fs-4"></i></div>
          <div class="metric-value"><?= $salidasHoy ?></div>
          <div class="metric-label">Salidas hoy</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-sm-4 col-xl-2">
      <div class="card metric-card border-0 shadow-sm h-100">
        <div class="card-body text-center py-3">
          <div class="metric-icon bg-danger-soft mx-auto mb-2"><i class="bi bi-exclamation-triangle text-danger fs-4"></i></div>
          <div class="metric-value <?= $cantBajoStock > 0 ? 'text-danger' : '' ?>"><?= $cantBajoStock ?></div>
          <div class="metric-label">Bajo mínimo</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-sm-4 col-xl-2">
      <div class="card metric-card border-0 shadow-sm h-100">
        <div class="card-body text-center py-3">
          <div class="metric-icon bg-success-soft mx-auto mb-2"><i class="bi bi-cash-stack text-success fs-4"></i></div>
          <div class="metric-value text-success" style="font-size:1.1rem;"><?= formatMonto($valorInventario) ?></div>
          <div class="metric-label">Valor inventario</div>
        </div>
      </div>
    </div>
    <?php if (hasRole('ADMIN') || hasRole('ALMACEN')): ?>
    <div class="col-6 col-sm-4 col-xl-2">
      <div class="card metric-card border-0 shadow-sm h-100">
        <a href="<?= BASE_URL ?>/index.php?page=ordenes" class="text-decoration-none">
          <div class="card-body text-center py-3">
            <div class="metric-icon bg-primary-soft mx-auto mb-2"><i class="bi bi-cart-plus text-primary fs-4"></i></div>
            <div class="metric-value"><?= $ocPendientes ?></div>
            <div class="metric-label">Compras Pendientes</div>
          </div>
        </a>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- ══ GRÁFICAS ══ -->
  <div class="row g-3 mb-4">
    <!-- Barras: movimientos 7 días -->
    <div class="col-12 col-lg-7">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header py-3" style="background:#1a3c5e;">
          <h6 class="mb-0 text-white fw-semibold">
            <i class="bi bi-bar-chart me-2" style="color:#e8a020;"></i>
            Movimientos — Últimos 7 días
          </h6>
        </div>
        <div class="card-body">
          <canvas id="chartMovimientos" height="200"></canvas>
        </div>
      </div>
    </div>

    <!-- Dona: estado del stock -->
    <div class="col-12 col-lg-5">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header py-3" style="background:#1a3c5e;">
          <h6 class="mb-0 text-white fw-semibold">
            <i class="bi bi-pie-chart me-2" style="color:#e8a020;"></i>
            Estado del Stock
          </h6>
        </div>
        <div class="card-body d-flex flex-column align-items-center justify-content-center">
          <canvas id="chartStock" style="max-height:200px;"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- ══ FILA INFERIOR ══ -->
  <div class="row g-3">

    <!-- Top 5 productos vendidos -->
    <?php if (!empty($topVentas)): ?>
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header py-3" style="background:#1a3c5e;">
          <h6 class="mb-0 text-white fw-semibold">
            <i class="bi bi-trophy me-2" style="color:#e8a020;"></i>Top 5 — Ventas del mes
          </h6>
        </div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush">
            <?php foreach ($topVentas as $i => $tv): ?>
            <li class="list-group-item d-flex align-items-center justify-content-between py-2">
              <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill" style="background:#e8a020;color:#1a3c5e;min-width:24px;"><?= $i + 1 ?></span>
                <div>
                  <div class="small fw-semibold"><?= e($tv['nombre']) ?></div>
                  <div class="text-muted" style="font-size:.75rem;"><?= e($tv['codigo']) ?></div>
                </div>
              </div>
              <span class="badge bg-success"><?= number_format((int)$tv['total_vendido']) ?></span>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Últimos movimientos -->
    <div class="col-12 col-md-<?= !empty($topVentas) ? '8' : '12' ?>">
      <div class="card border-0 shadow-sm">
        <div class="card-header d-flex align-items-center justify-content-between py-3" style="background:#1a3c5e;">
          <h6 class="mb-0 text-white fw-semibold">
            <i class="bi bi-clock-history me-2" style="color:#e8a020;"></i>Últimos 10 Movimientos
          </h6>
          <a href="<?= BASE_URL ?>/index.php?page=reportes&action=movimientos" class="btn btn-sm btn-outline-light">Ver todos</a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle" style="font-size:.875rem;">
              <thead class="table-light">
                <tr>
                  <th>Producto</th>
                  <th class="text-center">Tipo</th>
                  <th class="text-end">Cant.</th>
                  <th>Fecha</th>
                  <th class="d-none d-md-table-cell">Usuario</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($ultimosMovimientos)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Sin movimientos</td></tr>
                <?php else: ?>
                <?php foreach ($ultimosMovimientos as $mov): ?>
                <tr>
                  <td>
                    <span class="fw-semibold"><?= e($mov['producto']) ?></span>
                    <br><small class="text-muted"><?= e($mov['codigo']) ?></small>
                  </td>
                  <td class="text-center">
                    <?php if ($mov['tipo'] === 'ENTRADA'): ?>
                    <span class="badge badge-entrada"><i class="bi bi-arrow-down me-1"></i>Entrada</span>
                    <?php else: ?>
                    <span class="badge badge-salida"><i class="bi bi-arrow-up me-1"></i><?= e($mov['tipo_detalle'] ?? 'Salida') ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end fw-bold"><?= number_format((int)$mov['cantidad']) ?></td>
                  <td><?= formatFecha($mov['fecha']) ?></td>
                  <td class="small text-muted d-none d-md-table-cell"><?= e($mov['usuario'] . ' ' . $mov['apellido']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const labels   = <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>;
const entradas = <?= json_encode($chartEntradas) ?>;
const salidas  = <?= json_encode($chartSalidas) ?>;
const stock    = <?= json_encode($stockStatus) ?>;

// Gráfica de barras: movimientos
new Chart(document.getElementById('chartMovimientos'), {
  type: 'bar',
  data: {
    labels: labels.length ? labels : ['Sin datos'],
    datasets: [
      { label: 'Entradas', data: entradas, backgroundColor: 'rgba(25,135,84,.75)', borderRadius: 4 },
      { label: 'Salidas',  data: salidas,  backgroundColor: 'rgba(220,53,69,.75)',  borderRadius: 4 }
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'top' } },
    scales: {
      y: { beginAtZero: true, ticks: { precision: 0 } }
    }
  }
});

// Gráfica de dona: estado stock
new Chart(document.getElementById('chartStock'), {
  type: 'doughnut',
  data: {
    labels: ['Normal', 'Bajo', 'Crítico'],
    datasets: [{
      data: [parseInt(stock?.normal||0), parseInt(stock?.bajo||0), parseInt(stock?.critico||0)],
      backgroundColor: ['#198754','#ffc107','#dc3545'],
      borderWidth: 2,
      borderColor: '#fff'
    }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { position: 'bottom' },
      tooltip: {
        callbacks: {
          label: ctx => ` ${ctx.label}: ${ctx.parsed} producto(s)`
        }
      }
    },
    cutout: '65%'
  }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
