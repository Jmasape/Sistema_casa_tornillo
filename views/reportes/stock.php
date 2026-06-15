<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-clipboard-data me-2" style="color:#e8a020;"></i>Reporte de Stock Actual
    </h4>
    <div class="d-flex gap-2 flex-wrap">
      <button type="button" onclick="descargarPDF()" class="btn btn-sm btn-danger">
        <i class="bi bi-file-earmark-pdf me-1"></i>Descargar PDF
      </button>
      <a href="<?= url('reportes','exportarcsv') ?>?tipo=stock"
         class="btn btn-sm btn-success">
        <i class="bi bi-download me-1"></i>Exportar CSV
      </a>
    </div>
  </div>

  <!-- Filtros -->
  <div class="row g-3 mb-3">
    <div class="col-12 col-md-7">
      <form method="GET" action="<?= url('reportes','stock') ?>" class="d-flex gap-2">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="filtro" class="form-control"
                 placeholder="Filtrar por nombre o código..."
                 value="<?= e($_GET['filtro'] ?? '') ?>">
          <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
          <?php if (!empty($_GET['filtro'])): ?>
          <a href="<?= url('reportes','stock') ?>" class="btn btn-outline-danger"><i class="bi bi-x"></i></a>
          <?php endif; ?>
        </div>
      </form>
    </div>
    <div class="col-12 col-md-5 d-flex align-items-center gap-2 flex-wrap">
      <span class="badge bg-success fs-6 px-3 py-2">
        <i class="bi bi-check-circle me-1"></i>
        <?= count(array_filter($productos, fn($p) => $p['estado_stock'] === 'NORMAL')) ?> Normal
      </span>
      <span class="badge bg-warning text-dark fs-6 px-3 py-2">
        <i class="bi bi-exclamation me-1"></i>
        <?= count(array_filter($productos, fn($p) => $p['estado_stock'] === 'BAJO')) ?> Bajo
      </span>
      <span class="badge bg-danger fs-6 px-3 py-2">
        <i class="bi bi-x-circle me-1"></i>
        <?= count(array_filter($productos, fn($p) => $p['estado_stock'] === 'CRITICO')) ?> Crítico
      </span>
      <span class="badge bg-info text-dark fs-6 px-3 py-2">
        <i class="bi bi-arrow-counterclockwise me-1"></i>
        <?= $cantNivelInicial ?> En nivel inicial
      </span>
    </div>
  </div>

  <?php if ($cantBajo > 0): ?>
  <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <strong><?= $cantBajo ?> producto(s)</strong> requieren reabastecimiento.
  </div>
  <?php endif; ?>

  <?php if ($cantNivelInicial > 0): ?>
  <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-arrow-counterclockwise"></i>
    <strong><?= $cantNivelInicial ?> producto(s)</strong> con saldo igual o por debajo de su stock inicial.
  </div>
  <?php endif; ?>

  <!-- Tabla de stock -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tablaStock">
          <thead style="background:#1a3c5e;color:#fff;">
            <tr>
              <th class="ps-3">Código</th>
              <th>Nombre</th>
              <th>Categoría</th>
              <th>Proveedor</th>
              <th class="text-center">Stock Actual</th>
              <th class="text-center">Stock Inicial</th>
              <th class="text-center">Stock Mín.</th>
              <th class="text-center">Estado</th>
              <th class="text-end pe-3">Precio Costo</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($productos)): ?>
            <tr>
              <td colspan="9" class="text-center text-muted py-5">
                <i class="bi bi-inbox fs-2 d-block mb-2"></i>Sin productos encontrados
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($productos as $p): ?>
            <tr class="<?= $p['estado_stock'] === 'CRITICO' ? 'table-danger' : ($p['estado_stock'] === 'BAJO' ? 'table-warning' : '') ?>">
              <td class="ps-3"><code class="fw-semibold"><?= e($p['codigo']) ?></code></td>
              <td class="fw-semibold"><?= e($p['nombre']) ?></td>
              <td class="small text-muted"><?= e($p['nombre_categoria'] ?? '—') ?></td>
              <td class="small"><?= e($p['nombre_proveedor'] ?? '—') ?></td>
              <td class="text-center fw-bold <?= $p['estado_stock'] === 'NORMAL' ? 'text-success' : 'text-danger' ?>">
                <?= number_format((int)$p['stock_actual']) ?>
              </td>
              <td class="text-center text-muted"><?= number_format((int)($p['stock_inicial'] ?? 0)) ?></td>
              <td class="text-center text-muted"><?= number_format((int)$p['stock_minimo']) ?></td>
              <td class="text-center">
                <?php match($p['estado_stock']) {
                  'CRITICO' => print('<span class="badge bg-danger">Crítico</span>'),
                  'BAJO'    => print('<span class="badge bg-warning text-dark">Bajo</span>'),
                  default   => print('<span class="badge bg-success">Normal</span>'),
                }; ?>
                <?php if (!empty($p['en_nivel_inicial'])): ?>
                <span class="badge bg-info text-dark" title="Saldo igual o por debajo del stock inicial">
                  <i class="bi bi-arrow-counterclockwise"></i>
                </span>
                <?php endif; ?>
              </td>
              <td class="text-end pe-3 text-muted small">
                <?= $p['precio_costo'] ? formatMonto((float)$p['precio_costo']) : '—' ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card-footer bg-white text-muted small border-top">
      Total: <strong><?= count($productos) ?></strong> producto(s) —
      Valor inventario referencial:
      <strong>
        <?= formatMonto(array_sum(array_map(fn($p) => (float)$p['stock_actual'] * (float)($p['precio_costo'] ?? 0), $productos))) ?>
      </strong>
    </div>
  </div>
