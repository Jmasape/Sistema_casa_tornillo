# Sistema de Gestión de Inventario
## La Casa del Tornillo S.R.L. — Chiclayo, Perú

Sistema web de gestión de inventario desarrollado con PHP 8.x, MySQL 8.x y Bootstrap 5.3.

---

## Requisitos del sistema

| Requisito | Versión mínima |
|-----------|---------------|
| XAMPP     | 8.x           |
| PHP       | 8.0+          |
| MySQL     | 8.0+          |
| Navegador | Chrome / Firefox / Edge actuales |

---

## Instalación paso a paso

### 1. Copiar el proyecto a htdocs

```
C:\xampp\htdocs\casa_tornillo\
```

> Si el proyecto está en otra ubicación, cópialo o crea un enlace simbólico.

### 2. Iniciar XAMPP

- Inicia **Apache** y **MySQL** desde el panel de control de XAMPP.

### 3. Importar la base de datos

1. Abre **phpMyAdmin**: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Importa el archivo `database/schema.sql`
   - Haz clic en **Importar** → Selecciona el archivo → **Continuar**
3. Importa el archivo `database/seed.sql` (datos de prueba)
   - Repite el mismo proceso

### 4. Crear usuarios con contraseñas cifradas

Abre en el navegador:

```
http://localhost/casa_tornillo/setup.php?token=SETUP_CT_2026
```

Esto crea los 4 usuarios de prueba con contraseñas BCrypt (cost=12).

> **Importante**: Después de ejecutar `setup.php`, elimínalo o muévelo fuera del proyecto.

### 5. Acceder al sistema

```
http://localhost/casa_tornillo/
```

---

## Credenciales de prueba

| Usuario | Correo | Contraseña | Rol |
|---------|--------|-----------|-----|
| Administrador Sistema | admin@casatornillo.pe | `Admin2026!` | ADMIN |
| Carlos Reyes | almacen@casatornillo.pe | `Almacen2026!` | ALMACEN |
| Rosa Quispe | almacen2@casatornillo.pe | `Almacen2026!` | ALMACEN |
| Miguel Torres | vendedor@casatornillo.pe | `Vendedor2026!` | VENDEDOR |

---

## Estructura del proyecto

```
casa_tornillo/
├── config/
│   ├── config.php          # Constantes globales y autoloader
│   └── database.php        # Singleton PDO
├── controllers/
│   ├── AuthController.php
│   ├── DashboardController.php
│   ├── ProductoController.php
│   ├── InventarioController.php
│   ├── ReporteController.php
│   └── UsuarioController.php
├── models/
│   ├── AppException.php    # Excepción personalizada
│   ├── Rol.php
│   ├── Proveedor.php
│   ├── Usuario.php
│   ├── Producto.php
│   ├── EntradaInventario.php
│   └── SalidaInventario.php
├── views/
│   ├── layouts/            # header, sidebar, footer
│   ├── auth/login.php
│   ├── dashboard/index.php
│   ├── productos/          # index, create, edit
│   ├── inventario/         # entrada, salida
│   ├── reportes/           # stock, movimientos
│   └── usuarios/           # index, create
├── assets/
│   ├── css/custom.css      # Tema ferretero
│   └── js/app.js           # JS general
├── includes/
│   ├── auth_check.php      # Middleware de sesión
│   └── helpers.php         # Funciones auxiliares
├── database/
│   ├── schema.sql          # Esquema de la BD
│   └── seed.sql            # Datos de prueba
├── logs/                   # Logs de la app (auto-generado)
├── index.php               # Router principal
├── setup.php               # Script de instalación (eliminar luego)
└── README.md
```

---

## Módulos y permisos por rol

| Módulo | ADMIN | ALMACEN | VENDEDOR |
|--------|:-----:|:-------:|:--------:|
| Dashboard | ✅ | ✅ | ✅ |
| Productos (ver) | ✅ | ❌ | ❌ |
| Productos (crear/editar) | ✅ | ❌ | ❌ |
| Registrar entrada | ✅ | ✅ | ❌ |
| Registrar salida | ✅ | ✅ | ❌ |
| Reporte stock | ✅ | ✅ | ✅ |
| Reporte movimientos | ✅ | ✅ | ❌ |
| Exportar CSV | ✅ | ✅ | ❌ |
| Usuarios | ✅ | ❌ | ❌ |

---

## Reglas de negocio implementadas

| Regla | Descripción | Implementación |
|-------|-------------|---------------|
| **RN-01** | Código de producto único | Validación en PHP + constraint UNIQUE en BD |
| **RN-02** | No salida si stock insuficiente | Verificación en PHP + trigger MySQL `trg_salida_stock` |
| **RN-03** | Todo movimiento requiere fecha válida | Validación con `strtotime()` en PHP |
| **RN-04** | Solo usuarios autenticados | `auth_check.php` en cada request protegido |

---

## Seguridad implementada

- **CSRF**: Token en todas las operaciones POST (`bin2hex(random_bytes(32))`)
- **Contraseñas**: BCrypt con `cost=12` vía `password_hash()`
- **SQL Injection**: PDO con prepared statements en el 100% de queries
- **XSS**: `htmlspecialchars()` en todos los outputs HTML (`e()`)
- **Sesión**: `session_regenerate_id(true)` al login, timeout de 1 hora
- **Logout**: `session_unset()` + `session_destroy()` + cookie expirada
- **Roles**: Verificados en controllers, no solo en vistas

---

## Tecnologías utilizadas

- **Backend**: PHP 8.x (sin framework, PDO)
- **Base de datos**: MySQL 8.x
- **Frontend**: Bootstrap 5.3.3, Bootstrap Icons 1.11.3
- **Servidor**: Apache (XAMPP)

---

## Configuración de la base de datos

Edita `config/config.php` si tu instalación de MySQL tiene credenciales distintas:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'bd_casa_tornillo');
define('DB_USER', 'root');
define('DB_PASS', '');    // <- Contraseña de MySQL si la tiene
```

---

*Desarrollado para La Casa del Tornillo S.R.L. — Chiclayo, Perú*
