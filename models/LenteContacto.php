<?php
class LenteContacto {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query(
            "SELECT l.*, p.empresa AS proveedor_nombre
             FROM lentes_contacto l
             LEFT JOIN proveedores p ON l.proveedor_id = p.id
             WHERE l.activo = 1 ORDER BY l.nombre"
        )->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare(
            "SELECT l.*, p.empresa AS proveedor_nombre
             FROM lentes_contacto l
             LEFT JOIN proveedores p ON l.proveedor_id = p.id
             WHERE l.id = ? AND l.activo = 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function search($term) {
        $stmt = $this->pdo->prepare(
            "SELECT l.*, p.empresa AS proveedor_nombre
             FROM lentes_contacto l
             LEFT JOIN proveedores p ON l.proveedor_id = p.id
             WHERE (l.nombre LIKE ? OR l.codigo LIKE ? OR l.marca LIKE ?) AND l.activo = 1
             ORDER BY l.nombre LIMIT 20"
        );
        $stmt->execute(["%$term%", "%$term%", "%$term%"]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO lentes_contacto (codigo, nombre, marca, material, tipo_lente,
             graduacion_od, graduacion_oi, curva_base, diametro, cilindro_od, cilindro_oi,
             eje_od, eje_oi, adicion_od, adicion_oi, color,
             precio_compra, precio_venta, stock, stock_minimo, proveedor_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['codigo'] ?? null,
            $data['nombre'],
            $data['marca'] ?? null,
            $data['material'] ?? 'Hidrogel',
            $data['tipo_lente'] ?? 'Desechable Mensual',
            $data['graduacion_od'] ?? null,
            $data['graduacion_oi'] ?? null,
            $data['curva_base'] ?? null,
            $data['diametro'] ?? null,
            $data['cilindro_od'] ?? null,
            $data['cilindro_oi'] ?? null,
            $data['eje_od'] ?? null,
            $data['eje_oi'] ?? null,
            $data['adicion_od'] ?? null,
            $data['adicion_oi'] ?? null,
            $data['color'] ?? null,
            $data['precio_compra'] ?? 0,
            $data['precio_venta'] ?? 0,
            $data['stock'] ?? 0,
            $data['stock_minimo'] ?? 5,
            $data['proveedor_id'] ?? null,
        ]);
        return $this->pdo->lastInsertId();
    }

    public function update($data) {
        $stmt = $this->pdo->prepare(
            "UPDATE lentes_contacto SET codigo=?, nombre=?, marca=?, material=?, tipo_lente=?,
             graduacion_od=?, graduacion_oi=?, curva_base=?, diametro=?, cilindro_od=?, cilindro_oi=?,
             eje_od=?, eje_oi=?, adicion_od=?, adicion_oi=?, color=?,
             precio_compra=?, precio_venta=?, stock=?, stock_minimo=?, proveedor_id=? WHERE id=?"
        );
        return $stmt->execute([
            $data['codigo'] ?? null,
            $data['nombre'],
            $data['marca'] ?? null,
            $data['material'] ?? 'Hidrogel',
            $data['tipo_lente'] ?? 'Desechable Mensual',
            $data['graduacion_od'] ?? null,
            $data['graduacion_oi'] ?? null,
            $data['curva_base'] ?? null,
            $data['diametro'] ?? null,
            $data['cilindro_od'] ?? null,
            $data['cilindro_oi'] ?? null,
            $data['eje_od'] ?? null,
            $data['eje_oi'] ?? null,
            $data['adicion_od'] ?? null,
            $data['adicion_oi'] ?? null,
            $data['color'] ?? null,
            $data['precio_compra'] ?? 0,
            $data['precio_venta'] ?? 0,
            $data['stock'] ?? 0,
            $data['stock_minimo'] ?? 5,
            $data['proveedor_id'] ?? null,
            $data['id'],
        ]);
    }

    public function delete($id) {
        return $this->pdo->prepare("UPDATE lentes_contacto SET activo = 0 WHERE id = ?")->execute([$id]);
    }

    public function getLowStock() {
        return $this->pdo->query(
            "SELECT * FROM lentes_contacto WHERE stock <= stock_minimo AND activo = 1 ORDER BY stock ASC"
        )->fetchAll();
    }

    public function updateStock($id, $cantidad) {
        return $this->pdo->prepare("UPDATE lentes_contacto SET stock = stock + ? WHERE id = ?")
            ->execute([$cantidad, $id]);
    }
}