</div>

<!-- jsPDF + AutoTable -->
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<script>
function descargarPDF() {
    const { jsPDF } = window.jspdf;
    const doc  = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    const fecha = new Date().toLocaleDateString('es-PE', { day:'2-digit', month:'2-digit', year:'numeric' });
    const hora  = new Date().toLocaleTimeString('es-PE', { hour:'2-digit', minute:'2-digit' });

    // ── Encabezado ──────────────────────────────────────────────
    doc.setFillColor(26, 60, 94);
    doc.rect(0, 0, 297, 22, 'F');

    doc.setTextColor(255, 255, 255);
    doc.setFontSize(14);
    doc.setFont('helvetica', 'bold');
    doc.text('LA CASA DEL TORNILLO S.R.L.', 14, 10);

    doc.setFontSize(9);
    doc.setFont('helvetica', 'normal');
    doc.text('Chiclayo — Piura, Perú', 14, 16);

    doc.setFontSize(11);
    doc.setFont('helvetica', 'bold');
    doc.text('REPORTE DE STOCK ACTUAL', 297 - 14, 10, { align: 'right' });
    doc.setFontSize(8);
    doc.setFont('helvetica', 'normal');
    doc.text('Generado: ' + fecha + ' ' + hora, 297 - 14, 16, { align: 'right' });

    // ── Tabla ────────────────────────────────────────────────────
    doc.autoTable({
        html: '#tablaStock',
        startY: 28,
        styles: {
            fontSize: 8,
            cellPadding: 2,
            overflow: 'linebreak',
        },
        headStyles: {
            fillColor: [26, 60, 94],
            textColor: 255,
            fontStyle: 'bold',
            fontSize: 8,
        },
        alternateRowStyles: {
            fillColor: [245, 247, 250],
        },
        columnStyles: {
            0: { cellWidth: 20 },  // Código
            1: { cellWidth: 48 },  // Nombre
            2: { cellWidth: 24 },  // Categoría
            3: { cellWidth: 34 },  // Proveedor
            4: { cellWidth: 18, halign: 'center' }, // Stock actual
            5: { cellWidth: 18, halign: 'center' }, // Stock inicial
            6: { cellWidth: 18, halign: 'center' }, // Stock mín
            7: { cellWidth: 18, halign: 'center' }, // Estado
            8: { cellWidth: 22, halign: 'right'  }, // Precio
        },
        didParseCell: function (data) {
            // Colorear filas según estado
            if (data.section === 'body') {
                const row = data.row.raw;
                if (row && row.classList) {
                    if (row.classList.contains('table-danger')) {
                        data.cell.styles.fillColor = [255, 220, 220];
                    } else if (row.classList.contains('table-warning')) {
                        data.cell.styles.fillColor = [255, 243, 205];
                    }
                }
            }
        },
        margin: { left: 14, right: 14 },
    });

    // ── Pie de página ────────────────────────────────────────────
    const pageCount = doc.internal.getNumberOfPages();
    for (let i = 1; i <= pageCount; i++) {
        doc.setPage(i);
        doc.setFontSize(7);
        doc.setTextColor(150);
        doc.text('Pág. ' + i + ' / ' + pageCount, 297 - 14, 205, { align: 'right' });
        doc.text('La Casa del Tornillo S.R.L. — Sistema de Inventario', 14, 205);
    }

    doc.save('stock_actual_' + fecha.replace(/\//g, '-') + '.pdf');
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
