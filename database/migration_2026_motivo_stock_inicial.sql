-- ============================================================
--  Migración: motivo_ingreso + stock_inicial + v_movimientos
--  + limpieza de sucursales duplicadas
--  Aplicar UNA sola vez sobre bd_casa_tornillo existente.
-- ============================================================
USE bd_casa_tornillo;

-- 1. Nueva columna: motivo de ingreso en entrada_inventario
ALTER TABLE entrada_inventario
  ADD COLUMN motivo_ingreso ENUM('COMPRA','INVENTARIO_INICIAL','AJUSTE_INVENTARIO','DEVOLUCION_CLIENTE','TRANSFERENCIA','OTRO')
  NOT NULL DEFAULT 'COMPRA' AFTER cantidad;

-- 2. Nueva columna: stock inicial del producto
ALTER TABLE producto
  ADD COLUMN stock_inicial INT NOT NULL DEFAULT 0 AFTER stock_actual;

-- 3. Backfill: motivo_ingreso para las 15 entradas existentes
--    (según observación, igual que seed.sql)
UPDATE entrada_inventario
   SET motivo_ingreso = 'INVENTARIO_INICIAL'
 WHERE id_entrada IN (1,2,6,7,11,12,14,15);

-- 4. Backfill: stock_inicial para los 20 productos existentes
--    (valor de stock_actual al momento de creación, igual que seed.sql)
UPDATE producto SET stock_inicial = CASE id_producto
  WHEN 1  THEN 150 WHEN 2  THEN 200 WHEN 3  THEN 500 WHEN 4  THEN 300
  WHEN 5  THEN 250 WHEN 6  THEN 400 WHEN 7  THEN 300 WHEN 8  THEN 100
  WHEN 9  THEN 50  WHEN 10 THEN 30  WHEN 11 THEN 80  WHEN 12 THEN 60
  WHEN 13 THEN 350 WHEN 14 THEN 15  WHEN 15 THEN 120 WHEN 16 THEN 200
  WHEN 17 THEN 180 WHEN 18 THEN 40  WHEN 19 THEN 25  WHEN 20 THEN 20
  ELSE stock_inicial END
WHERE id_producto BETWEEN 1 AND 20;

-- 5. Recrear v_movimientos con detalle de motivo_ingreso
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

-- 6. Eliminar sucursales duplicadas (creadas por re-ejecución de schema.sql)
--    id_sucursal 3 y 4 son copias exactas de 1 y 2; sin referencias FK.
DELETE FROM sucursal WHERE id_sucursal IN (3, 4);

-- 7. Evitar que vuelvan a duplicarse: nombre de sucursal único
ALTER TABLE sucursal ADD UNIQUE KEY uq_sucursal_nombre (nombre);
