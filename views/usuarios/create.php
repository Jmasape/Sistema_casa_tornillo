<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-7">

      <div class="d-flex align-items-center gap-2 mb-4">
        <a href="<?= BASE_URL ?>/index.php?page=usuarios"
           class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-arrow-left"></i>
        </a>
        <h4 class="fw-bold mb-0" style="color:#1a3c5e;">
          <i class="bi bi-person-plus-fill me-2" style="color:#e8a020;"></i>Nuevo Usuario
        </h4>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill"></i><?= e($error) ?>
      </div>
      <?php endif; ?>

      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <form method="POST"
                action="<?= BASE_URL ?>/index.php?page=usuarios&action=create"
                class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="row g-3">

              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold required-field">Nombre</label>
                <input type="text" name="nombre" class="form-control"
                       value="<?= e($datos['nombre'] ?? '') ?>"
                       placeholder="Juan Carlos" maxlength="100" required>
                <div class="invalid-feedback">El nombre es requerido.</div>
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold required-field">Apellido</label>
                <input type="text" name="apellido" class="form-control"
                       value="<?= e($datos['apellido'] ?? '') ?>"
                       placeholder="Pérez García" maxlength="100" required>
                <div class="invalid-feedback">El apellido es requerido.</div>
              </div>

              <div class="col-12">
                <label class="form-label fw-semibold required-field">Correo electrónico</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                  <input type="email" name="correo" id="correoInput" class="form-control"
                         value="<?= e($datos['correo'] ?? '') ?>"
                         placeholder="usuario@casatornillo.pe" maxlength="150" required>
                </div>
                <div id="correoFeedback" class="form-text"></div>
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold required-field">Contraseña</label>
                <div class="input-group">
                  <input type="password" name="password" id="passInput"
                         class="form-control" minlength="8"
                         placeholder="Mínimo 8 caracteres" required>
                  <button type="button" class="btn btn-outline-secondary" id="togglePass1">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                <div class="form-text">Mínimo 8 caracteres</div>
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold required-field">Confirmar contraseña</label>
                <div class="input-group">
                  <input type="password" name="password_confirm" id="passConfirm"
                         class="form-control" placeholder="Repita la contraseña" required>
                  <button type="button" class="btn btn-outline-secondary" id="togglePass2">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                <div id="passMatch" class="form-text"></div>
              </div>

              <!-- Rol -->
              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold required-field">Rol del sistema</label>
                <?php
                // Siempre consultar directamente la BD.
                // Si la tabla rol está vacía, auto-insertar los 3 roles del sistema.
                try {
                    $db       = Database::getInstance()->getConnection();
                    $rolesRaw = $db->query('SELECT * FROM rol ORDER BY nombre_rol')->fetchAll();

                    if (empty($rolesRaw)) {
                        // La tabla existe pero no tiene datos → insertarlos ahora
                        $db->exec("INSERT IGNORE INTO rol (nombre_rol, descripcion) VALUES
                            ('ADMIN',   'Acceso total al sistema'),
                            ('ALMACEN', 'Gestión de entradas, salidas y stock'),
                            ('VENDEDOR','Registro de ventas y consulta de stock')");
                        $rolesRaw = $db->query('SELECT * FROM rol ORDER BY nombre_rol')->fetchAll();
                    }
                    $roles = $rolesRaw;
                } catch (\Throwable $ex) {
                    // Si la tabla no existe todavía, usar valores por defecto
                    $roles = [
                        ['id_rol' => 1, 'nombre_rol' => 'ADMIN',    'descripcion' => 'Acceso total al sistema'],
                        ['id_rol' => 2, 'nombre_rol' => 'ALMACEN',  'descripcion' => 'Gestión de entradas, salidas y stock'],
                        ['id_rol' => 3, 'nombre_rol' => 'VENDEDOR', 'descripcion' => 'Registro de ventas y consulta de stock'],
                    ];
                }
                ?>
                <select name="id_rol" class="form-select" required>
                  <option value="">— Seleccione un rol —</option>
                  <?php foreach ($roles as $r): ?>
                  <option value="<?= $r['id_rol'] ?>"
                    <?= (($datos['id_rol'] ?? '') == $r['id_rol']) ? 'selected' : '' ?>>
                    <?= e($r['nombre_rol']) ?> — <?= e($r['descripcion']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Seleccione un rol.</div>
              </div>

              <!-- Sucursal -->
              <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Sucursal asignada</label>
                <select name="id_sucursal" class="form-select">
                  <option value="">— Sin sucursal asignada —</option>
                  <?php foreach ($sucursales as $s): ?>
                  <option value="<?= $s['id_sucursal'] ?>"
                    <?= (($datos['id_sucursal'] ?? '') == $s['id_sucursal']) ? 'selected' : '' ?>>
                    <?= e($s['nombre']) ?> (<?= e($s['ciudad']) ?>)
                  </option>
                  <?php endforeach; ?>
                </select>
                <div class="form-text">Determina qué datos ve el usuario según su rol</div>
              </div>

            </div>

            <hr class="my-4">

            <div class="d-flex gap-2 justify-content-end">
              <a href="<?= BASE_URL ?>/index.php?page=usuarios"
                 class="btn btn-outline-secondary">
                <i class="bi bi-x me-1"></i>Cancelar
              </a>
              <button type="submit" class="btn fw-semibold" style="background:#1a3c5e;color:#fff;">
                <i class="bi bi-floppy me-1"></i>Crear usuario
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
['togglePass1','togglePass2'].forEach((id,i) => {
  const btn   = document.getElementById(id);
  const input = document.getElementById(i === 0 ? 'passInput' : 'passConfirm');
  btn.addEventListener('click', () => {
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.querySelector('i').className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
  });
});

const passInput   = document.getElementById('passInput');
const passConfirm = document.getElementById('passConfirm');
const passMatch   = document.getElementById('passMatch');

function checkPasswords() {
  if (!passConfirm.value) { passMatch.textContent = ''; return; }
  passMatch.innerHTML = passInput.value === passConfirm.value
    ? '<span class="text-success"><i class="bi bi-check-circle me-1"></i>Las contraseñas coinciden</span>'
    : '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Las contraseñas no coinciden</span>';
}
passInput.addEventListener('input', checkPasswords);
passConfirm.addEventListener('input', checkPasswords);
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
