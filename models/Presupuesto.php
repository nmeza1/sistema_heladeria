<?php
require_once __DIR__ . '/../config/database.php';

class Presupuesto {
    private $pdo;

    public function __construct($pdo) { $this->pdo = $pdo; }

    public function listar($estado = null, $desde = null, $hasta = null) {
        $sql = "SELECT p.*, pa.nombre AS paciente_nombre, u.nombre AS usuario_nombre, s.nombre AS sucursal_nombre
                FROM presupuestos p
                LEFT JOIN pacientes pa ON p.paciente_id = pa.id
                LEFT JOIN usuarios u ON p.usuario_id = u.id
                LEFT JOIN sucursales s ON p.sucursal_id = s.id
                WHERE 1=1";
        $params = [];
        if ($estado && $estado !== 'todos') { $sql .= " AND p.estado = ?"; $params[] = $estado; }
        if ($desde) { $sql .= " AND p.fecha >= ?"; $params[] = $desde; }
        if ($hasta) { $sql .= " AND p.fecha <= ?"; $params[] = $hasta; }
        $sql .= " ORDER BY p.fecha DESC, p.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtener($id) {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, pa.nombre AS paciente_nombre, pa.documento AS paciente_documento,
                    pa.telefono AS paciente_telefono, pa.direccion AS paciente_direccion,
                    u.nombre AS usuario_nombre, s.nombre AS sucursal_nombre
             FROM presupuestos p
             LEFT JOIN pacientes pa ON p.paciente_id = pa.id
             LEFT JOIN usuarios u ON p.usuario_id = u.id
             LEFT JOIN sucursales s ON p.sucursal_id = s.id
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function detalle($presupuesto_id) {
        $stmt = $this->pdo->prepare(
            "SELECT d.*, pr.nombre AS producto_nombre, pr.codigo AS producto_codigo
             FROM detalle_presupuestos d
             LEFT JOIN productos pr ON d.producto_id = pr.id
             WHERE d.presupuesto_id = ? ORDER BY d.id"
        );
        $stmt->execute([$presupuesto_id]);
        return $stmt->fetchAll();
    }

    public function crear($data, $items) {
        $this->pdo->beginTransaction();
        try {
            $num = $this->generarNumero();
            $stmt = $this->pdo->prepare(
                "INSERT INTO presupuestos (numero_presupuesto, paciente_id, usuario_id, sucursal_id, fecha, fecha_validez,
                 subtotal, descuento, total, notas, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pendiente')"
            );
            $stmt->execute([
                $num, $data['paciente_id'] ?: null, $data['usuario_id'], $data['sucursal_id'] ?? 1,
                $data['fecha'], $data['fecha_validez'] ?: null,
                $data['subtotal'], $data['descuento'] ?? 0, $data['total'], $data['notas'] ?? null
            ]);
            $id = $this->pdo->lastInsertId();

            $stmtDet = $this->pdo->prepare(
                "INSERT INTO detalle_presupuestos (presupuesto_id, tipo_item, producto_id, descripcion, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            foreach ($items as $item) {
                $stmtDet->execute([
                    $id, $item['tipo_item'], $item['producto_id'] ?: null,
                    $item['descripcion'], $item['cantidad'], $item['precio_unitario'], $item['subtotal']
                ]);
            }
            $this->pdo->commit();
            return $id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function cambiarEstado($id, $estado, $venta_id = null, $orden_id = null) {
        $sql = "UPDATE presupuestos SET estado = ?";
        $params = [$estado];
        if ($venta_id) { $sql .= ", venta_id = ?"; $params[] = $venta_id; }
        if ($orden_id) { $sql .= ", orden_trabajo_id = ?"; $params[] = $orden_id; }
        $sql .= " WHERE id = ?";
        $params[] = $id;
        $this->pdo->prepare($sql)->execute($params);
    }

    private function generarNumero() {
        $stmt = $this->pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS prox FROM presupuestos");
        $row = $stmt->fetch();
        return 'COT-' . str_pad($row['prox'], 6, '0', STR_PAD_LEFT);
    }

    // Vencer presupuestos expirados
    public function vencidos() {
        $this->pdo->query(
            "UPDATE presupuestos SET estado = 'Vencido'
             WHERE estado = 'Pendiente' AND fecha_validez IS NOT NULL AND fecha_validez < CURDATE()"
        );
    }
}
