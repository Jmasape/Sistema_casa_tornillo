<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;"><i class="bi bi-cart-plus me-2" style="color:#e8a020;"></i>Registro de Compra</h4>
    <?php if (hasRole('ADMIN') || hasRole('ALMACEN')): ?>
    <a href="<?= BASE_URL ?>/index.php?page=ordenes&action=create" class="btn btn-sm fw-semibold" style="background:#1a3c5e;color:#fff;">
      <i class="bi bi-plus-circle me-1"></i>Nuevo Registro
    </a>
    <?php endif; ?>
  </div>

  <!-- Filtros -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-2">
      <form method="GET" action="<?= BASE_URL ?>/index.php" class="row g-2 align-items-end">
        <input type="hidden" name="page" value="ordenes">
        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">Estado</label>
          <select name="estado" class="form-select form-select-sm">
            <option value="">Todos</option>
            <?php foreach (['BORRADOR','ENVIADA','RECIBIDA','ANULADA'] as $e): ?>
            <option value="<?= $e ?>" <?= ($_GET['estado'] ?? '') === $e ? 'selected' : '' ?>><?= $e ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-4">
          <label class="form-label small fw-semibold mb-1">Proveedor</label>
          <select name="id_proveedor" class="form-select form-select-sm">
            <option value="">Todos</option>
            <?php foreach ($proveedores as $p): ?>
            <option value="<?= $p['id_proveedor'] ?>" <?= ($_GET['id_proveedor'] ?? '') == $p['id_proveedor'] ? 'selected' : '' ?>><?= e($p['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-2">
          <button type="submit" class="btn btn-sm w-100" style="background:#1a3c5e;color:#fff;"><i class="bi bi-funnel me-1"></i>Filtrar</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead style="background:#1a3c5e;color:#fff;">
            <tr>
              <th class="ps-3">Número</th>
              <th>Proveedor</th>
              <th class="text-center">Estado</th>
              <th class="text-center">Items</th>
              <th class="text-end">Total</th>
              <th>Fecha emisión</th>
              <th>Sucursal</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($ordenes)): ?>
            <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-cart fs-2 d-block mb-2"></i>Sin registros de compra</td></tr>
            <?php else: ?>
            <?php foreach ($ordenes as $oc): ?>
            <tr>
              <td class="ps-3"><strong><?= e($oc['numero']) ?></strong></td>
              <td><?= e($oc['proveedor_nombre']) ?></td>
              <td class="text-center">
                <?php $colors = ['BORRADOR'=>'secondary','ENVIADA'=>'primary','RECIBIDA'=>'success','ANULADA'=>'danger']; ?>
                <span class="badge bg-<?= $colors[$oc['estado']] ?? 'secondary' ?>"><?= $oc['estado'] ?></span>
              </td>
              <td class="text-center"><?= $oc['total_items'] ?></td>
              <td class="text-end"><?= formatMonto((float)$oc['total_monto']) ?></td>
              <td><?= formatFecha($oc['fecha_emision']) ?></td>
              <td class="small text-muted"><?= e($oc['sucursal_nombre'] ?? '—') ?></td>
              <td>
                <a href="<?= BASE_URL ?>/index.php?page=ordenes&action=show&id=<?= $oc['id_orden'] ?>"
                   class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>Ver</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card-footer bg-white">
      <?= paginacion($totalPages, $page, ['page'=>'ordenes','estado'=>$_GET['estado']??'','id_proveedor'=>$_GET['id_proveedor']??'']) ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
