<?php
class StockService {
    private Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Genera y reserva el siguiente número de correlativo de forma atómica.
     */
    public function siguienteCorrelativo(string $tipo): string {
        $conn = $this->db->getConnection();

        $stmt = $conn->prepare(
            "SELECT prefijo, longitud_numero FROM numeradores WHERE tipo = ?"
        );
        $stmt->execute([$tipo]);
        $row = $stmt->fetch();

        if (!$row) {
            return strtoupper(substr($tipo, 0, 3)) . '-' . date('YmdHis');
        }

        // Incremento atómico: LAST_INSERT_ID() devuelve el valor recién asignado
        // en esta conexión, evitando condiciones de carrera sin depender de que
        // el llamador haya abierto una transacción.
        $conn->prepare(
            "UPDATE numeradores SET siguiente = LAST_INSERT_ID(siguiente + 1) WHERE tipo = ?"
        )->execute([$tipo]);

        $siguiente = (int)$conn->lastInsertId();
        $usado     = max(1, $siguiente - 1);

        return $row['prefijo'] . str_pad((string)$usado, (int)$row['longitud_numero'], '0', STR_PAD_LEFT);
    }

    /**
     * Registra un movimiento en Kardex y actualiza las existencias de forma atómica.
     * Debe llamarse dentro de una transacción activa o abrirá una si no existe.
     *
     * @throws Exception Si no hay stock suficiente y no se permite stock negativo.
     */
    public function registrarMovimiento(
        int $productoId,
        int $almacenId,
        string $tipo,
        float $cantidad,
        float $costoUnitario,
        ?int $varianteId = null,
        ?int $loteId = null,
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
        string $notas = '',
        ?int $usuarioId = null
    ): int {
        if ($cantidad <= 0) {
            throw new InvalidArgumentException("La cantidad debe ser mayor a 0.");
        }
        if ($costoUnitario < 0) {
            throw new InvalidArgumentException("El costo unitario no puede ser negativo.");
        }

        $usuarioId = $usuarioId ?: Auth::id();
        $isEntry   = in_array($tipo, ['entrada_compra', 'devolucion_cliente', 'ajuste_entrada', 'transferencia_entrada', 'apertura'], true);

        $ownsTransaction = false;
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $ownsTransaction = true;
        }

        try {
            // Bloqueo de concurrencia: SELECT ... FOR UPDATE en existencias
            $varCond = $varianteId ? "= {$varianteId}" : "IS NULL";
            $stmt = $this->db->getConnection()->prepare(
                "SELECT id, cantidad, costo_promedio 
                 FROM existencias 
                 WHERE producto_id = ? AND almacen_id = ? AND variante_id {$varCond} 
                 FOR UPDATE"
            );
            $stmt->execute([$productoId, $almacenId]);
            $existencia = $stmt->fetch();

            $saldoAnterior = 0.0;
            $costoAnterior = $costoUnitario;
            $existenciaId  = null;

            if ($existencia) {
                $saldoAnterior = (float)$existencia['cantidad'];
                $costoAnterior = (float)$existencia['costo_promedio'];
                $existenciaId  = (int)$existencia['id'];
            }

            // Calcular nuevo saldo
            if ($isEntry) {
                $saldoPosterior = $saldoAnterior + $cantidad;
            } else {
                $saldoPosterior = $saldoAnterior - $cantidad;
                if ($saldoPosterior < 0 && !$this->permiteStockNegativo()) {
                    throw new Exception("Stock insuficiente. Disponible: {$saldoAnterior}, Solicitado: {$cantidad}.");
                }
            }

            // Calcular costo promedio ponderado. Si el saldo anterior es
            // negativo, la entrada primero cubre el faltante y el costo de las
            // unidades restantes es el costo de la nueva entrada.
            $nuevoCosto = $costoAnterior;
            if ($isEntry) {
                if ($saldoAnterior <= 0) {
                    $nuevoCosto = $costoUnitario;
                } elseif ($saldoPosterior > 0) {
                    $valorAnterior = $saldoAnterior * $costoAnterior;
                    $valorNuevo    = $cantidad * $costoUnitario;
                    $nuevoCosto    = ($valorAnterior + $valorNuevo) / $saldoPosterior;
                }
            }

            // Actualizar o insertar existencias
            if ($existenciaId) {
                $this->db->getConnection()->prepare(
                    "UPDATE existencias SET cantidad = ?, costo_promedio = ? WHERE id = ?"
                )->execute([$saldoPosterior, $nuevoCosto, $existenciaId]);
            } else {
                $this->db->getConnection()->prepare(
                    "INSERT INTO existencias (producto_id, variante_id, almacen_id, cantidad, costo_promedio) 
                     VALUES (?, ?, ?, ?, ?)"
                )->execute([$productoId, $varianteId, $almacenId, $saldoPosterior, $nuevoCosto]);
            }

            // Registrar movimiento en el kardex
            $stmtMov = $this->db->getConnection()->prepare(
                "INSERT INTO movimientos_inventario 
                  (tipo, producto_id, variante_id, almacen_id, lote_id, cantidad, costo_unitario, saldo_anterior, saldo_posterior, referencia_tipo, referencia_id, notas, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtMov->execute([
                $tipo,
                $productoId,
                $varianteId,
                $almacenId,
                $loteId,
                $cantidad,
                $costoUnitario,
                $saldoAnterior,
                $saldoPosterior,
                $referenciaTipo,
                $referenciaId,
                $notas ?: null,
                $usuarioId
            ]);
            $movId = (int)$this->db->lastInsertId();

            if ($ownsTransaction) {
                $this->db->commit();
            }

            return $movId;
        } catch (Exception $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Verifica en la tabla configuracion si se permite stock negativo.
     */
    public function permiteStockNegativo(): bool {
        $row = $this->db->fetch("SELECT valor FROM configuracion WHERE clave = 'stock_negativo' LIMIT 1");
        return $row && (int)$row['valor'] === 1;
    }
}

