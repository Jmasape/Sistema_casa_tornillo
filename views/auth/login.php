<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= APP_NAME ?> — Iniciar Sesión</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/custom.css">
  <style>
    body { background: linear-gradient(135deg, #1a3c5e 0%, #0d2540 100%); min-height: 100vh; }
    .login-card { border: none; border-radius: 1rem; box-shadow: 0 20px 60px rgba(0,0,0,.4); }
    .login-logo  { width: 72px; height: 72px; background: #e8a020; border-radius: 50%;
                   display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
  </style>
</head>
<body class="d-flex align-items-center justify-content-center py-5">

<div class="login-wrapper" style="width:100%;max-width:420px;padding:1rem;">

  <!-- Tarjeta principal -->
  <div class="card login-card">
    <div class="card-body p-4 p-md-5">

      <!-- Logo -->
      <div class="login-logo">
        <i class="bi bi-tools fs-2 text-white"></i>
      </div>

      <h4 class="text-center fw-bold mb-1" style="color:#1a3c5e;"><?= APP_NAME ?></h4>
      <p class="text-center text-muted small mb-4">Sistema de Gestión de Inventario</p>

      <!-- Alerta de timeout -->
      <?php if (!empty($_GET['timeout'])): ?>
      <div class="alert alert-warning d-flex align-items-center gap-2 py-2" role="alert">
        <i class="bi bi-clock-history"></i>
        <small>Su sesión ha expirado por inactividad.</small>
      </div>
      <?php endif; ?>

      <!-- Alerta de error -->
      <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <small><?= e($error) ?></small>
      </div>
      <?php endif; ?>

      <!-- Formulario -->
      <form method="POST" action="<?= BASE_URL ?>/index.php?page=login" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="mb-3">
          <label for="correo" class="form-label fw-semibold small">Correo electrónico</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email"
                   id="correo"
                   name="correo"
                   class="form-control"
                   placeholder="usuario@empresa.pe"
                   value="<?= e($_POST['correo'] ?? '') ?>"
                   required
                   autocomplete="email">
          </div>
        </div>

        <div class="mb-4">
          <label for="password" class="form-label fw-semibold small">Contraseña</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password"
                   id="password"
                   name="password"
                   class="form-control"
                   placeholder="••••••••"
                   required
                   autocomplete="current-password">
            <button type="button" class="btn btn-outline-secondary" id="togglePass" tabindex="-1">
              <i class="bi bi-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 fw-bold py-2" style="background:#1a3c5e;border-color:#1a3c5e;">
          <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar al sistema
        </button>
      </form>

    </div><!-- /.card-body -->

    <!-- Roles disponibles -->
    <div class="card-footer text-center py-3 border-0 bg-light rounded-bottom">
      <small class="text-muted">Roles: </small>
      <span class="badge bg-danger me-1">Admin</span>
      <span class="badge bg-primary me-1">Almacén</span>
      <span class="badge bg-success">Vendedor</span>
    </div>
  </div>

  <p class="text-center mt-3 small" style="color:rgba(255,255,255,.6);">
    &copy; <?= date('Y') ?> <?= APP_NAME ?>
  </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.getElementById('togglePass').addEventListener('click', function () {
    const pwd  = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (pwd.type === 'password') {
      pwd.type  = 'text';
      icon.className = 'bi bi-eye-slash';
    } else {
      pwd.type  = 'password';
      icon.className = 'bi bi-eye';
    }
  });
</script>
</body>
</html>
