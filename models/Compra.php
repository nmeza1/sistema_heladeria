<?php
class Compra {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query(
            "SELECT c.*, p.empresa AS proveedor_nombre, u.nombre AS usuario_nombre
             FROM compras c
             LEFT JOIN proveedores p ON c.proveedor_id = p.id
             LEFT JOIN usuarios u ON c.usuario_id = u.id
             ORDER BY c.created_at DESC"
        )->fetchAll();
    }

    public function getPaginated($limit, $offset) {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, p.empresa AS proveedor_nombre, u.nombre AS usuario_nombre
             FROM compras c
             LEFT JOIN proveedores p ON c.proveedor_id = p.id
             LEFT JOIN usuarios u ON c.usuario_id = u.id
             ORDER BY c.created_at DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    public function countAll() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM compras")->fetchColumn();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM compras WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getDetalles($compraId) {
        $stmt = $this->pdo->prepare(
            "SELECT dc.*, s.nombre AS producto_nombre, s.codigo
             FROM detalle_compras dc
             LEFT JOIN productos s ON dc.producto_id = s.id
             WHERE dc.compra_id = ?
             ORDER BY dc.id ASC"
        );
        $stmt->execute([$compraId]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $sql = "INSERT INTO compras (numero_orden, proveedor_id, usuario_id, subtotal, igv, total, estado, fecha_esperada, observaciones)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['numero_orden'],
            $data['proveedor_id'],
            $data['usuario_id'],
            $data['subtotal'],
            $data['igv'],
            $data['total'],
            $data['estado'] ?? 'Pendiente',
            $data['fecha_esperada'] ?? null,
            $data['observaciones'] ?? null,
        ]);
    }

    public function update($data) {
        $sql = "UPDATE compras SET numero_orden = ?, proveedor_id = ?, estado = ?, fecha_esperada = ?, observaciones = ? WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['numero_orden'],
            $data['proveedor_id'],
            $data['estado'],
            $data['fecha_esperada'] ?? null,
            $data['observaciones'] ?? null,
            $data['id'],
        ]);
    }

    public function delete($id) {
        $this->pdo->prepare("DELETE FROM detalle_compras WHERE compra_id = ?")->execute([$id]);
        $stmt = $this->pdo->prepare("DELETE FROM compras WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
