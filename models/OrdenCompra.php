<?php
/**
 * Modelo de Órdenes de Compra
 */
class OrdenCompra
{
    private PDO $db;

    public static array $ESTADOS = ['BORRADOR', 'ENVIADA', 'RECIBIDA', 'ANULADA'];

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Generar número de OC correlativo: OC-2026-0001
     */
    public function generarNumero(): string
    {
        $anio = (int)date('Y');
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO secuencia_oc (anio, ultimo_numero) VALUES (?, 1)
                 ON DUPLICATE KEY UPDATE ultimo_numero = ultimo_numero + 1'
            )->execute([$anio]);
            $num = (int)$this->db->query(
                "SELECT ultimo_numero FROM secuencia_oc WHERE anio = {$anio}"
            )->fetchColumn();
            $this->db->commit();
            return sprintf('OC-%d-%04d', $anio, $num);
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Crear OC con sus detalles
     *
     * @param array<string,mixed> $cabecera
     * @param array<int,array<string,mixed>> $detalles  [{id_producto, cantidad_pedida, precio_unitario}]
     */
    public function create(array $cabecera, array $detalles): int
    {
        $this->db->beginTransaction();
        try {
            $numero = $this->generarNumero();

            $stmt = $this->db->prepare(
                'INSERT INTO orden_compra
                   (numero, id_proveedor, id_usuario, id_sucursal, fecha_emision, fecha_esperada, observacion)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $numero,
                (int)$cabecera['id_proveedor'],
                (int)$cabecera['id_usuario'],
                !empty($cabecera['id_sucursal']) ? (int)$cabecera['id_sucursal'] : null,
                $cabecera['fecha_emision'],
                !empty($cabecera['fecha_esperada']) ? $cabecera['fecha_esperada'] : null,
                trim($cabecera['observacion'] ?? ''),
            ]);
            $idOrden = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->prepare(
                'INSERT INTO orden_compra_detalle
                   (id_orden, id_producto, cantidad_pedida, precio_unitario)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($detalles as $d) {
                if ((int)($d['cantidad_pedida'] ?? 0) <= 0) continue;
                $stmtDet->execute([
                    $idOrden,
                    (int)$d['id_producto'],
                    (int)$d['cantidad_pedida'],
                    !empty($d['precio_unitario']) ? (float)$d['precio_unitario'] : null,
                ]);
            }

            $this->db->commit();
            return $idOrden;
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT oc.*, p.nombre AS proveedor_nombre, p.ruc AS proveedor_ruc,
                    s.nombre AS sucursal_nombre,
                    CONCAT(u.nombre, " ", u.apellido) AS usuario_nombre
             FROM orden_compra oc
             JOIN proveedor p ON p.id_proveedor = oc.id_proveedor
             JOIN usuario   u ON u.id_usuario   = oc.id_usuario
             LEFT JOIN sucursal s ON s.id_sucursal = oc.id_sucursal
             WHERE oc.id_orden = ?'
        );
        $stmt->execute([$id]);
        $oc = $stmt->fetch();
        if (!$oc) return null;
        $oc['detalles'] = $this->getDetalles($id);
        return $oc;
    }

    /** @return array<int,array<string,mixed>> */
    public function getDetalles(int $idOrden): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, p.codigo, p.nombre AS producto_nombre, p.stock_actual
             FROM orden_compra_detalle d
             JOIN producto p ON p.id_producto = d.id_producto
             WHERE d.id_orden = ?
             ORDER BY p.nombre'
        );
        $stmt->execute([$idOrden]);
        return $stmt->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public function getAll(array $filtros = [], int $page = 1, int $perPage = 15): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['estado'])) {
            $where[]  = 'oc.estado = ?';
            $params[] = $filtros['estado'];
        }
        if (!empty($filtros['id_proveedor'])) {
            $where[]  = 'oc.id_proveedor = ?';
            $params[] = (int)$filtros['id_proveedor'];
        }
        if (!empty($filtros['id_sucursal'])) {
            $where[]  = 'oc.id_sucursal = ?';
            $params[] = (int)$filtros['id_sucursal'];
        }

        $whereSql = implode(' AND ', $where);
        $offset   = ($page - 1) * $perPage;

        $stmt = $this->db->prepare(
            "SELECT oc.*, p.nombre AS proveedor_nombre,
                    s.nombre AS sucursal_nombre,
                    COUNT(d.id_detalle) AS total_items,
                    SUM(d.cantidad_pedida * COALESCE(d.precio_unitario, 0)) AS total_monto
             FROM orden_compra oc
             JOIN proveedor p    ON p.id_proveedor = oc.id_proveedor
             LEFT JOIN sucursal s ON s.id_sucursal = oc.id_sucursal
             LEFT JOIN orden_compra_detalle d ON d.id_orden = oc.id_orden
             WHERE {$whereSql}
             GROUP BY oc.id_orden
             ORDER BY oc.creado_en DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->execute(array_merge($params, [$perPage, $offset]));
        return $stmt->fetchAll();
    }

    public function countAll(array $filtros = []): int
    {
        $where  = ['1=1'];
        $params = [];
        if (!empty($filtros['estado'])) { $where[] = 'estado = ?'; $params[] = $filtros['estado']; }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM orden_compra WHERE ' . implode(' AND ', $where));
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** Cambiar estado de la OC */
    public function cambiarEstado(int $id, string $estado): bool
    {
        if (!in_array($estado, self::$ESTADOS, true)) return false;
        return $this->db->prepare(
            'UPDATE orden_compra SET estado = ? WHERE id_orden = ?'
        )->execute([$estado, $id]);
    }

    /**
     * Recepcionar OC: genera entradas de inventario por cada detalle
     * y actualiza estado a RECIBIDA
     */
    public function recepcionar(int $idOrden, int $idUsuario): bool
    {
        $oc = $this->findById($idOrden);
        if (!$oc || $oc['estado'] !== 'ENVIADA') {
            throw new AppException('Solo se pueden recepcionar órdenes en estado ENVIADA.');
        }

        $this->db->beginTransaction();
        try {
            $entradaModel = new EntradaInventario();
            foreach ($oc['detalles'] as $d) {
                if ((int)$d['cantidad_pedida'] <= 0) continue;
                $entradaModel->create([
                    'fecha'       => date('Y-m-d'),
                    'cantidad'    => (int)$d['cantidad_pedida'],
                    'observacion' => 'Recepción OC ' . $oc['numero'],
                    'id_producto' => (int)$d['id_producto'],
                    'id_usuario'  => $idUsuario,
                    'id_sucursal' => $oc['id_sucursal'] ?? null,
                ]);
            }
            $this->cambiarEstado($idOrden, 'RECIBIDA');
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
