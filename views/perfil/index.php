<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-9 col-xl-8">

      <h4 class="fw-bold mb-4" style="color:#1a3c5e;">
        <i class="bi bi-person-circle me-2" style="color:#e8a020;"></i>Mi Perfil
      </h4>

      <div class="row g-4">

        <!-- Panel izquierdo: avatar + info básica -->
        <div class="col-12 col-md-4">
          <div class="card border-0 shadow-sm text-center">
            <div class="card-body py-4">
              <div class="avatar-circle mx-auto mb-3">
                <?= strtoupper(substr($usuario['nombre'] ?? 'U', 0, 1) . substr($usuario['apellido'] ?? '', 0, 1)) ?>
              </div>
              <h5 class="fw-bold mb-1"><?= e($usuario['nombre'] . ' ' . $usuario['apellido']) ?></h5>
              <p class="text-muted small mb-2"><?= e($usuario['correo']) ?></p>

              <?php foreach (($usuario['roles'] ?? []) as $r): ?>
              <span class="badge <?= match(strtoupper($r)) {
                'ADMIN'    => 'bg-danger',
                'ALMACEN'  => 'bg-primary',
                'VENDEDOR' => 'bg-success',
                default    => 'bg-secondary'
              } ?> me-1"><?= e($r) ?></span>
              <?php endforeach; ?>

              <?php if ($usuario['sucursal_nombre']): ?>
              <p class="text-muted small mt-3 mb-0">
                <i class="bi bi-geo-alt me-1"></i><?= e($usuario['sucursal_nombre']) ?>
              </p>
              <?php endif; ?>

              <hr>
              <div class="text-start small text-muted">
                <div><i class="bi bi-calendar3 me-2"></i>Miembro desde: <?= formatFecha(substr($usuario['creado_en'] ?? '', 0, 10)) ?></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Panel derecho: formularios -->
        <div class="col-12 col-md-8">

          <!-- Datos personales -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-header py-3" style="background:#1a3c5e;">
              <h6 class="mb-0 text-white">
                <i class="bi bi-pencil-square me-2" style="color:#e8a020;"></i>Actualizar datos
              </h6>
            </div>
            <div class="card-body p-4">
              <form method="POST"
                    action="<?= BASE_URL ?>/index.php?page=perfil&action=actualizardatos"
                    class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="row g-3">
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold required-field">Nombre</label>
                    <input type="text" name="nombre" class="form-control"
                           value="<?= e($usuario['nombre']) ?>" required maxlength="100">
                  </div>
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold required-field">Apellido</label>
                    <input type="text" name="apellido" class="form-control"
                           value="<?= e($usuario['apellido']) ?>" required maxlength="100">
                  </div>
                  <div class="col-12">
                    <label class="form-label fw-semibold required-field">Correo electrónico</label>
                    <input type="email" name="correo" class="form-control"
                           value="<?= e($usuario['correo']) ?>" required maxlength="150">
                  </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                  <button type="submit" class="btn fw-semibold" style="background:#1a3c5e;color:#fff;">
                    <i class="bi bi-floppy me-1"></i>Guardar cambios
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Cambiar contraseña -->
          <div class="card border-0 shadow-sm">
            <div class="card-header py-3" style="background:#dc3545;">
              <h6 class="mb-0 text-white">
                <i class="bi bi-shield-lock me-2"></i>Cambiar contraseña
              </h6>
            </div>
            <div class="card-body p-4">
              <form method="POST"
                    action="<?= BASE_URL ?>/index.php?page=perfil&action=cambiarpassword"
                    class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label fw-semibold required-field">Contraseña actual</label>
                    <div class="input-group">
                      <input type="password" name="password_actual" id="pActual"
                             class="form-control" required>
                      <button type="button" class="btn btn-outline-secondary toggle-pass"><i class="bi bi-eye"></i></button>
                    </div>
                  </div>
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold required-field">Nueva contraseña</label>
                    <div class="input-group">
                      <input type="password" name="password_nueva" id="pNueva"
                             class="form-control" required minlength="8">
                      <button type="button" class="btn btn-outline-secondary toggle-pass"><i class="bi bi-eye"></i></button>
                    </div>
                    <div class="form-text">Mínimo 8 caracteres</div>
                  </div>
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold required-field">Confirmar</label>
                    <div class="input-group">
                      <input type="password" name="password_confirmar" id="pConfirmar"
                             class="form-control" required minlength="8">
                      <button type="button" class="btn btn-outline-secondary toggle-pass"><i class="bi bi-eye"></i></button>
                    </div>
                    <div id="passMatchMsg" class="form-text"></div>
                  </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                  <button type="submit" class="btn btn-danger fw-semibold">
                    <i class="bi bi-shield-check me-1"></i>Cambiar contraseña
                  </button>
                </div>
              </form>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.toggle-pass').forEach(btn => {
  btn.addEventListener('click', function() {
    const inp = this.previousElementSibling;
    inp.type = inp.type === 'password' ? 'text' : 'password';
    this.querySelector('i').className = inp.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
  });
});
const pNueva = document.getElementById('pNueva');
const pConf  = document.getElementById('pConfirmar');
const msg    = document.getElementById('passMatchMsg');
[pNueva, pConf].forEach(el => el.addEventListener('input', () => {
  if (!pConf.value) { msg.textContent = ''; return; }
  msg.innerHTML = pNueva.value === pConf.value
    ? '<span class="text-success"><i class="bi bi-check-circle me-1"></i>Coinciden</span>'
    : '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>No coinciden</span>';
}));
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
