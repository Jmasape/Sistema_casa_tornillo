<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">

  <div class="d-flex align-items-center justify-content-between mb-4">
    <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
      <i class="bi bi-people-fill me-2" style="color:#e8a020;"></i>Gestión de Usuarios
    </h4>
    <a href="<?= BASE_URL ?>/index.php?page=usuarios&action=create"
       class="btn btn-sm fw-semibold" style="background:#1a3c5e;color:#fff;">
      <i class="bi bi-person-plus me-1"></i>Nuevo usuario
    </a>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead style="background:#1a3c5e;color:#fff;">
            <tr>
              <th class="ps-3">#</th>
              <th>Nombre completo</th>
              <th>Correo</th>
              <th class="text-center">Rol</th>
              <th class="text-center">Sucursal</th>
              <th class="text-center">Estado</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($usuarios)): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-5">
                <i class="bi bi-people fs-2 d-block mb-2"></i>Sin usuarios registrados
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($usuarios as $u): ?>
            <tr>
              <td class="ps-3 text-muted small"><?= $u['id_usuario'] ?></td>
              <td class="fw-semibold"><?= e($u['nombre'] . ' ' . $u['apellido']) ?></td>
              <td class="text-muted small"><?= e($u['correo']) ?></td>
              <td class="text-center">
                <?php foreach (explode(', ', $u['roles_texto'] ?? '') as $rol): ?>
                <?php if (!trim($rol)) continue; ?>
                <span class="badge <?= match(strtoupper(trim($rol))) {
                  'ADMIN'    => 'bg-danger',
                  'ALMACEN'  => 'bg-primary',
                  'VENDEDOR' => 'bg-success',
                  default    => 'bg-secondary'
                } ?> me-1"><?= e(trim($rol)) ?></span>
                <?php endforeach; ?>
              </td>
              <td class="text-center small">
                <?php if ($u['sucursal_nombre']): ?>
                <i class="bi bi-geo-alt text-muted me-1"></i>
                <?= e($u['sucursal_nombre']) ?>
                <br><span class="text-muted"><?= e($u['sucursal_ciudad'] ?? '') ?></span>
                <?php else: ?>
                <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <span class="badge bg-<?= $u['activo'] ? 'success' : 'secondary' ?>">
                  <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                </span>
              </td>
              <td class="text-center">
                <!-- Btn cambiar rol -->
                <button type="button" class="btn btn-sm btn-outline-primary me-1"
                        data-bs-toggle="modal"
                        data-bs-target="#modalRol-<?= $u['id_usuario'] ?>"
                        title="Cambiar rol">
                  <i class="bi bi-person-gear"></i>
                </button>
                <!-- Btn cambiar sucursal -->
                <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                        data-bs-toggle="modal"
                        data-bs-target="#modalSuc-<?= $u['id_usuario'] ?>"
                        title="Cambiar sucursal">
                  <i class="bi bi-building"></i>
                </button>
                <!-- Btn desactivar -->
                <?php if ($u['activo'] && $u['id_usuario'] != $_SESSION['usuario_id']): ?>
                <form method="POST"
                      action="<?= BASE_URL ?>/index.php?page=usuarios&action=deactivate&id=<?= $u['id_usuario'] ?>"
                      class="d-inline"
                      onsubmit="return confirmDelete('¿Desactivar al usuario <?= e(addslashes($u['nombre'])) ?>?')">
                  <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Desactivar">
                    <i class="bi bi-person-slash"></i>
                  </button>
                </form>
                <?php endif; ?>
              </td>
            </tr>

            <!-- Modal: cambiar rol -->
            <div class="modal fade" id="modalRol-<?= $u['id_usuario'] ?>" tabindex="-1">
              <div class="modal-dialog modal-sm">
                <div class="modal-content">
                  <div class="modal-header" style="background:#1a3c5e;">
                    <h6 class="modal-title text-white">
                      Rol — <?= e($u['nombre']) ?>
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                  </div>
                  <form method="POST"
                        action="<?= BASE_URL ?>/index.php?page=usuarios&action=asignarrol&id=<?= $u['id_usuario'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                    <div class="modal-body">
                      <select name="id_rol" class="form-select" required>
                        <?php
                        $rolModel = new Rol();
                        foreach ($rolModel->getAll() as $r):
                        ?>
                        <option value="<?= $r['id_rol'] ?>"><?= e($r['nombre_rol']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                      <button type="submit" class="btn btn-sm btn-primary">Guardar</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- Modal: cambiar sucursal -->
            <div class="modal fade" id="modalSuc-<?= $u['id_usuario'] ?>" tabindex="-1">
              <div class="modal-dialog modal-sm">
                <div class="modal-content">
                  <div class="modal-header" style="background:#1a3c5e;">
                    <h6 class="modal-title text-white">
                      Sucursal — <?= e($u['nombre']) ?>
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                  </div>
                  <form method="POST"
                        action="<?= BASE_URL ?>/index.php?page=usuarios&action=asignarsucursal&id=<?= $u['id_usuario'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                    <div class="modal-body">
                      <select name="id_sucursal" class="form-select">
                        <option value="">— Sin sucursal —</option>
                        <?php
                        $sucModel = new Sucursal();
                        foreach ($sucModel->getAllForSelect() as $s):
                        ?>
                        <option value="<?= $s['id_sucursal'] ?>"
                          <?= ($u['id_sucursal'] == $s['id_sucursal']) ? 'selected' : '' ?>>
                          <?= e($s['nombre']) ?> (<?= e($s['ciudad']) ?>)
                        </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                      <button type="submit" class="btn btn-sm btn-primary">Guardar</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
