<?php
class Inventario {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getMovimientos($desde = null, $hasta = null, $limite = 100) {
        $sql = "SELECT m.*, s.nombre AS producto_nombre, s.codigo, u.nombre AS usuario_nombre
                FROM inventario_movimientos m
                LEFT JOIN productos s ON m.producto_id = s.id
                LEFT JOIN usuarios u ON m.usuario_id = u.id";
        $params = [];
        if ($desde && $hasta) {
            $sql .= " WHERE DATE(m.created_at) BETWEEN ? AND ?";
            $params = [$desde, $hasta];
        } elseif ($desde) {
            $sql .= " WHERE DATE(m.created_at) >= ?";
            $params = [$desde];
        } elseif ($hasta) {
            $sql .= " WHERE DATE(m.created_at) <= ?";
            $params = [$hasta];
        }
        $sql .= " ORDER BY m.created_at DESC LIMIT " . (int)$limite;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getProductos() {
        return $this->pdo->query(
            "SELECT id, codigo, nombre, stock, stock_minimo FROM productos WHERE activo = 1 ORDER BY nombre"
        )->fetchAll();
    }

    public function ajustar($data) {
        $this->pdo->beginTransaction();
        try {
            $prod = $this->pdo->prepare("SELECT stock FROM productos WHERE id = ?");
            $prod->execute([$data['producto_id']]);
            $producto = $prod->fetch();
            if (!$producto) throw new \Exception('Producto optico no encontrado');

            $stockAntes = $producto['stock'];
            $nuevoStock = $stockAntes + $data['cantidad'];
            if ($nuevoStock < 0) throw new \Exception('Stock no puede ser negativo');

            $this->pdo->prepare("UPDATE productos SET stock = ? WHERE id = ?")
                ->execute([$nuevoStock, $data['producto_id']]);

            $this->pdo->prepare(
                "INSERT INTO inventario_movimientos (producto_id, usuario_id, tipo, cantidad, stock_antes, stock_despues, motivo)
                 VALUES (?, ?, 'Ajuste', ?, ?, ?, ?)"
            )->execute([
                $data['producto_id'], $data['usuario_id'],
                $data['cantidad'], $stockAntes, $nuevoStock,
                $data['motivo'] ?? 'Ajuste manual'
            ]);

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
