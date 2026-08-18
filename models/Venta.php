<?php
class Venta {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getProductosActivos() {
        $stmt = $this->pdo->query(
            "SELECT p.ID_Producto as id, p.Nombre as nombre, p.Precio as precio_venta,
                    p.ID_Socio as id_socio, p.ControlaStock as controla_stock,
                    p.StockActual as stock, p.Imagen as imagen, s.NombreSocio as socio_nombre,
                    p.ID_Categoria as id_categoria, c.NombreCategoria as categoria_nombre,
                    p.Codigo as codigo
             FROM Productos p
             JOIN Socios s ON p.ID_Socio = s.ID_Socio
             LEFT JOIN Categorias c ON p.ID_Categoria = c.ID_Categoria
             WHERE p.Activo = 1
             ORDER BY s.NombreSocio, p.Nombre"
        );
        return $stmt->fetchAll();
    }

    public function getCajaAbierta() {
        $stmt = $this->pdo->query("SELECT * FROM Caja WHERE Estado = 'Abierta' ORDER BY id DESC LIMIT 1");
        return $stmt->fetch();
    }

    public function crear($data, $detalles) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO Ventas (TotalGeneral, MetodoPago, TipoComprobante, SerieComprobante, NumeroComprobante, UsuarioVendedor, Estado)
                 VALUES (?, ?, ?, ?, ?, ?, 'Completada')"
            );
            $stmt->execute([
                $data['total'],
                $data['tipo_pago'] ?? 'Efectivo',
                $data['tipo_comprobante'] ?? 'ticket',
                $data['serie_comprobante'] ?? '',
                $data['numero_comprobante'] ?? '',
                $data['usuario_id'] ?? 'vendedora'
            ]);
            $ventaId = $this->pdo->lastInsertId();

            // Incrementar correlativo dentro de la transaccion
            if (!empty($data['corr_key']) && isset($data['corr_val'])) {
                $this->pdo->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?")
                    ->execute([$data['corr_val'] + 1, $data['corr_key']]);
            }

            $stmtDet = $this->pdo->prepare(
                "INSERT INTO DetalleVenta (ID_Venta, ID_Producto, Cantidad, PrecioVendido, ID_Socio)
                 VALUES (?, ?, ?, ?, ?)"
            );

            foreach ($detalles as $d) {
                $prod = $this->pdo->prepare("SELECT ID_Socio, ControlaStock, StockActual FROM Productos WHERE ID_Producto = ?");
                $prod->execute([$d['producto_id']]);
                $producto = $prod->fetch();

                $stmtDet->execute([
                    $ventaId,
                    $d['producto_id'],
                    $d['cantidad'],
                    $d['precio_unitario'],
                    $producto['ID_Socio']
                ]);

                if ($producto['ControlaStock']) {
                    $this->pdo->prepare("UPDATE Productos SET StockActual = StockActual - ? WHERE ID_Producto = ?")
                        ->execute([$d['cantidad'], $d['producto_id']]);

                    $this->pdo->prepare("INSERT INTO inventariomovimientos (ID_Producto, Cantidad, Tipo, Nota) VALUES (?, ?, 'SALIDA', ?)")
                        ->execute([$d['producto_id'], -$d['cantidad'], "Venta #$ventaId"]);
                }
            }

            $this->pdo->commit();
            return $ventaId;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function anular($id) {
        $this->pdo->beginTransaction();
        try {
            $venta = $this->getById($id);
            if (!$venta) throw new \Exception('Venta no encontrada');

            $this->pdo->prepare("UPDATE Ventas SET Estado = 'Anulada' WHERE ID_Venta = ?")->execute([$id]);

            $detalles = $this->getDetalles($id);
            foreach ($detalles as $d) {
                $this->pdo->prepare("UPDATE Productos SET StockActual = StockActual + ? WHERE ID_Producto = ?")
                    ->execute([$d['Cantidad'], $d['ID_Producto']]);

                $this->pdo->prepare("INSERT INTO inventariomovimientos (ID_Producto, Cantidad, Tipo, Nota, StockAntes, StockDespues) VALUES (?, ?, 'DEVOLUCION', ?, ?, ?)")
                    ->execute([$d['ID_Producto'], $d['Cantidad'], "Anulacion venta #$id", 0, 0]);
            }

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM Ventas WHERE ID_Venta = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getDetalles($ventaId) {
        $stmt = $this->pdo->prepare(
            "SELECT dv.*, p.Nombre as producto_nombre
             FROM DetalleVenta dv
             JOIN Productos p ON dv.ID_Producto = p.ID_Producto
             WHERE dv.ID_Venta = ?"
        );
        $stmt->execute([$ventaId]);
        return $stmt->fetchAll();
    }

    public function getUltimoComprobante($tipo) {
        $stmt = $this->pdo->query("SELECT MAX(ID_Venta) as ultimo FROM Ventas");
        $row = $stmt->fetch();
        $num = ($row['ultimo'] ?? 0) + 1;
        return 'T-' . str_pad($num, 8, '0', STR_PAD_LEFT);
    }
}
