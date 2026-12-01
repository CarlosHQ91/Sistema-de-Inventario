<?php
class ProductoModel extends BaseModel {
    protected string $table = 'productos';

    /**
     * Retorna productos con joins a categorías, marcas, unidades, proveedor y stock actual.
     */
    public function getAllWithDetails(array $filters = []): array {
        $sql = "SELECT p.*,
                       c.nombre AS categoria_nombre,
                       m.nombre AS marca_nombre,
                       u.nombre AS unidad_nombre,
                       u.abreviatura AS unidad_abreviatura,
                       pr.nombre AS proveedor_nombre,
                       COALESCE(i.porcentaje, 0) AS impuesto_porcentaje,
                       COALESCE(stock.total_stock, 0) AS stock_actual
                FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id
                LEFT JOIN marcas m ON m.id = p.marca_id
                INNER JOIN unidades_medida u ON u.id = p.unidad_medida_id
                LEFT JOIN proveedores pr ON pr.id = p.proveedor_principal_id
                LEFT JOIN impuestos i ON i.id = p.impuesto_id
                LEFT JOIN (
                    SELECT producto_id, SUM(cantidad) AS total_stock
                    FROM existencias
                    GROUP BY producto_id
                ) stock ON stock.producto_id = p.id
                WHERE p.deleted_at IS NULL";

        $params = [];

        if (!empty($filters['categoria_id'])) {
            $sql .= " AND p.categoria_id = ?";
            $params[] = (int)$filters['categoria_id'];
        }

        if (!empty($filters['marca_id'])) {
            $sql .= " AND p.marca_id = ?";
            $params[] = (int)$filters['marca_id'];
        }

        if (isset($filters['estado']) && $filters['estado'] !== '') {
            $sql .= " AND p.estado = ?";
            $params[] = (int)$filters['estado'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (p.nombre LIKE ? OR p.sku LIKE ? OR p.codigo_barras LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if (!empty($filters['stock_status'])) {
            if ($filters['stock_status'] === 'bajo') {
                $sql .= " AND COALESCE(stock.total_stock, 0) <= p.stock_minimo AND COALESCE(stock.total_stock, 0) > 0";
            } elseif ($filters['stock_status'] === 'agotado') {
                $sql .= " AND COALESCE(stock.total_stock, 0) <= 0";
            }
        }

        $sql .= " ORDER BY p.id DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Retorna detalle completo de un producto por ID.
     */
    public function findByIdWithDetails(int $id): array|false {
        $sql = "SELECT p.*,
                       c.nombre AS categoria_nombre,
                       m.nombre AS marca_nombre,
                       u.nombre AS unidad_nombre,
                       u.abreviatura AS unidad_abreviatura,
                       pr.nombre AS proveedor_nombre,
                       COALESCE(i.porcentaje, 0) AS impuesto_porcentaje,
                       COALESCE(stock.total_stock, 0) AS stock_actual
                FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id
                LEFT JOIN marcas m ON m.id = p.marca_id
                INNER JOIN unidades_medida u ON u.id = p.unidad_medida_id
                LEFT JOIN proveedores pr ON pr.id = p.proveedor_principal_id
                LEFT JOIN impuestos i ON i.id = p.impuesto_id
                LEFT JOIN (
                    SELECT producto_id, SUM(cantidad) AS total_stock
                    FROM existencias
                    GROUP BY producto_id
                ) stock ON stock.producto_id = p.id
                WHERE p.id = ? AND p.deleted_at IS NULL
                LIMIT 1";

        return $this->db->fetch($sql, [$id]);
    }

    public function findBySku(string $sku, ?int $excludeId = null): array|false {
        $sql = "SELECT * FROM productos WHERE sku = ? AND deleted_at IS NULL";
        $params = [$sku];
        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";
        return $this->db->fetch($sql, $params);
    }

    public function findByBarcode(string $barcode, ?int $excludeId = null): array|false {
        $sql = "SELECT * FROM productos WHERE codigo_barras = ? AND deleted_at IS NULL";
        $params = [$barcode];
        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";
        return $this->db->fetch($sql, $params);
    }

    /**
     * Busca existencias del producto desglosadas por almacén y sucursal.
     */
    public function getExistenciasPorAlmacen(int $productoId): array {
        return $this->db->fetchAll(
            "SELECT e.*, a.nombre AS almacen_nombre, s.nombre AS sucursal_nombre
             FROM existencias e
             INNER JOIN almacenes a ON a.id = e.almacen_id
             INNER JOIN sucursales s ON s.id = a.sucursal_id
             WHERE e.producto_id = ?
             ORDER BY s.nombre, a.nombre",
            [$productoId]
        );
    }

    /**
     * Obtiene los lotes registrados con sus existencias.
     */
    public function getLotes(int $productoId): array {
        return $this->db->fetchAll(
            "SELECT l.*, p.nombre AS proveedor_nombre
             FROM producto_lotes l
             LEFT JOIN proveedores p ON p.id = l.proveedor_id
             WHERE l.producto_id = ?
             ORDER BY l.fecha_vencimiento ASC",
            [$productoId]
        );
    }

    /**
     * Comprueba si el producto tiene movimientos registrados en inventario.
     */
    public function hasMovements(int $id): bool {
        $row = $this->db->fetch(
            "SELECT COUNT(*) AS cnt FROM movimientos_inventario WHERE producto_id = ?",
            [$id]
        );
        return ((int)($row['cnt'] ?? 0)) > 0;
    }

    /**
     * Búsqueda ágil para POS / selectores ajax.
     */
    public function search(string $term, int $limit = 20): array {
        $sql = "SELECT p.id, p.sku, p.codigo_barras, p.nombre, p.precio_venta, p.costo,
                       p.tiene_variantes, p.tiene_lote, p.tiene_serie,
                       u.abreviatura AS unidad,
                       COALESCE(stock.total_stock, 0) AS stock_actual
                FROM productos p
                INNER JOIN unidades_medida u ON u.id = p.unidad_medida_id
                LEFT JOIN (
                    SELECT producto_id, SUM(cantidad) AS total_stock
                    FROM existencias
                    GROUP BY producto_id
                ) stock ON stock.producto_id = p.id
                WHERE p.deleted_at IS NULL AND p.estado = 1
                  AND (p.nombre LIKE ? OR p.sku LIKE ? OR p.codigo_barras LIKE ?)
                 ORDER BY p.nombre ASC
                 LIMIT " . max(1, (int)$limit);
        $searchTerm = '%' . $term . '%';
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm, $searchTerm]);
    }

    /**
     * Catálogo optimizado para interfaz POS con stock por almacén e impuestos.
     */
    public function getForPOS(int $almacenId = 1): array {
        $sql = "SELECT p.id, p.sku, p.codigo_barras, p.nombre, p.precio_venta, p.costo,
                       c.nombre AS categoria_nombre,
                       u.abreviatura AS unidad,
                       COALESCE(i.porcentaje, 0) AS impuesto_porcentaje,
                       COALESCE(e.total_stock, 0) AS stock
                FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id
                INNER JOIN unidades_medida u ON u.id = p.unidad_medida_id
                LEFT JOIN impuestos i ON i.id = p.impuesto_id
                LEFT JOIN (
                    SELECT producto_id, SUM(cantidad) AS total_stock
                    FROM existencias
                    WHERE almacen_id = ?
                    GROUP BY producto_id
                ) e ON e.producto_id = p.id
                WHERE p.deleted_at IS NULL AND p.estado = 1
                ORDER BY p.nombre ASC";
        $productos = $this->db->fetchAll($sql, [$almacenId]);
        if (empty($productos)) {
            return $productos;
        }

        $ids  = array_column($productos, 'id');
        $ph   = implode(', ', array_fill(0, count($ids), '?'));
        $vars = $this->db->fetchAll(
            "SELECT pv.id, pv.producto_id, pv.sku, pv.nombre, pv.precio_venta,
                    COALESCE(e.stock, 0) AS stock
             FROM producto_variantes pv
             LEFT JOIN (
                 SELECT variante_id, SUM(cantidad) AS stock
                 FROM existencias WHERE almacen_id = ?
                 GROUP BY variante_id
             ) e ON e.variante_id = pv.id
             WHERE pv.estado = 1 AND pv.producto_id IN ({$ph})
             ORDER BY pv.id ASC",
            array_merge([$almacenId], $ids)
        );

        $porProducto = [];
        foreach ($vars as $v) {
            $porProducto[(int)$v['producto_id']][] = $v;
        }
        foreach ($productos as &$p) {
            $p['variantes'] = $porProducto[(int)$p['id']] ?? [];
        }
        unset($p);

        return $productos;
    }
}

