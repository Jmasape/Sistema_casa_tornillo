-- ============================================================
--  La Casa del Tornillo S.R.L.
--  Datos de Prueba — seed.sql
--
--  REQUISITOS:
--   · schema.sql importado previamente
--   · Ejecutar setup.php?token=SETUP_CT_2026 después de este
--     archivo para establecer contraseñas BCrypt reales.
--     (Los hash aquí son temporales — contraseña: "password")
--
--  CREDENCIALES FINALES (tras setup.php):
--   admin@casatornillo.pe    / Admin2026!    — ADMIN     / Casa Central
--   almacen@casatornillo.pe  / Almacen2026!  — ALMACEN   / Casa Central
--   almacen2@casatornillo.pe / Almacen2026!  — ALMACEN   / Piura
--   vendedor@casatornillo.pe / Vendedor2026! — VENDEDOR  / Piura
-- ============================================================
USE bd_casa_tornillo;

-- ============================================================
--  0. SEGURO: Garantizar datos del sistema
--     Si schema.sql tuvo algún problema con DELIMITER y los
--     roles/sucursales no se insertaron, esto los recupera.
-- ============================================================
INSERT IGNORE INTO rol (nombre_rol, descripcion) VALUES
  ('ADMIN',    'Acceso total al sistema'),
  ('ALMACEN',  'Gestión de entradas, salidas y stock'),
  ('VENDEDOR', 'Registro de ventas y consulta de stock');

INSERT IGNORE INTO sucursal (nombre, ciudad, direccion, telefono, correo) VALUES
  ('Casa Central',   'Chiclayo', 'Av. Balta 1250, Centro, Chiclayo',       '074-234000', 'chiclayo@casatornillo.pe'),
  ('Sucursal Piura', 'Piura',    'Calle Lima 890, Urb. Miraflores, Piura', '073-345000', 'piura@casatornillo.pe');

INSERT IGNORE INTO categoria (nombre, descripcion) VALUES
  ('Tornillos y Pernos',    'Tornillos, pernos, tuercas y arandelas'),
  ('Anclajes y Tarugos',    'Anclajes, expansivos y tarugos plásticos'),
  ('Herramientas de Corte', 'Discos, brocas y hojas de sierra'),
  ('Remaches y Clavos',     'Remaches pop, clavos y grapas'),
  ('Selladores y Cintas',   'Teflón, silicona y cintas adhesivas'),
  ('Estructuras Metálicas', 'Caballetes, ángulos y perfiles metálicos'),
  ('General',               'Productos sin categoría específica');

-- ============================================================
--  1. USUARIOS  (hash temporal — setup.php actualiza a BCrypt)
--  Hash corresponde a la contraseña: "password"
-- ============================================================
INSERT IGNORE INTO usuario
  (id_usuario, nombre, apellido, correo, password_hash, id_sucursal)
