<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ticket <?= e($ticket['referencia']) ?> — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    /* ── Pantalla normal ─────────────────────────────── */
    body {
      background: #f0f2f5;
      font-family: 'Segoe UI', system-ui, sans-serif;
    }

    .btn-accion { display: inline-flex; align-items: center; gap: .4rem; }
    .acciones-ticket { max-width: 420px; margin: 0 auto 1.5rem; }

    /* ── Tarjeta del ticket ──────────────────────────── */
    .ticket-wrapper {
      max-width: 420px;
      margin: 0 auto;
    }

    .ticket {
      background: #fff;
      border-radius: 4px;
      box-shadow: 0 4px 24px rgba(0,0,0,.15);
      overflow: hidden;
      font-family: 'Courier New', Courier, monospace;
      font-size: .875rem;
    }

    /* Encabezado azul */
    .ticket-header {
      background: #1a3c5e;
      color: #fff;
      padding: 1.5rem 1.25rem 1rem;
      text-align: center;
      position: relative;
    }
    .ticket-header .logo-icon {
      font-size: 2.5rem;
      color: #e8a020;
      display: block;
      margin-bottom: .5rem;
    }
    .ticket-header h5 {
      margin: 0;
      font-size: 1rem;
      font-weight: 700;
      letter-spacing: .03em;
    }
    .ticket-header small {
      color: rgba(255,255,255,.65);
      font-size: .75rem;
    }

    /* Zig-zag decorativo */
    .ticket-zigzag {
      height: 12px;
      background:
        linear-gradient(135deg, #1a3c5e 33.33%, transparent 33.33%) 0 0,
        linear-gradient(225deg, #1a3c5e 33.33%, transparent 33.33%) 0 0;
      background-size: 16px 12px;
      background-color: #fff;
    }

    /* Cuerpo del ticket */
    .ticket-body { padding: 1.25rem; }

    .ticket-ref {
      text-align: center;
      border: 2px dashed #1a3c5e;
      border-radius: 6px;
      padding: .5rem;
      margin-bottom: 1rem;
    }
    .ticket-ref .tipo {
      font-size: .7rem;
      color: #666;
      text-transform: uppercase;
      letter-spacing: .1em;
    }
    .ticket-ref .numero {
      font-size: 1.3rem;
      font-weight: 700;
      color: #1a3c5e;
    }

    .ticket-info {
      border-top: 1px dashed #ccc;
      border-bottom: 1px dashed #ccc;
      padding: .75rem 0;
      margin-bottom: 1rem;
    }
    .ticket-info table { width: 100%; font-size: .8rem; }
    .ticket-info td:first-child { color: #666; width: 45%; }
    .ticket-info td:last-child  { font-weight: 600; color: #1a3c5e; }

    /* Tabla de productos */
    .ticket-productos { margin-bottom: 1rem; }
    .ticket-productos .header {
      display: flex;
      font-size: .72rem;
      color: #888;
      text-transform: uppercase;
      letter-spacing: .06em;
      border-bottom: 1px solid #eee;
      padding-bottom: .3rem;
      margin-bottom: .4rem;
    }
    .ticket-item {
      border-bottom: 1px dotted #e0e0e0;
      padding: .4rem 0;
    }
    .ticket-item .nombre {
      font-size: .82rem;
      font-weight: 600;
      color: #1a3c5e;
    }
    .ticket-item .codigo {
      font-size: .72rem;
      color: #888;
    }
    .ticket-item .detalle {
      display: flex;
      justify-content: space-between;
      font-size: .8rem;
      margin-top: .2rem;
      color: #555;
    }
    .ticket-item .subtotal {
      font-weight: 700;
      color: #1a3c5e;
    }

    /* Totales */
    .ticket-totales {
      border-top: 2px dashed #1a3c5e;
      padding-top: .75rem;
      margin-bottom: 1rem;
    }
    .ticket-totales .fila {
      display: flex;
      justify-content: space-between;
      font-size: .85rem;
      margin-bottom: .25rem;
    }
    .ticket-totales .fila.total-final {
      font-size: 1.15rem;
      font-weight: 800;
      color: #1a3c5e;
      border-top: 1px solid #1a3c5e;
      padding-top: .4rem;
      margin-top: .4rem;
    }

    /* Pie del ticket */
    .ticket-footer {
      text-align: center;
      border-top: 1px dashed #ccc;
      padding-top: .75rem;
      font-size: .78rem;
      color: #888;
    }
    .ticket-footer .gracias {
      font-size: .9rem;
      font-weight: 700;
      color: #1a3c5e;
      margin-bottom: .25rem;
    }

    /* ── IMPRESIÓN ───────────────────────────────────── */
    @media print {
      * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }

      html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; }

      .acciones-ticket,
      .no-print { display: none !important; }

      body { font-size: 11pt; }

      .ticket-wrapper {
        max-width: none;
        margin: 0;
      }

      .ticket {
        box-shadow: none;
        border-radius: 0;
        max-width: 85mm;   /* ancho térmico 80mm */
        margin: 0 auto;
      }

      .ticket-header { padding: 10mm 5mm 6mm; }
      .ticket-body   { padding: 5mm; }

      @page {
        size: 80mm auto;
        margin: 5mm;
      }
    }
  </style>
</head>
<body>

<div class="container py-4">

  <!-- Botones de acción (no se imprimen) -->
  <div class="acciones-ticket no-print">
    <div class="card border-0 shadow-sm">
      <div class="card-body d-flex flex-wrap gap-2 justify-content-center py-3">
        <button onclick="window.print()" class="btn btn-lg fw-bold btn-accion"
                style="background:#1a3c5e;color:#fff;">
          <i class="bi bi-printer-fill"></i> Imprimir ticket
        </button>
        <a href="<?= BASE_URL ?>/index.php?page=ventas"
           class="btn btn-lg btn-outline-success fw-bold btn-accion">
          <i class="bi bi-plus-circle"></i> Nueva venta
        </a>
        <a href="<?= BASE_URL ?>/index.php?page=dashboard"
           class="btn btn-outline-secondary btn-accion">
          <i class="bi bi-speedometer2"></i> Dashboard
        </a>
      </div>
    </div>

    <!-- Instrucción de impresión -->
    <div class="alert alert-info d-flex gap-2 align-items-start mt-3">
      <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
      <div>
        <strong>Para imprimir el ticket:</strong> Haga clic en <strong>Imprimir ticket</strong>
        (o <kbd>Ctrl</kbd>+<kbd>P</kbd>). En el diálogo de impresión, active
        <em>"Gráficos de fondo"</em> y seleccione tamaño <em>80mm × Auto</em> para impresora térmica,
        o <em>A4</em> para papel normal.
      </div>
    </div>
  </div>

  <!-- ══════════════ TICKET ══════════════ -->
  <div class="ticket-wrapper">
    <div class="ticket">

      <!-- Encabezado -->
      <div class="ticket-header">
        <i class="bi bi-tools logo-icon"></i>
        <h5><?= APP_NAME ?></h5>
        <div><small><?= e($ticket['sucursal']) ?></small></div>
        <div><small>Chiclayo — Piura, Perú</small></div>
      </div>

      <!-- Zig-zag decorativo -->
      <div class="ticket-zigzag"></div>

      <!-- Cuerpo -->
      <div class="ticket-body">

        <!-- Referencia y tipo de comprobante -->
        <div class="ticket-ref">
          <div class="tipo"><?= e($ticket['comprobante']) ?> DE VENTA</div>
          <div class="numero"><?= e($ticket['referencia']) ?></div>
        </div>

        <!-- Información de la venta -->
        <div class="ticket-info">
          <table>
            <tr>
              <td>Fecha:</td>
              <td><?= e($ticket['fecha']) ?></td>
            </tr>
            <tr>
              <td>Hora:</td>
              <td><?= e($ticket['hora']) ?></td>
            </tr>
            <tr>
              <td>Vendedor:</td>
              <td><?= e($ticket['vendedor']) ?></td>
            </tr>
            <tr>
              <td>Sucursal:</td>
              <td><?= e($ticket['sucursal']) ?></td>
            </tr>
            <tr>
              <td>Cliente:</td>
              <td><?= e($ticket['cliente']) ?></td>
            </tr>
            <?php if (!empty($ticket['observacion'])): ?>
            <tr>
              <td>Obs.:</td>
              <td><?= e($ticket['observacion']) ?></td>
            </tr>
            <?php endif; ?>
          </table>
        </div>

        <!-- Productos -->
        <div class="ticket-productos">
          <div class="header">
            <span style="flex:1">Descripción</span>
            <span style="width:40px;text-align:center;">Cant</span>
            <span style="width:55px;text-align:right;">P.Unit</span>
            <span style="width:65px;text-align:right;">Total</span>
          </div>

          <?php $subtotalGeneral = 0; foreach ($ticket['items'] as $item):
            $subtotal = (float)$item['cantidad'] * (float)$item['precio_unitario'];
            $subtotalGeneral += $subtotal;
          ?>
          <div class="ticket-item">
            <div class="nombre"><?= e($item['nombre']) ?></div>
            <div class="codigo"><?= e($item['codigo']) ?></div>
            <div class="detalle">
              <span>
                <?= $item['cantidad'] ?>u ×
                S/. <?= number_format((float)$item['precio_unitario'], 2) ?>
              </span>
              <span class="subtotal">S/. <?= number_format($subtotal, 2) ?></span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Totales -->
        <div class="ticket-totales">
          <div class="fila">
            <span>Subtotal:</span>
            <span>S/. <?= number_format($subtotalGeneral, 2) ?></span>
          </div>
          <div class="fila">
            <span>IGV (18%):</span>
            <span>Incluido</span>
          </div>
          <div class="fila total-final">
            <span><i class="bi bi-cash me-1"></i>TOTAL:</span>
            <span>S/. <?= number_format((float)$ticket['total'], 2) ?></span>
          </div>
        </div>

        <!-- Resumen de ítems -->
        <div style="text-align:center;font-size:.75rem;color:#888;margin-bottom:.75rem;">
          <?= count($ticket['items']) ?> producto(s) ·
          <?= array_sum(array_column($ticket['items'], 'cantidad')) ?> unidad(es) en total
        </div>

        <!-- Pie del ticket -->
        <div class="ticket-footer">
          <div class="gracias">¡Gracias por su compra!</div>
          <div>Conserve este comprobante</div>
          <div style="margin-top:.5rem;">
            ════════════════════
          </div>
          <div style="margin-top:.3rem;font-size:.7rem;">
            <?= e($ticket['referencia']) ?> · <?= e($ticket['fecha']) ?> <?= e($ticket['hora']) ?>
          </div>
        </div>

      </div><!-- /.ticket-body -->
    </div><!-- /.ticket -->
  </div><!-- /.ticket-wrapper -->

</div><!-- /.container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Auto-abrir diálogo de impresión después de cargar (opcional)
  // window.addEventListener('load', () => setTimeout(() => window.print(), 600));
</script>
</body>
</html>
