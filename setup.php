<?php
/**
 * setup.php — Crear/actualizar usuarios con contraseñas BCrypt cost=12
 * La Casa del Tornillo S.R.L.
 *
 * USO: http://localhost/casa_tornillo/setup.php?token=SETUP_CT_2026
 * ELIMINAR este archivo después de ejecutarlo.
 */

declare(strict_types=1);

$allowedToken = 'SETUP_CT_2026';
if (($_GET['token'] ?? '') !== $allowedToken) {
    http_response_code(403);
    die('<h2>403 Forbidden</h2><p>Acceso denegado. Use: setup.php?token=SETUP_CT_2026</p>');
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$db  = Database::getInstance()->getConnection();
$log = [];

// ── 1. Crear/actualizar usuarios con BCrypt cost=12 ───────
$usuarios = [
    [
        'nombre'      => 'Administrador',
        'apellido'    => 'Sistema',
        'correo'      => 'admin@casatornillo.pe',
        'password'    => 'Admin2026!',
        'id_rol'      => 1,
        'id_sucursal' => 1,
    ],
    [
        'nombre'      => 'Carlos',
        'apellido'    => 'Reyes Flores',
        'correo'      => 'almacen@casatornillo.pe',
        'password'    => 'Almacen2026!',
        'id_rol'      => 2,
        'id_sucursal' => 1,
    ],
    [
        'nombre'      => 'Rosa',
        'apellido'    => 'Quispe Llanos',
        'correo'      => 'almacen2@casatornillo.pe',
        'password'    => 'Almacen2026!',
        'id_rol'      => 2,
        'id_sucursal' => 2,
    ],
    [
        'nombre'      => 'Miguel',
        'apellido'    => 'Torres Castillo',
        'correo'      => 'vendedor@casatornillo.pe',
        'password'    => 'Vendedor2026!',
        'id_rol'      => 3,
        'id_sucursal' => 2,
    ],
];

foreach ($usuarios as $u) {
    $hash = password_hash($u['password'], PASSWORD_BCRYPT, ['cost' => 12]);

    // Verificar si ya existe el campo id_sucursal
    try {
        $stmt = $db->prepare(
            'INSERT INTO usuario (nombre, apellido, correo, password_hash, id_sucursal)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), id_sucursal = VALUES(id_sucursal)'
        );
        $stmt->execute([$u['nombre'], $u['apellido'], $u['correo'], $hash, $u['id_sucursal']]);
    } catch (PDOException $e) {
        // Si id_sucursal no existe todavía (antes de migration_sucursal.sql)
        $stmt = $db->prepare(
            'INSERT INTO usuario (nombre, apellido, correo, password_hash)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
        );
        $stmt->execute([$u['nombre'], $u['apellido'], $u['correo'], $hash]);
    }

    // Obtener ID y asignar rol
    $stmtId = $db->prepare('SELECT id_usuario FROM usuario WHERE correo = ?');
    $stmtId->execute([$u['correo']]);
    $userId = (int)$stmtId->fetchColumn();

    if ($userId) {
        $db->prepare('DELETE FROM usuario_rol WHERE id_usuario = ?')->execute([$userId]);
        $db->prepare('INSERT IGNORE INTO usuario_rol (id_usuario, id_rol) VALUES (?, ?)')->execute([$userId, $u['id_rol']]);
    }

    $log[] = ['correo' => $u['correo'], 'ok' => true];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Setup — La Casa del Tornillo</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">
<div class="card shadow" style="max-width:600px;width:100%;">
  <div class="card-header" style="background:#1a3c5e;">
    <h5 class="mb-0 text-white">⚙️ Setup — La Casa del Tornillo S.R.L.</h5>
  </div>
  <div class="card-body">
    <div class="alert alert-success mb-3">
      <strong>✅ Usuarios configurados con BCrypt cost=12</strong>
    </div>

    <table class="table table-sm table-bordered mb-4">
      <thead class="table-dark">
        <tr><th>Correo</th><th>Contraseña</th><th>Rol</th><th>Sucursal</th></tr>
      </thead>
      <tbody>
        <tr>
          <td>admin@casatornillo.pe</td>
          <td><code>Admin2026!</code></td>
          <td><span class="badge bg-danger">ADMIN</span></td>
          <td>Casa Central (Chiclayo)</td>
        </tr>
        <tr>
          <td>almacen@casatornillo.pe</td>
          <td><code>Almacen2026!</code></td>
          <td><span class="badge bg-primary">ALMACEN</span></td>
          <td>Casa Central (Chiclayo)</td>
        </tr>
        <tr>
          <td>almacen2@casatornillo.pe</td>
          <td><code>Almacen2026!</code></td>
          <td><span class="badge bg-primary">ALMACEN</span></td>
          <td>Sucursal Piura</td>
        </tr>
        <tr>
          <td>vendedor@casatornillo.pe</td>
          <td><code>Vendedor2026!</code></td>
          <td><span class="badge bg-success">VENDEDOR</span></td>
          <td>Sucursal Piura</td>
        </tr>
      </tbody>
    </table>

    <div class="alert alert-info mb-3">
      <strong>ℹ️ Próximo paso:</strong> Si aún no lo hiciste, importa
      <code>database/migration_sucursal.sql</code> en phpMyAdmin para activar
      el módulo de sucursales y el rol VENDEDOR ampliado.
    </div>

    <div class="alert alert-warning">
      <strong>⚠️ Seguridad:</strong> Elimina o renombra <code>setup.php</code> después de ejecutarlo.
    </div>

    <a href="http://localhost/casa_tornillo/index.php?page=login"
       class="btn w-100" style="background:#1a3c5e;color:#fff;">
      Ir al Login →
    </a>
  </div>
</div>
</body>
</html>