VALUES
  (1, 'Administrador', 'Sistema',        'admin@casatornillo.pe',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
  (2, 'Carlos',        'Reyes Flores',   'almacen@casatornillo.pe',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
  (3, 'Rosa',          'Quispe Llanos',  'almacen2@casatornillo.pe',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
  (4, 'Miguel',        'Torres Castillo','vendedor@casatornillo.pe',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2);

-- Asignar roles
INSERT IGNORE INTO usuario_rol (id_usuario, id_rol) VALUES
  (1, 1),   -- Administrador → ADMIN
  (2, 2),   -- Carlos        → ALMACEN
  (3, 2),   -- Rosa          → ALMACEN
  (4, 3);   -- Miguel        → VENDEDOR

-- ============================================================
--  2. PROVEEDORES
-- ============================================================
INSERT INTO proveedor (nombre, ruc, telefono, correo, direccion) VALUES
  ('Distribuciones Ferrosas Chiclayo S.A.C.',      '20123456781', '074-234567', 'ventas@ferrosaschic.pe',   'Av. Balta 1250, Chiclayo'),
  ('Importaciones Tornillería del Norte E.I.R.L.', '20234567892', '073-345678', 'pedidos@tornilnorte.pe',   'Calle Lima 890, Piura'),
  ('Aceros y Materiales San Pedro S.R.L.',          '20345678903', '074-456789', 'ventas@acerossanpedro.pe', 'Jr. Unión 445, Chiclayo'),
  ('Ferretería Central Peruana S.A.',               '20456789014', '01-2345678', 'comercial@ferrecentral.pe','Av. Argentina 2300, Lima'),
  ('Proveedores Industriales del Pacífico S.A.C.',  '20567890125', '074-567890', 'info@indpacif.pe',         'Panamericana Km 785, Lambayeque');

-- ============================================================
--  3. PRODUCTOS  (con categoría asignada)
--     Categorías: 1=Tornillos/Pernos 2=Anclajes 3=Corte
--                 4=Remaches/Clavos  5=Selladores 6=Estructuras
-- ============================================================
INSERT INTO producto
  (codigo, nombre, descripcion, stock_actual, stock_inicial, stock_minimo, precio_costo, id_proveedor, id_categoria)
VALUES
  ('TOR-001','Tornillo hexagonal 1/4" x 1"', 'Galvanizado grado 5',              150, 150, 50, 0.08, 1, 1),
  ('TOR-002','Tornillo hexagonal 3/8" x 2"', 'Negro grado 2',                    200, 200, 80, 0.15, 1, 1),
  ('TOR-003','Tornillo autoperforante 8x1"',  'Punta broca',                      500, 500,100, 0.05, 2, 1),
  ('TUE-001','Tuerca hexagonal 1/4"',         'Galvanizada grado 2',              300, 300,100, 0.04, 1, 1),
  ('TUE-002','Tuerca hexagonal 3/8"',         'Negra grado 2',                    250, 250, 80, 0.07, 1, 1),
  ('ARO-001','Arandela plana 1/4"',           'Acero estándar',                   400, 400,120, 0.03, 1, 1),
  ('ARO-002','Arandela de presión 3/8"',      'Spring lock',                      300, 300,100, 0.05, 2, 1),
  ('PER-001','Perno carruaje 1/2" x 3"',      'Galvanizado',                      100, 100, 40, 0.45, 1, 1),
  ('CLA-001','Clavo de acero 2"',             'Redondo de construcción x kg',      50,  50, 20, 2.50, 3, 4),
  ('CLA-002','Clavo de acero 3"',             'Redondo de construcción x kg',      30,  30, 15, 2.20, 3, 4),
  ('ANC-001','Anclaje expansivo 3/8" x 3"',  'Tipo Fischer',                      80,  80, 30, 0.85, 2, 2),
  ('ANC-002','Anclaje expansivo 1/2" x 4"',  'Para concreto',                     60,  60, 25, 1.20, 2, 2),
  ('REM-001','Remache ciego 3/16" x 1/2"',   'Pop aluminio-acero',               350, 350,100, 0.08, 4, 4),
  ('CAB-001','Caballete metálico 60cm',        'Para construcción',                 15,  15,  5,12.50, 3, 6),
  ('PAS-001','Pasador seguridad 1/4" x 2"',   'Con anillo de seguridad',          120, 120, 40, 0.35, 2, 6),
  ('EMP-001','Empaquetadura EPDM 1/2"',       'Para tubería agua fría',           200, 200, 60, 0.25, 5, 5),
  ('EMP-002','Cinta teflón rollo 1/2" x 10m', 'Teflón profesional',              180, 180, 50, 1.80, 5, 5),
  ('DIS-001','Disco de corte metal 4.5"',     'Amoladora — acero inox',            40,  40, 15, 3.50, 4, 3),
  ('BRO-001','Broca HSS 6mm',                 'Acero rápido metal/madera',         25,  25, 10, 4.20, 4, 3),
  ('BRO-002','Broca concreto SDS 8mm',        'Para taladro percutor',             20,  20,  8, 6.80, 4, 3);

-- ============================================================
--  4. ENTRADAS DE INVENTARIO
--     id_sucursal = 1 (Casa Central — Chiclayo)
-- ============================================================
INSERT INTO entrada_inventario
  (fecha, cantidad, motivo_ingreso, observacion, id_producto, id_usuario, id_sucursal)
VALUES
  ('2026-05-01', 200, 'INVENTARIO_INICIAL', 'Compra inicial de temporada',      1,  1, 1),
  ('2026-05-01', 300, 'INVENTARIO_INICIAL', 'Compra inicial de temporada',      2,  1, 1),
  ('2026-05-02', 500, 'COMPRA',             'Reposición urgente',               3,  1, 1),
  ('2026-05-05', 150, 'COMPRA',             'Orden de compra OC-2026-0001',     4,  1, 1),
  ('2026-05-05', 100, 'COMPRA',             'Orden de compra OC-2026-0001',     5,  1, 1),
  ('2026-05-10', 200, 'INVENTARIO_INICIAL', 'Stock inicial',                    6,  1, 1),
  ('2026-05-10', 100, 'INVENTARIO_INICIAL', 'Stock inicial',                    7,  1, 1),
  ('2026-05-15',  50, 'COMPRA',             'Compra directa proveedor',         8,  1, 1),
  ('2026-05-20', 100, 'COMPRA',             'Reposición mensual',               9,  2, 1),
  ('2026-05-22',  80, 'COMPRA',             'Reposición mensual',              10,  2, 1),
  -- Sucursal Piura (id_sucursal = 2)
  ('2026-05-03',  80, 'INVENTARIO_INICIAL', 'Stock inicial Piura',             11,  3, 2),
  ('2026-05-03',  60, 'INVENTARIO_INICIAL', 'Stock inicial Piura',             12,  3, 2),
  ('2026-05-08', 200, 'COMPRA',             'Reposición Piura',                13,  3, 2),
  ('2026-05-12',  30, 'INVENTARIO_INICIAL', 'Stock inicial Piura',             18,  3, 2),
  ('2026-05-12',  20, 'INVENTARIO_INICIAL', 'Stock inicial Piura',             19,  3, 2);

-- ============================================================
--  5. SALIDAS DE INVENTARIO
--     Incluye tipo_salida e id_sucursal
-- ============================================================
INSERT INTO salida_inventario
  (fecha, cantidad, motivo, tipo_salida, id_producto, id_usuario, id_sucursal)
VALUES
  -- Casa Central (id_sucursal = 1)
  ('2026-05-03',  50, 'Venta cliente Constructora ABC',    'VENTA',    1,  1, 1),
  ('2026-05-06', 100, 'Venta cliente Ferretería López',    'VENTA',    2,  2, 1),
  ('2026-05-08', 200, 'Venta obra Av. Bolognesi',          'VENTA',    3,  2, 1),
  ('2026-05-12',  50, 'Venta directa mostrador',           'VENTA',    4,  2, 1),
  ('2026-05-14',  30, 'Venta directa mostrador',           'VENTA',    5,  2, 1),
  ('2026-05-16', 100, 'Venta cliente mayorista Chiclayo',  'VENTA',    6,  1, 1),
  ('2026-05-18',  50, 'Daño en transporte',                'MERMA',    7,  1, 1),
  ('2026-05-23',  50, 'Venta Ing. Rojas',                  'VENTA',    9,  2, 1),
  -- Sucursal Piura (id_sucursal = 2)
  ('2026-05-05',  20, 'Venta cliente ferretería Piura',    'VENTA',   11,  4, 2),
  ('2026-05-10',  15, 'Venta directa mostrador Piura',     'VENTA',   12,  3, 2),
  ('2026-05-15',  80, 'Venta obra nueva Piura',            'VENTA',   13,  4, 2),
  ('2026-05-20',  10, 'Venta cliente Piura',               'VENTA',   18,  4, 2);
