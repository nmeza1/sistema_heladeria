<?php
require_once __DIR__ . '/../config/database.php';

class Precio {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Listas de precio
    public function listas() {
        return $this->pdo->query("SELECT * FROM listas_precio ORDER BY nombre")->fetchAll();
    }

    public function listaPorId($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM listas_precio WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function crearLista($data) {
        $stmt = $this->pdo->prepare("INSERT INTO listas_precio (nombre, tipo, valor_porcentaje) VALUES (?, ?, ?)");
        $stmt->execute([$data['nombre'], $data['tipo'], $data['valor_porcentaje'] ?? 0]);
        return $this->pdo->lastInsertId();
    }

    public function editarLista($id, $data) {
        $stmt = $this->pdo->prepare("UPDATE listas_precio SET nombre=?, tipo=?, valor_porcentaje=? WHERE id=?");
        $stmt->execute([$data['nombre'], $data['tipo'], $data['valor_porcentaje'] ?? 0, $id]);
    }

    public function eliminarLista($id) {
        $this->pdo->prepare("DELETE FROM listas_precio WHERE id = ?")->execute([$id]);
    }

    // Precios por producto y lista
    public function preciosPorLista($lista_id) {
        $stmt = $this->pdo->prepare(
            "SELECT pp.*, p.codigo, p.nombre AS producto_nombre, p.precio_venta AS precio_base
             FROM precios_producto pp
             JOIN productos p ON pp.producto_id = p.id
             WHERE pp.lista_id = ?
             ORDER BY p.nombre"
        );
        $stmt->execute([$lista_id]);
        return $stmt->fetchAll();
    }

    public function actualizarPrecio($lista_id, $producto_id, $precio) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO precios_producto (lista_id, producto_id, precio) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE precio = VALUES(precio), updated_at = NOW()"
        );
        $stmt->execute([$lista_id, $producto_id, $precio]);
    }

    public function precioProductoLista($producto_id, $lista_id) {
        $stmt = $this->pdo->prepare("SELECT precio FROM precios_producto WHERE producto_id = ? AND lista_id = ?");
        $stmt->execute([$producto_id, $lista_id]);
        $row = $stmt->fetch();
        return $row ? $row['precio'] : null;
    }

    // Historial de cambios
    public function historial($producto_id = null, $desde = null, $hasta = null) {
        $sql = "SELECT h.*, p.nombre AS producto_nombre, p.codigo AS producto_codigo, u.nombre AS usuario_nombre, l.nombre AS lista_nombre
                FROM historial_precios h
                JOIN productos p ON h.producto_id = p.id
                LEFT JOIN usuarios u ON h.usuario_id = u.id
                LEFT JOIN listas_precio l ON h.lista_id = l.id
                WHERE 1=1";
        $params = [];
        if ($producto_id) { $sql .= " AND h.producto_id = ?"; $params[] = $producto_id; }
        if ($desde) { $sql .= " AND DATE(h.created_at) >= ?"; $params[] = $desde; }
        if ($hasta) { $sql .= " AND DATE(h.created_at) <= ?"; $params[] = $hasta; }
        $sql .= " ORDER BY h.created_at DESC LIMIT 200";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function registrarCambio($producto_id, $precio_nuevo, $precio_anterior = 0, $lista_id = null, $tipo = 'Manual', $motivo = null) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO historial_precios (producto_id, lista_id, precio_anterior, precio_nuevo, tipo_cambio, motivo, usuario_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$producto_id, $lista_id, $precio_anterior, $precio_nuevo, $tipo, $motivo, $_SESSION['usuario_id'] ?? null]);
    }

    // Generar precios desde la lista base aplicando porcentaje
    public function generarPreciosPorcentuales($lista_id) {
        $lista = $this->listaPorId($lista_id);
        if (!$lista || $lista['tipo'] !== 'Porcentual') return false;

        $productos = $this->pdo->query("SELECT id, precio_venta FROM productos WHERE activo = 1")->fetchAll();
        $factor = 1 + ($lista['valor_porcentaje'] / 100);

        foreach ($productos as $p) {
            $nuevo_precio = round($p['precio_venta'] * $factor, 2);
            $this->actualizarPrecio($lista_id, $p['id'], $nuevo_precio);
        }
        return true;
    }

    // Obtener precio efectivo de un producto segn una lista (con fallback)
    public function precioEfectivo($producto_id, $lista_id = null) {
        if ($lista_id) {
            $precio = $this->precioProductoLista($producto_id, $lista_id);
            if ($precio) return $precio;
        }
        $stmt = $this->pdo->prepare("SELECT precio_venta FROM productos WHERE id = ?");
        $stmt->execute([$producto_id]);
        $row = $stmt->fetch();
        return $row ? $row['precio_venta'] : 0;
    }
}
