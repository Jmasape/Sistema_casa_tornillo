<?php
$cp      = $_GET['page']   ?? 'dashboard';
$ca      = $_GET['action'] ?? 'index';
$esAdmin = in_array('ADMIN', $_SESSION['roles'] ?? [], true);

function sidebarItem(string $href, string $icon, string $label,
                     string $cp, string $mp, string $ca = '', string $ma = '',
                     int $badge = 0): string
{
    $active = ($cp === $mp && ($ma === '' || $ca === $ma)) ? 'active' : '';
    $bdg    = $badge > 0
        ? '<span class="badge bg-danger ms-auto" style="font-size:.65rem;">' . $badge . '</span>'
        : '';
    return sprintf(
        '<a href="%s" class="sidebar-link %s"><i class="bi bi-%s me-2"></i>%s%s</a>',
        $href, $active, $icon, $label, $bdg
    );
}

try { $bajoStockCnt = getBajoStockCount(); } catch (\Throwable) { $bajoStockCnt = 0; }
try { $nivelInicialCnt = getNivelInicialCount(); } catch (\Throwable) { $nivelInicialCnt = 0; }
$alertasStockCnt = $bajoStockCnt + $nivelInicialCnt;
?>

<div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1"
     id="sidebarOffcanvas" aria-labelledby="sidebarLabel">

  <div class="offcanvas-header sidebar-header border-bottom border-secondary">
    <div>
      <div class="text-white fw-bold" id="sidebarLabel">
        <i class="bi bi-tools me-1 brand-icon"></i> Menú Principal
      </div>
      <?php if ($esAdmin): ?>
      <div class="small mt-1" style="color:#e8a020;">
        <i class="bi bi-buildings me-1"></i>Todas las sucursales
      </div>
      <?php elseif (!empty($_SESSION['sucursal_nombre'])): ?>
      <div class="small mt-1" style="color:#e8a020;">
        <i class="bi bi-geo-alt me-1"></i><?= e($_SESSION['sucursal_nombre']) ?>
      </div>
      <?php endif; ?>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>

  <div class="offcanvas-body p-0 sidebar-body">
    <nav class="nav flex-column py-2">

      <!-- DASHBOARD -->
      <?= sidebarItem(url('dashboard'),'speedometer2','Dashboard',$cp,'dashboard') ?>

      <!-- ══ INVENTARIO (ADMIN y ALMACEN) ══ -->
      <?php if (hasRole('ADMIN') || hasRole('ALMACEN')): ?>
      <div class="sidebar-section">Inventario</div>
      <?= sidebarItem(url('inventario','entrada'),'box-arrow-in-down','Registrar Entrada',$cp,'inventario',$ca,'entrada') ?>
      <?= sidebarItem(url('inventario','salida'),'box-arrow-up','Registrar Salida',$cp,'inventario',$ca,'salida') ?>
      <?= sidebarItem(url('ordenes'),'cart-plus','Registro de Compra',$cp,'ordenes') ?>
      <?php endif; ?>

      <!-- ══ VENTAS (ADMIN y VENDEDOR) ══ -->
      <?php if (hasRole('ADMIN') || hasRole('VENDEDOR')): ?>
      <div class="sidebar-section">Ventas</div>
      <?= sidebarItem(url('ventas'),'cart3','Nueva Venta',$cp,'ventas') ?>
      <?php endif; ?>

      <!-- ══ CATÁLOGOS (solo ADMIN) ══ -->
      <?php if (hasRole('ADMIN')): ?>
      <div class="sidebar-section">Catálogos</div>
      <?= sidebarItem(url('productos'),'box-seam','Productos',$cp,'productos') ?>
      <?= sidebarItem(url('proveedores'),'truck','Proveedores',$cp,'proveedores') ?>
      <?= sidebarItem(url('categorias'),'tags','Categorías',$cp,'categorias') ?>
      <?php endif; ?>

      <!-- ══ REPORTES ══ -->
      <div class="sidebar-section">Reportes</div>
      <?= sidebarItem(url('reportes','stock'),'clipboard-data','Stock Actual',$cp,'reportes',$ca,'stock',$alertasStockCnt) ?>
      <?php if (hasRole('ADMIN') || hasRole('ALMACEN')): ?>
      <?= sidebarItem(url('reportes','movimientos'),'arrow-left-right','Movimientos',$cp,'reportes',$ca,'movimientos') ?>
      <?php endif; ?>
      <?php if (hasRole('ADMIN') || hasRole('VENDEDOR')): ?>
      <?= sidebarItem(url('reportes','misventas'),'receipt','Mis Ventas',$cp,'reportes',$ca,'misventas') ?>
      <?php endif; ?>

      <!-- ══ ADMINISTRACIÓN (solo ADMIN) ══ -->
      <?php if (hasRole('ADMIN')): ?>
      <div class="sidebar-section">Administración</div>
      <?= sidebarItem(url('usuarios'),'people-fill','Usuarios',$cp,'usuarios') ?>
      <?= sidebarItem(url('sucursales'),'building','Sucursales',$cp,'sucursales') ?>
      <?= sidebarItem(url('auditoria'),'shield-check','Auditoría',$cp,'auditoria') ?>
      <?php endif; ?>

      <!-- ══ MI CUENTA ══ -->
      <div class="sidebar-section">Mi Cuenta</div>
      <?= sidebarItem(url('perfil'),'person-circle','Mi Perfil',$cp,'perfil') ?>

    </nav>

    <div class="sidebar-footer">
      <i class="bi bi-person-circle me-1"></i>
      <?= e($_SESSION['nombre'] ?? '') ?> <?= e($_SESSION['apellido'] ?? '') ?>
      <br>
      <small class="opacity-50">
        <?= e(($_SESSION['roles'] ?? [''])[0]) ?>
        <?php if ($esAdmin): ?>
         · <i class="bi bi-buildings"></i> Global
        <?php elseif (!empty($_SESSION['sucursal_nombre'])): ?>
         · <?= e($_SESSION['sucursal_nombre']) ?>
        <?php endif; ?>
      </small>
    </div>
  </div>
</div>
