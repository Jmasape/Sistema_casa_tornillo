<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="container-fluid py-4">

  <div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;"><i class="bi bi-shield-check me-2" style="color:#e8a020;"></i>Auditoría del Sistema</h4>
    <span class="badge bg-secondary"><?= number_format($total) ?> registro(s)</span>
  </div>

  <!-- Filtros -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
      <form method="GET" action="<?= BASE_URL ?>/index.php" class="row g-2 align-items-end">
        <input type="hidden" name="page" value="auditoria">
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Desde</label>
          <input type="date" name="desde" class="form-control form-control-sm" value="<?= e($filtros['desde']) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Hasta</label>
          <input type="date" name="hasta" class="form-control form-control-sm" value="<?= e($filtros['hasta']) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Módulo</label>
          <select name="modulo" class="form-select form-select-sm">
            <option value="">Todos</option>
            <?php foreach ($modulos as $m): ?>
            <option value="<?= e($m) ?>" <?= $filtros['modulo'] === $m ? 'selected' : '' ?>><?= e(ucfirst($m)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">Usuario</label>
          <select name="id_usuario" class="form-select form-select-sm">
            <option value="">Todos</option>
            <?php foreach ($usuarios as $u): ?>
            <option value="<?= $u['id_usuario'] ?>" <?= $filtros['id_usuario'] == $u['id_usuario'] ? 'selected' : '' ?>>
              <?= e($u['nombre_completo']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-sm flex-fill" style="background:#1a3c5e;color:#fff;"><i class="bi bi-funnel me-1"></i>Filtrar</button>
          <a href="<?= BASE_URL ?>/index.php?page=auditoria" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabla de logs -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.875rem;">
          <thead style="background:#1a3c5e;color:#fff;">
            <tr>
              <th class="ps-3">Fecha/Hora</th>
              <th>Usuario</th>
              <th class="text-center">Módulo</th>
              <th>Acción</th>
              <th>Descripción</th>
              <th>IP</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($logs)): ?>
            <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-shield fs-2 d-block mb-2"></i>Sin registros de auditoría</td></tr>
            <?php else: ?>
            <?php foreach ($logs as $log): ?>
            <tr>
              <td class="ps-3 text-nowrap small"><?= e(substr($log['fecha_hora'], 0, 16)) ?></td>
              <td class="small"><?= e($log['nombre_usuario'] ?? '—') ?></td>
              <td class="text-center">
                <span class="badge bg-secondary"><?= e(ucfirst($log['modulo'] ?? '')) ?></span>
              </td>
              <td><span class="fw-semibold small"><?= e($log['accion']) ?></span></td>
              <td class="text-muted small"><?= e(mb_substr($log['descripcion'] ?? '', 0, 80)) ?></td>
              <td class="text-muted small font-monospace"><?= e($log['ip'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
      <small class="text-muted">Mostrando <?= count($logs) ?> de <?= number_format($total) ?></small>
      <?= paginacion($totalPages, $page, array_merge(['page'=>'auditoria'], array_filter($filtros))) ?>
    </div>
  </div>

</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
