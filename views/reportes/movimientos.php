<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-arrow-left-right me-2" style="color:#e8a020;"></i>Reporte de Movimientos
    </h4>
    <div class="d-flex gap-2 flex-wrap">
      <button type="button" onclick="descargarPDF()" class="btn btn-sm btn-danger">
        <i class="bi bi-file-earmark-pdf me-1"></i>Descargar PDF
      </button>
      <a href="<?= url('reportes','exportarcsv') ?>?tipo=movimientos"
         class="btn btn-sm btn-success">
        <i class="bi bi-download me-1"></i>Exportar CSV
      </a>
    </div>
  </div>

  <!-- Filtros -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
      <form method="GET" action="<?= url('reportes','movimientos') ?>" class="row g-2 align-items-end">

        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Desde</label>
          <input type="date" name="desde" class="form-control form-control-sm" value="<?= e($desde) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Hasta</label>
          <input type="date" name="hasta" class="form-control form-control-sm" value="<?= e($hasta) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Tipo</label>
          <select name="tipo" class="form-select form-select-sm">
            <option value="">Todos</option>
            <option value="ENTRADA" <?= $tipo === 'ENTRADA' ? 'selected' : '' ?>>Entrada</option>
            <option value="SALIDA"  <?= $tipo === 'SALIDA'  ? 'selected' : '' ?>>Salida</option>
          </select>
        </div>
        <div class="col-12 col-md-3">
          <label class="form-label small fw-semibold mb-1">Producto</label>
          <select name="id_producto" class="form-select form-select-sm s2-static">
            <option value="">— Todos los productos —</option>
            <?php foreach ($productosSelect as $ps): ?>
            <option value="<?= $ps['id_producto'] ?>"
              <?= ((int)$idProd === (int)$ps['id_producto']) ? 'selected' : '' ?>>
              [<?= e($ps['codigo']) ?>] <?= e($ps['nombre']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if (hasRole('ADMIN') && !empty($sucursales)): ?>
        <div class="col-12 col-md-2">
          <label class="form-label small fw-semibold mb-1">Sucursal</label>
          <select name="id_sucursal" class="form-select form-select-sm">
            <option value="">Todas</option>
            <?php foreach ($sucursales as $s): ?>
            <option value="<?= $s['id_sucursal'] ?>"
              <?= ($idSucFiltro === (int)$s['id_sucursal']) ? 'selected' : '' ?>>
              <?= e($s['nombre']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="col-12 col-md-1 d-flex gap-1">
          <button type="submit" class="btn btn-sm flex-fill" style="background:#1a3c5e;color:#fff;">
            <i class="bi bi-funnel"></i>
          </button>
          <a href="<?= url('reportes','movimientos') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-x"></i>
          </a>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabla de movimientos -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tablaMovimientos">
          <thead style="background:#1a3c5e;color:#fff;">
            <tr>
              <th class="ps-3">Fecha</th>
              <th class="text-center">Tipo</th>
              <th>Código</th>
              <th>Producto</th>
              <th class="text-center">Cantidad</th>
              <th>Detalle</th>
              <th>Usuario</th>
              <?php if (hasRole('ADMIN')): ?><th>Sucursal</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($movimientos)): ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-5">
                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                Sin movimientos para los filtros seleccionados
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($movimientos as $mov): ?>
            <tr>
              <td class="ps-3"><?= formatFecha($mov['fecha']) ?></td>
              <td class="text-center">
                <?php if ($mov['tipo'] === 'ENTRADA'): ?>
                <span class="badge badge-entrada"><i class="bi bi-arrow-down me-1"></i>Entrada</span>
                <?php else: ?>
                <span class="badge badge-salida"><i class="bi bi-arrow-up me-1"></i><?= e($mov['tipo_detalle'] ?? 'Salida') ?></span>
                <?php endif; ?>
              </td>
              <td><code><?= e($mov['codigo']) ?></code></td>
              <td class="fw-semibold"><?= e($mov['producto']) ?></td>
              <td class="text-center fw-bold"><?= number_format((int)$mov['cantidad']) ?></td>
              <td class="small text-muted"><?= e(mb_substr($mov['detalle'] ?? '', 0, 40)) ?></td>
              <td class="small"><?= e($mov['usuario'] . ' ' . $mov['apellido']) ?></td>
              <?php if (hasRole('ADMIN')): ?>
              <td class="small text-muted"><?= e($mov['sucursal'] ?? '—') ?></td>
              <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
      <small class="text-muted">Mostrando <?= count($movimientos) ?> de <?= $total ?> movimiento(s)</small>
      <?= paginacion($totalPages, $page, [
          'page'        => 'reportes',
          'action'      => 'movimientos',
          'desde'       => $desde,
          'hasta'       => $hasta,
          'tipo'        => $tipo,
          'id_producto' => $idProd ?: '',
      ]) ?>
    </div>
  </div>
</div>

<!-- jsPDF + AutoTable -->
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<script>
function descargarPDF() {
    const { jsPDF } = window.jspdf;
    const doc   = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    const fecha = new Date().toLocaleDateString('es-PE', { day:'2-digit', month:'2-digit', year:'numeric' });
    const hora  = new Date().toLocaleTimeString('es-PE', { hour:'2-digit', minute:'2-digit' });

    // ── Filtros aplicados (para mostrar en PDF) ─────────────────
    const filtros = [];
    <?php if ($desde): ?> filtros.push('Desde: <?= e($desde) ?>'); <?php endif; ?>
    <?php if ($hasta):  ?> filtros.push('Hasta: <?= e($hasta) ?>');  <?php endif; ?>
    <?php if ($tipo):   ?> filtros.push('Tipo: <?= e($tipo) ?>');    <?php endif; ?>
    const filtroStr = filtros.length ? filtros.join('  |  ') : 'Sin filtros adicionales';

    // ── Encabezado ──────────────────────────────────────────────
    doc.setFillColor(26, 60, 94);
    doc.rect(0, 0, 297, 26, 'F');

    doc.setTextColor(255, 255, 255);
    doc.setFontSize(14);
    doc.setFont('helvetica', 'bold');
    doc.text('LA CASA DEL TORNILLO S.R.L.', 14, 10);

    doc.setFontSize(9);
    doc.setFont('helvetica', 'normal');
    doc.text('Chiclayo — Piura, Perú', 14, 16);
    doc.setFontSize(7.5);
    doc.setTextColor(200, 220, 255);
    doc.text(filtroStr, 14, 22);

    doc.setTextColor(255, 255, 255);
    doc.setFontSize(11);
    doc.setFont('helvetica', 'bold');
    doc.text('REPORTE DE MOVIMIENTOS', 297 - 14, 10, { align: 'right' });
    doc.setFontSize(8);
    doc.setFont('helvetica', 'normal');
    doc.text('Generado: ' + fecha + ' ' + hora, 297 - 14, 16, { align: 'right' });
    doc.text('Total: <?= $total ?> movimiento(s)', 297 - 14, 22, { align: 'right' });

    // ── Tabla ────────────────────────────────────────────────────
    doc.autoTable({
        html: '#tablaMovimientos',
        startY: 32,
        styles: { fontSize: 8, cellPadding: 2 },
        headStyles: {
            fillColor: [26, 60, 94],
            textColor: 255,
            fontStyle: 'bold',
        },
        alternateRowStyles: { fillColor: [245, 247, 250] },
        columnStyles: {
            0: { cellWidth: 22 },   // Fecha
            1: { cellWidth: 20, halign: 'center' }, // Tipo
            2: { cellWidth: 22 },   // Código
            3: { cellWidth: 55 },   // Producto
            4: { cellWidth: 20, halign: 'center' }, // Cantidad
            5: { cellWidth: 45 },   // Detalle
            6: { cellWidth: 35 },   // Usuario
            7: { cellWidth: 30 },   // Sucursal (si existe)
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

    doc.save('movimientos_' + fecha.replace(/\//g, '-') + '.pdf');
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
