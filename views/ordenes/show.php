<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">

  <div class="d-flex align-items-center gap-2 mb-4">
    <a href="<?= BASE_URL ?>/index.php?page=ordenes" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-cart me-2" style="color:#e8a020;"></i>
      Registro de Compra — <code><?= e($orden['numero']) ?></code>
    </h4>
    <?php
    $estadoColors = ['BORRADOR'=>'secondary','ENVIADA'=>'primary','RECIBIDA'=>'success','ANULADA'=>'danger'];
    ?>
    <span class="badge fs-6 bg-<?= $estadoColors[$orden['estado']] ?? 'secondary' ?>"><?= $orden['estado'] ?></span>
  </div>

  <div class="row g-4">
    <!-- Datos del Registro -->
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm">
        <div class="card-header py-2" style="background:#1a3c5e;">
          <h6 class="mb-0 text-white"><i class="bi bi-info-circle me-1" style="color:#e8a020;"></i>Información</h6>
        </div>
        <div class="card-body small">
          <table class="table table-sm table-borderless mb-0">
            <tr><th>Proveedor:</th><td><?= e($orden['proveedor_nombre']) ?></td></tr>
            <tr><th>RUC:</th><td><?= e($orden['proveedor_ruc']) ?></td></tr>
            <tr><th>Sucursal:</th><td><?= e($orden['sucursal_nombre'] ?? '—') ?></td></tr>
            <tr><th>Emisión:</th><td><?= formatFecha($orden['fecha_emision']) ?></td></tr>
            <?php if ($orden['fecha_esperada']): ?>
            <tr><th>Esperada:</th><td><?= formatFecha($orden['fecha_esperada']) ?></td></tr>
            <?php endif; ?>
            <tr><th>Generada por:</th><td><?= e($orden['usuario_nombre']) ?></td></tr>
            <?php if ($orden['observacion']): ?>
            <tr><th>Obs.:</th><td><?= e($orden['observacion']) ?></td></tr>
            <?php endif; ?>
          </table>
        </div>

        <!-- Acciones según estado -->
        <?php if (hasRole('ADMIN')): ?>
        <div class="card-footer bg-white">
          <div class="d-flex flex-column gap-2">
            <?php if ($orden['estado'] === 'BORRADOR'): ?>
            <form method="POST" action="<?= BASE_URL ?>/index.php?page=ordenes&action=cambiarestado&id=<?= $orden['id_orden'] ?>">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="estado" value="ENVIADA">
              <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-send me-1"></i>Marcar como Enviada</button>
            </form>
            <form method="POST" action="<?= BASE_URL ?>/index.php?page=ordenes&action=cambiarestado&id=<?= $orden['id_orden'] ?>"
                  onsubmit="return confirmDelete('¿Anular este registro de compra?')">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="estado" value="ANULADA">
              <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i>Anular</button>
            </form>
            <?php elseif ($orden['estado'] === 'ENVIADA'): ?>
            <form method="POST" action="<?= BASE_URL ?>/index.php?page=ordenes&action=recepcionar&id=<?= $orden['id_orden'] ?>"
                  onsubmit="return confirm('¿Confirmar recepción? Se generarán las entradas de inventario automáticamente.')">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <button type="submit" class="btn btn-sm btn-success w-100">
                <i class="bi bi-box-arrow-in-down me-1"></i>Recepcionar Registro
              </button>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Detalle de productos -->
    <div class="col-12 col-md-8">
      <div class="card border-0 shadow-sm">
        <div class="card-header py-2 d-flex justify-content-between" style="background:#1a3c5e;">
          <h6 class="mb-0 text-white"><i class="bi bi-list-ul me-1" style="color:#e8a020;"></i>Productos registrados</h6>
          <button onclick="window.print()" class="btn btn-sm btn-outline-light"><i class="bi bi-printer"></i></button>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th class="ps-3">Código</th>
                  <th>Producto</th>
                  <th class="text-center">Stock actual</th>
                  <th class="text-center">Cantidad pedida</th>
                  <th class="text-end pe-3">Precio unit.</th>
                  <th class="text-end pe-3">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <?php $total = 0; foreach ($orden['detalles'] as $d): ?>
                <?php $subtotal = (float)$d['cantidad_pedida'] * (float)($d['precio_unitario'] ?? 0); $total += $subtotal; ?>
                <tr>
                  <td class="ps-3"><code><?= e($d['codigo']) ?></code></td>
                  <td><?= e($d['producto_nombre']) ?></td>
                  <td class="text-center">
                    <span class="<?= (int)$d['stock_actual'] <= 5 ? 'text-danger fw-bold' : 'text-success' ?>">
                      <?= number_format((int)$d['stock_actual']) ?>
                    </span>
                  </td>
                  <td class="text-center fw-bold"><?= number_format((int)$d['cantidad_pedida']) ?></td>
                  <td class="text-end pe-3"><?= $d['precio_unitario'] ? formatMonto((float)$d['precio_unitario']) : '—' ?></td>
                  <td class="text-end pe-3"><?= $subtotal > 0 ? formatMonto($subtotal) : '—' ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <?php if ($total > 0): ?>
              <tfoot class="table-light fw-bold">
                <tr>
                  <td colspan="5" class="text-end pe-3">Total estimado:</td>
                  <td class="text-end pe-3"><?= formatMonto($total) ?></td>
                </tr>
              </tfoot>
              <?php endif; ?>
            </table>
          </div>
        </div>
        <?php if ($orden['estado'] === 'RECIBIDA'): ?>
        <div class="card-footer bg-success-subtle text-success fw-semibold text-center">
          <i class="bi bi-check-circle-fill me-2"></i>Registro de compra recibido — entradas de inventario generadas automáticamente
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
