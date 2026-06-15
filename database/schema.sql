-- ============================================================
--  La Casa del Tornillo S.R.L.
--  Base de Datos Completa — MySQL 8.x / utf8mb4
--
--  INSTRUCCIONES phpMyAdmin:
--   1. Importar este archivo  (Importar → schema.sql)
--   2. Importar seed.sql para datos de prueba
--   3. Ejecutar setup.php?token=SETUP_CT_2026 para contraseñas
--
--  ORDEN DEL ARCHIVO:
--   A) CREATE DATABASE + tablas
--   B) Datos iniciales del sistema   ← ANTES de triggers
--   C) Triggers (DELIMITER)
--   D) Vistas
--   E) Índices
-- ============================================================

CREATE DATABASE IF NOT EXISTS bd_casa_tornillo
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE bd_casa_tornillo;

-- ============================================================
--  A) TABLAS  (orden respeta FK)
-- ============================================================

CREATE TABLE IF NOT EXISTS rol (
  id_rol      INT AUTO_INCREMENT PRIMARY KEY,
  nombre_rol  VARCHAR(50)  NOT NULL UNIQUE,
  descripcion VARCHAR(200),
  creado_en   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sucursal (
  id_sucursal INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(100) NOT NULL,
  ciudad      VARCHAR(100) NOT NULL,
  direccion   VARCHAR(300),
  telefono    VARCHAR(20),
  correo      VARCHAR(150),
  activo      TINYINT(1) DEFAULT 1,
  creado_en   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sucursal_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuario (
  id_usuario     INT AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(100) NOT NULL,
  apellido       VARCHAR(100) NOT NULL,
  correo         VARCHAR(150) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  activo         TINYINT(1) DEFAULT 1,
  id_sucursal    INT NULL,
  creado_en      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_sucursal) REFERENCES sucursal(id_sucursal) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuario_rol (
  id_usuario INT NOT NULL,
  id_rol     INT NOT NULL,
  PRIMARY KEY (id_usuario, id_rol),
  FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)  ON DELETE CASCADE,
  FOREIGN KEY (id_rol)     REFERENCES rol(id_rol)          ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS proveedor (
  id_proveedor INT AUTO_INCREMENT PRIMARY KEY,
  nombre       VARCHAR(200) NOT NULL,
  ruc          VARCHAR(11)  NOT NULL UNIQUE,
  telefono     VARCHAR(20),
  correo       VARCHAR(150),
  direccion    VARCHAR(300),
  activo       TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categoria (
  id_categoria INT AUTO_INCREMENT PRIMARY KEY,
  nombre       VARCHAR(100) NOT NULL UNIQUE,
  descripcion  VARCHAR(200),
  activo       TINYINT(1) DEFAULT 1,
  creado_en    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS producto (
  id_producto    INT AUTO_INCREMENT PRIMARY KEY,
  codigo         VARCHAR(50)   NOT NULL UNIQUE,
  nombre         VARCHAR(200)  NOT NULL,
  descripcion    TEXT,
  stock_actual   INT           NOT NULL DEFAULT 0,
  stock_inicial  INT           NOT NULL DEFAULT 0,
  stock_minimo   INT           NOT NULL DEFAULT 0,
  precio_costo   DECIMAL(10,2),
  id_proveedor   INT,
  id_categoria   INT,
  activo         TINYINT(1) DEFAULT 1,
  creado_en      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_stock_actual CHECK (stock_actual >= 0),
  FOREIGN KEY (id_proveedor) REFERENCES proveedor(id_proveedor) ON DELETE SET NULL,
  FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS entrada_inventario (
  id_entrada     INT AUTO_INCREMENT PRIMARY KEY,
  fecha          DATE         NOT NULL,
  cantidad       INT          NOT NULL,
  motivo_ingreso ENUM('COMPRA','INVENTARIO_INICIAL','AJUSTE_INVENTARIO','DEVOLUCION_CLIENTE','TRANSFERENCIA','OTRO')
                 NOT NULL DEFAULT 'COMPRA',
  observacion VARCHAR(300),
  id_producto INT          NOT NULL,
  id_usuario  INT          NOT NULL,
  id_sucursal INT,
  creado_en   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_entrada_cant CHECK (cantidad > 0),
  FOREIGN KEY (id_producto) REFERENCES producto(id_producto),
  FOREIGN KEY (id_usuario)  REFERENCES usuario(id_usuario),
  FOREIGN KEY (id_sucursal) REFERENCES sucursal(id_sucursal) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS salida_inventario (
  id_salida   INT AUTO_INCREMENT PRIMARY KEY,
  fecha       DATE         NOT NULL,
  cantidad    INT          NOT NULL,
  motivo      VARCHAR(300),
  tipo_salida ENUM('VENTA','TRASLADO','MERMA','AJUSTE','OTRO') NOT NULL DEFAULT 'VENTA',
  id_producto INT          NOT NULL,
  id_usuario  INT          NOT NULL,
  id_sucursal INT,
  creado_en   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_salida_cant CHECK (cantidad > 0),
  FOREIGN KEY (id_producto) REFERENCES producto(id_producto),
  FOREIGN KEY (id_usuario)  REFERENCES usuario(id_usuario),
  FOREIGN KEY (id_sucursal) REFERENCES sucursal(id_sucursal) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS log_actividad (
  id_log         INT AUTO_INCREMENT PRIMARY KEY,
  fecha_hora     DATETIME     NOT NULL DEFAULT NOW(),
  id_usuario     INT,
  nombre_usuario VARCHAR(200),
  accion         VARCHAR(100) NOT NULL,
  modulo         VARCHAR(50),
  descripcion    TEXT,
  ip             VARCHAR(45)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orden_compra (
  id_orden       INT AUTO_INCREMENT PRIMARY KEY,
  numero         VARCHAR(20)  NOT NULL UNIQUE,
  id_proveedor   INT          NOT NULL,
  id_usuario     INT          NOT NULL,
  id_sucursal    INT,
  estado         ENUM('BORRADOR','ENVIADA','RECIBIDA','ANULADA') NOT NULL DEFAULT 'BORRADOR',
  fecha_emision  DATE         NOT NULL,
  fecha_esperada DATE,
  observacion    VARCHAR(300),
  creado_en      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_proveedor) REFERENCES proveedor(id_proveedor),
  FOREIGN KEY (id_usuario)   REFERENCES usuario(id_usuario),
  FOREIGN KEY (id_sucursal)  REFERENCES sucursal(id_sucursal) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orden_compra_detalle (
  id_detalle        INT AUTO_INCREMENT PRIMARY KEY,
  id_orden          INT NOT NULL,
  id_producto       INT NOT NULL,
  cantidad_pedida   INT NOT NULL,
  cantidad_recibida INT NOT NULL DEFAULT 0,
  precio_unitario   DECIMAL(10,2),
  CONSTRAINT chk_ocd_cant CHECK (cantidad_pedida > 0),
  FOREIGN KEY (id_orden)    REFERENCES orden_compra(id_orden) ON DELETE CASCADE,
  FOREIGN KEY (id_producto) REFERENCES producto(id_producto)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS secuencia_oc (
  anio          INT PRIMARY KEY,
  ultimo_numero INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS configuracion (
  clave          VARCHAR(100) PRIMARY KEY,
  valor          TEXT,
  descripcion    VARCHAR(200),
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
--  B) DATOS INICIALES DEL SISTEMA
--     Colocados ANTES de los triggers para garantizar que
--     siempre se inserten, incluso si el DELIMITER falla.
-- ============================================================

-- Roles del sistema
INSERT IGNORE INTO rol (nombre_rol, descripcion) VALUES
  ('ADMIN',    'Acceso total al sistema'),
  ('ALMACEN',  'Gestión de entradas, salidas y stock'),
  ('VENDEDOR', 'Registro de ventas y consulta de stock');

-- Sucursales
INSERT IGNORE INTO sucursal (nombre, ciudad, direccion, telefono, correo) VALUES
  ('Casa Central',   'Chiclayo', 'Av. Balta 1250, Centro, Chiclayo',       '074-234000', 'chiclayo@casatornillo.pe'),
  ('Sucursal Piura', 'Piura',    'Calle Lima 890, Urb. Miraflores, Piura', '073-345000', 'piura@casatornillo.pe');

-- Categorías de productos
INSERT IGNORE INTO categoria (nombre, descripcion) VALUES
  ('Tornillos y Pernos',    'Tornillos, pernos, tuercas y arandelas'),
  ('Anclajes y Tarugos',    'Anclajes, expansivos y tarugos plásticos'),
  ('Herramientas de Corte', 'Discos, brocas y hojas de sierra'),
  ('Remaches y Clavos',     'Remaches pop, clavos y grapas'),
  ('Selladores y Cintas',   'Teflón, silicona y cintas adhesivas'),
  ('Estructuras Metálicas', 'Caballetes, ángulos y perfiles metálicos'),
  ('General',               'Productos sin categoría específica');

-- Configuración del sistema
INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES
  ('app_nombre',         'La Casa del Tornillo S.R.L.', 'Nombre de la empresa'),
  ('app_ruc',            '20123456789',                 'RUC de la empresa'),
  ('app_ciudad',         'Chiclayo, Lambayeque — Perú', 'Ciudad sede principal'),
  ('app_telefono',       '074-234000',                  'Teléfono principal'),
  ('moneda_simbolo',     'S/.',                         'Símbolo de moneda'),
  ('items_por_pagina',   '10',                          'Registros por página en tablas'),
  ('max_login_intentos', '5',                           'Máximo intentos de login fallidos');

-- Secuencia inicial de órdenes de compra
INSERT IGNORE INTO secuencia_oc (anio, ultimo_numero)
VALUES (YEAR(CURDATE()), 0);

-- ============================================================
--  C) TRIGGERS
--     Si phpMyAdmin tiene problemas con DELIMITER, los datos
--     del bloque B ya están guardados.
-- ============================================================

-- Actualizar stock en ENTRADA
DELIMITER $$
CREATE TRIGGER trg_entrada_stock
AFTER INSERT ON entrada_inventario
FOR EACH ROW
BEGIN
  UPDATE producto
  SET stock_actual = stock_actual + NEW.cantidad
  WHERE id_producto = NEW.id_producto;
END$$
DELIMITER ;

-- Validar stock y descontar en SALIDA  (RN-02)
DELIMITER $$
CREATE TRIGGER trg_salida_stock
BEFORE INSERT ON salida_inventario
FOR EACH ROW
BEGIN
  DECLARE stock_disp INT DEFAULT 0;
  SELECT stock_actual INTO stock_disp
  FROM producto
  WHERE id_producto = NEW.id_producto
  FOR UPDATE;

  IF stock_disp < NEW.cantidad THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Stock insuficiente (RN-02)';
  END IF;

  UPDATE producto
  SET stock_actual = stock_actual - NEW.cantidad
  WHERE id_producto = NEW.id_producto;
END$$
DELIMITER ;

-- ============================================================
--  D) VISTAS
-- ============================================================

CREATE OR REPLACE VIEW v_movimientos AS
  SELECT
    'ENTRADA'              AS tipo,
    e.id_entrada           AS id_mov,
    e.fecha,
    p.codigo,
    p.nombre               AS producto,
    e.cantidad,
    u.nombre               AS usuario,
    u.apellido,
    COALESCE(s.nombre,'—') AS sucursal,
    e.id_sucursal,
    CASE e.motivo_ingreso
      WHEN 'INVENTARIO_INICIAL' THEN 'Inventario inicial'
      WHEN 'AJUSTE_INVENTARIO'  THEN 'Ajuste por inventario físico'
      WHEN 'DEVOLUCION_CLIENTE' THEN 'Devolución de cliente'
      WHEN 'TRANSFERENCIA'      THEN 'Transferencia entre almacenes'
      WHEN 'OTRO'               THEN 'Otro'
      ELSE 'Compra a proveedor'
    END                    AS tipo_detalle,
    CONCAT(
      CASE e.motivo_ingreso
        WHEN 'INVENTARIO_INICIAL' THEN 'Inventario inicial'
        WHEN 'AJUSTE_INVENTARIO'  THEN 'Ajuste por inventario físico'
        WHEN 'DEVOLUCION_CLIENTE' THEN 'Devolución de cliente'
        WHEN 'TRANSFERENCIA'      THEN 'Transferencia entre almacenes'
        WHEN 'OTRO'               THEN 'Otro'
        ELSE 'Compra a proveedor'
      END,
      CASE WHEN e.observacion IS NOT NULL AND e.observacion <> ''
           THEN CONCAT(' — ', e.observacion) ELSE '' END
    )                      AS detalle,
    e.creado_en
  FROM entrada_inventario e
  JOIN producto  p ON p.id_producto = e.id_producto
  JOIN usuario   u ON u.id_usuario  = e.id_usuario
  LEFT JOIN sucursal s ON s.id_sucursal = e.id_sucursal
UNION ALL
  SELECT
    'SALIDA'               AS tipo,
    sa.id_salida           AS id_mov,
    sa.fecha,
    p.codigo,
    p.nombre               AS producto,
    sa.cantidad,
    u.nombre               AS usuario,
    u.apellido,
    COALESCE(s.nombre,'—') AS sucursal,
    sa.id_sucursal,
    sa.tipo_salida         AS tipo_detalle,
    sa.motivo              AS detalle,
    sa.creado_en
  FROM salida_inventario sa
  JOIN producto  p ON p.id_producto = sa.id_producto
  JOIN usuario   u ON u.id_usuario  = sa.id_usuario
  LEFT JOIN sucursal s ON s.id_sucursal = sa.id_sucursal;

CREATE OR REPLACE VIEW v_stock_sucursal AS
SELECT
  p.id_producto,
  p.codigo,
  p.nombre       AS producto,
  p.stock_minimo,
  s.id_sucursal,
  s.nombre       AS sucursal,
  COALESCE((
    SELECT SUM(e.cantidad)
    FROM entrada_inventario e
    WHERE e.id_producto = p.id_producto AND e.id_sucursal = s.id_sucursal
  ), 0) -
  COALESCE((
    SELECT SUM(sa.cantidad)
    FROM salida_inventario sa
    WHERE sa.id_producto = p.id_producto AND sa.id_sucursal = s.id_sucursal
  ), 0) AS stock_sucursal
FROM producto p
CROSS JOIN sucursal s
WHERE p.activo = 1 AND s.activo = 1;

-- ============================================================
--  E) ÍNDICES
-- ============================================================
CREATE INDEX idx_prod_codigo    ON producto(codigo);
CREATE INDEX idx_prod_nombre    ON producto(nombre);
CREATE INDEX idx_prod_categoria ON producto(id_categoria);
CREATE INDEX idx_ent_fecha      ON entrada_inventario(fecha);
CREATE INDEX idx_ent_sucursal   ON entrada_inventario(id_sucursal);
CREATE INDEX idx_sal_fecha      ON salida_inventario(fecha);
CREATE INDEX idx_sal_sucursal   ON salida_inventario(id_sucursal);
CREATE INDEX idx_sal_tipo       ON salida_inventario(tipo_salida);
CREATE INDEX idx_log_fecha      ON log_actividad(fecha_hora);
CREATE INDEX idx_log_modulo     ON log_actividad(modulo);
CREATE INDEX idx_oc_estado      ON orden_compra(estado);
