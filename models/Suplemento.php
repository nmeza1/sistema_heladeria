<?php
class Suplemento {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query(
            "SELECT p.*, c.nombre AS categoria_nombre
             FROM productos p
             LEFT JOIN categorias c ON p.categoria_id = c.id
             WHERE p.activo = 1
             ORDER BY p.nombre"
        )->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.nombre AS categoria_nombre
             FROM productos p
             LEFT JOIN categorias c ON p.categoria_id = c.id
             WHERE p.id = ? AND p.activo = 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO productos
                (codigo, nombre, descripcion, categoria_id, proveedor_id, marca, modelo, tipo_producto,
                 precio_compra, precio_venta, stock, stock_minimo, unidad, imagen)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['codigo'],
            $data['nombre'],
            $data['descripcion'],
            $data['categoria_id'],
            $data['proveedor_id'],
            $data['marca'] ?? null,
            $data['modelo'] ?? null,
            $data['tipo_producto'] ?? null,
            $data['precio_compra'],
            $data['precio_venta'],
            $data['stock'],
            $data['stock_minimo'],
            $data['unidad'],
            $data['imagen'] ?? null,
        ]);
        return $this->pdo->lastInsertId();
    }

    public function update($data) {
        if (isset($data['imagen'])) {
            $sql = "UPDATE productos
                    SET codigo=?, nombre=?, descripcion=?, categoria_id=?, proveedor_id=?,
                        marca=?, modelo=?, tipo_producto=?, precio_compra=?, precio_venta=?,
                        stock=?, stock_minimo=?, unidad=?, imagen=?
                    WHERE id=?";
            $params = [
                $data['codigo'], $data['nombre'], $data['descripcion'], $data['categoria_id'],
                $data['proveedor_id'], $data['marca'], $data['modelo'], $data['tipo_producto'],
                $data['precio_compra'], $data['precio_venta'], $data['stock'], $data['stock_minimo'],
                $data['unidad'], $data['imagen'], $data['id']
            ];
        } else {
            $sql = "UPDATE productos
                    SET codigo=?, nombre=?, descripcion=?, categoria_id=?, proveedor_id=?,
                        marca=?, modelo=?, tipo_producto=?, precio_compra=?, precio_venta=?,
                        stock=?, stock_minimo=?, unidad=?
                    WHERE id=?";
            $params = [
                $data['codigo'], $data['nombre'], $data['descripcion'], $data['categoria_id'],
                $data['proveedor_id'], $data['marca'], $data['modelo'], $data['tipo_producto'],
                $data['precio_compra'], $data['precio_venta'], $data['stock'], $data['stock_minimo'],
                $data['unidad'], $data['id']
            ];
        }

        $this->pdo->prepare($sql)->execute($params);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("UPDATE productos SET activo = 0 WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function buscar($termino) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM productos
             WHERE (nombre LIKE ? OR codigo LIKE ?) AND activo = 1
             LIMIT 20"
        );
        $stmt->execute(["%$termino%", "%$termino%"]);
        return $stmt->fetchAll();
    }
}
