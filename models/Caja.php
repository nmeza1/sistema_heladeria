<?php
class Caja {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAbierta() {
        $stmt = $this->pdo->query("SELECT * FROM Caja WHERE estado = 'Abierta' ORDER BY id DESC LIMIT 1");
        return $stmt->fetch();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT c.*, u.nombre AS usuario_nombre FROM Caja c LEFT JOIN Usuarios u ON c.usuario_id = u.id WHERE c.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getHistorial($limite = 20) {
        return $this->pdo->query(
            "SELECT c.*, u.nombre AS usuario_nombre
             FROM Caja c
             LEFT JOIN Usuarios u ON c.usuario_id = u.id
             ORDER BY c.id DESC LIMIT $limite"
        )->fetchAll();
    }

    public function getHistorialPaginated($limit, $offset) {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, u.nombre AS usuario_nombre
             FROM Caja c
             LEFT JOIN Usuarios u ON c.usuario_id = u.id
             ORDER BY c.id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    public function countHistorial() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM Caja")->fetchColumn();
    }

    public function abrir($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Caja (sucursal_id, usuario_id, monto_inicial, monto_efectivo, monto_yape, monto_plin, monto_tarjeta, estado, observaciones)
             VALUES (1, ?, ?, ?, ?, ?, ?, 'Abierta', ?)"
        );
        return $stmt->execute([
            $data['usuario_id'],
            $data['monto_inicial'],
            $data['monto_efectivo'] ?? 0,
            $data['monto_yape'] ?? 0,
            $data['monto_plin'] ?? 0,
            $data['monto_tarjeta'] ?? 0,
            $data['observaciones'] ?? null,
        ]);
    }

    public function cerrar($id, $monto_final) {
        $stmt = $this->pdo->prepare(
            "UPDATE Caja SET estado = 'Cerrada', monto_final = ?, fecha_cierre = NOW() WHERE id = ? AND estado = 'Abierta'"
        );
        return $stmt->execute([$monto_final, $id]);
    }

    public function getEgresos($caja_id) {
        $stmt = $this->pdo->prepare(
            "SELECT e.*, u.nombre AS usuario_nombre
             FROM caja_egresos e
             LEFT JOIN Usuarios u ON e.usuario_id = u.id
             WHERE e.caja_id = ?
             ORDER BY e.id DESC"
        );
        $stmt->execute([$caja_id]);
        return $stmt->fetchAll();
    }

    public function getVentasPorTipoPago($caja_id) {
        $stmt = $this->pdo->prepare(
            "SELECT MetodoPago as tipo_pago, COUNT(*) as cantidad, COALESCE(SUM(TotalGeneral), 0) as total
             FROM Ventas WHERE CajaId = ? AND Estado = 'Completada'
             GROUP BY MetodoPago ORDER BY total DESC"
        );
        $stmt->execute([$caja_id]);
        return $stmt->fetchAll();
    }

    public function addEgreso($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO caja_egresos (caja_id, usuario_id, concepto, monto, tipo) VALUES (?, ?, ?, ?, ?)"
        );
        $result = $stmt->execute([
            $data['caja_id'],
            $data['usuario_id'],
            $data['concepto'],
            $data['monto'],
            $data['tipo'] ?? 'Egreso'
        ]);
        if ($result) {
            $this->pdo->prepare(
                "UPDATE Caja SET total_egresos = total_egresos + ? WHERE id = ?"
            )->execute([$data['monto'], $data['caja_id']]);
        }
        return $result;
    }
}
