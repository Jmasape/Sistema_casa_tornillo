<?php
$flashMsg       = getFlash();
$usuNombre      = e(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''));
$roles          = $_SESSION['roles'] ?? [];
$rolPrin        = e($roles[0] ?? 'SIN ROL');
$esAdmin        = in_array('ADMIN', $roles, true);
$sucursalNombre = e($_SESSION['sucursal_nombre'] ?? '');
try { $bajoStockCnt = getBajoStockCount(); } catch (\Throwable) { $bajoStockCnt = 0; }
try { $nivelInicialCnt = getNivelInicialCount(); } catch (\Throwable) { $nivelInicialCnt = 0; }
$alertasStockCnt = $bajoStockCnt + $nivelInicialCnt;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= APP_NAME ?> — Inventario</title>

  <!-- ── CSS ─────────────────────────────────────────────── -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/custom.css">

  <!-- ── JS: jQuery + Select2 en el HEAD para que estén     -->
  <!-- disponibles en los scripts inline de las vistas.      -->
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <!-- Variable global PHP → JS -->
  <script>window.BASE_URL = '<?= BASE_URL ?>';</script>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark fixed-top shadow-sm px-3" id="mainNav">
  <div class="d-flex align-items-center gap-2">
    <button class="btn btn-sm sidebar-toggle"
            data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" aria-label="Menú">
      <i class="bi bi-list fs-4"></i>
    </button>
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2 mb-0"
       href="<?= BASE_URL ?>/index.php?page=dashboard">
      <i class="bi bi-tools brand-icon"></i>
      <span class="d-none d-lg-inline brand-text"><?= APP_NAME ?></span>
      <span class="d-inline d-lg-none brand-text">CT</span>
    </a>
  </div>

  <div class="d-none d-md-flex align-items-center gap-1 navbar-text">
    <?php if ($esAdmin): ?>
      <span class="badge" style="background:rgba(255,255,255,.15);color:#e8a020;font-size:.75rem;">
        <i class="bi bi-buildings me-1"></i>Todas las sucursales
      </span>
    <?php elseif ($sucursalNombre): ?>
      <i class="bi bi-geo-alt-fill me-1" style="color:#e8a020;"></i>
      <span class="text-white-50 small"><?= $sucursalNombre ?></span>
    <?php endif; ?>
  </div>

  <div class="ms-auto d-flex align-items-center gap-2">
    <a href="<?= BASE_URL ?>/index.php?page=reportes&action=stock"
       class="btn btn-sm btn-link text-white p-0 position-relative notification-bell"
       title="<?= $bajoStockCnt ?> producto(s) bajo stock mínimo, <?= $nivelInicialCnt ?> en nivel inicial">
      <i class="bi bi-bell<?= $alertasStockCnt > 0 ? '-fill' : '' ?> fs-5"></i>
      <?php if ($alertasStockCnt > 0): ?>
      <span class="notification-badge"><?= $alertasStockCnt > 99 ? '99+' : $alertasStockCnt ?></span>
      <?php endif; ?>
    </a>

    <span class="badge rol-badge d-none d-sm-inline"><?= $rolPrin ?></span>

    <div class="dropdown">
      <button class="btn btn-sm btn-outline-light dropdown-toggle d-flex align-items-center gap-1"
              type="button" data-bs-toggle="dropdown">
        <i class="bi bi-person-circle"></i>
        <span class="d-none d-md-inline"><?= e($_SESSION['nombre'] ?? '') ?></span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow">
        <li class="dropdown-header">
          <strong><?= $usuNombre ?></strong><br>
          <small class="text-muted"><?= e($_SESSION['correo'] ?? '') ?></small><br>
          <?php if ($esAdmin): ?>
          <small class="text-success"><i class="bi bi-buildings me-1"></i>Todas las sucursales</small>
          <?php elseif ($sucursalNombre): ?>
          <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= $sucursalNombre ?></small>
          <?php endif; ?>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item" href="<?= BASE_URL ?>/index.php?page=perfil">
            <i class="bi bi-person-gear me-2"></i>Mi Perfil
          </a>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/index.php?page=logout"
             onclick="return confirm('¿Desea cerrar sesión?')">
            <i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<div class="main-content">

<?php if ($flashMsg): ?>
<div class="container-fluid pt-3">
  <div class="alert alert-<?= match($flashMsg['tipo']) {
    'success' => 'success', 'warning' => 'warning', 'info' => 'info', default => 'danger'
  } ?> alert-dismissible fade show auto-dismiss d-flex align-items-center gap-2" role="alert">
    <i class="bi bi-<?= match($flashMsg['tipo']) {
      'success' => 'check-circle-fill', 'warning' => 'exclamation-triangle-fill',
      'info'    => 'info-circle-fill',  default   => 'x-circle-fill'
    } ?>"></i>
    <span><?= e($flashMsg['mensaje']) ?></span>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
  </div>
</div>
<?php endif; ?>
