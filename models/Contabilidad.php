<?php
require_once __DIR__ . '/../config/database.php';

class Contabilidad {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Plan de cuentas
    public function planCuentas() {
        return $this->pdo->query("SELECT * FROM plan_cuentas ORDER BY codigo")->fetchAll();
    }

    public function cuentaPorId($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM plan_cuentas WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function crearCuenta($data) {
        $stmt = $this->pdo->prepare("INSERT INTO plan_cuentas (codigo, nombre, tipo, nivel, padre_id, acepta_movimiento) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$data['codigo'], $data['nombre'], $data['tipo'], $data['nivel'], $data['padre_id'] ?: null, $data['acepta_movimiento'] ?? 1]);
        return $this->pdo->lastInsertId();
    }

    // Asientos (Libro Diario)
    public function libroDiario($fecha_desde = null, $fecha_hasta = null, $sucursal_id = null) {
        $sql = "SELECT a.*, u.nombre AS usuario_nombre, s.nombre AS sucursal_nombre
                FROM asientos_contables a
                LEFT JOIN usuarios u ON a.usuario_id = u.id
                LEFT JOIN sucursales s ON a.sucursal_id = s.id
                WHERE 1=1";
        $params = [];
        if ($fecha_desde) { $sql .= " AND a.fecha >= ?"; $params[] = $fecha_desde; }
        if ($fecha_hasta) { $sql .= " AND a.fecha <= ?"; $params[] = $fecha_hasta; }
        if ($sucursal_id) { $sql .= " AND a.sucursal_id = ?"; $params[] = $sucursal_id; }
        $sql .= " ORDER BY a.fecha DESC, a.numero_asiento DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function detalleAsiento($asiento_id) {
        $stmt = $this->pdo->prepare(
            "SELECT ad.*, pc.codigo AS cuenta_codigo, pc.nombre AS cuenta_nombre
             FROM asiento_detalles ad
             JOIN plan_cuentas pc ON ad.cuenta_id = pc.id
             WHERE ad.asiento_id = ?
             ORDER BY pc.codigo"
        );
        $stmt->execute([$asiento_id]);
        return $stmt->fetchAll();
    }

    public function asientoPorId($id) {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.nombre AS usuario_nombre, s.nombre AS sucursal_nombre
             FROM asientos_contables a
             LEFT JOIN usuarios u ON a.usuario_id = u.id
             LEFT JOIN sucursales s ON a.sucursal_id = s.id
             WHERE a.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function crearAsiento($data, $detalles) {
        $this->pdo->beginTransaction();
        try {
            $num = $this->generarNumero();
            $stmt = $this->pdo->prepare(
                "INSERT INTO asientos_contables (numero_asiento, fecha, glosa, origen, referencia_id, referencia_tipo, usuario_id, sucursal_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$num, $data['fecha'], $data['glosa'], $data['origen'] ?? 'Manual', $data['referencia_id'] ?? null, $data['referencia_tipo'] ?? null, $data['usuario_id'], $data['sucursal_id'] ?? 1]);
            $asiento_id = $this->pdo->lastInsertId();

            $stmtDet = $this->pdo->prepare("INSERT INTO asiento_detalles (asiento_id, cuenta_id, debe, haber, referencia) VALUES (?, ?, ?, ?, ?)");
            foreach ($detalles as $d) {
                $stmtDet->execute([$asiento_id, $d['cuenta_id'], $d['debe'] ?? 0, $d['haber'] ?? 0, $d['referencia'] ?? null]);
            }
            $this->pdo->commit();
            return $asiento_id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function generarNumero() {
        $stmt = $this->pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS prox FROM asientos_contables");
        $row = $stmt->fetch();
        return 'AS-' . str_pad($row['prox'], 6, '0', STR_PAD_LEFT);
    }

    // ===== BALANCE =====
    public function balanceGeneral($fecha_corte = null) {
        $fecha = $fecha_corte ?? date('Y-m-d');
        $saldos = $this->pdo->query(
            "SELECT pc.id, pc.codigo, pc.nombre, pc.tipo, pc.nivel, pc.padre_id,
                    COALESCE(SUM(ad.debe), 0) AS total_debe, COALESCE(SUM(ad.haber), 0) AS total_haber
             FROM plan_cuentas pc
             LEFT JOIN asiento_detalles ad ON pc.id = ad.cuenta_id
             LEFT JOIN asientos_contables a ON ad.asiento_id = a.id AND a.fecha <= '$fecha'
             WHERE pc.activo = 1
             GROUP BY pc.id ORDER BY pc.codigo"
        )->fetchAll();

        $cuentas = [];
        foreach ($saldos as $c) {
            $saldo = 0;
            if (in_array($c['tipo'], ['Activo', 'Gasto'])) {
                $saldo = $c['total_debe'] - $c['total_haber'];
            } else {
                $saldo = $c['total_haber'] - $c['total_debe'];
            }
            $c['saldo'] = $saldo;
            $cuentas[] = $c;
        }
        return $cuentas;
    }

    // ===== LIBRO COMPRAS =====
    public function libroCompras($desde, $hasta, $sucursal_id = null) {
        $sql = "SELECT c.*, p.nombre AS proveedor_nombre, s.nombre AS sucursal_nombre
                FROM compras c
                LEFT JOIN proveedores p ON c.proveedor_id = p.id
                LEFT JOIN sucursales s ON c.sucursal_id = s.id
                WHERE DATE(c.fecha_compra) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($sucursal_id) { $sql .= " AND c.sucursal_id = ?"; $params[] = $sucursal_id; }
        $sql .= " ORDER BY c.fecha_compra DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ===== LIBRO VENTAS =====
    public function libroVentas($desde, $hasta, $sucursal_id = null) {
        $sql = "SELECT v.*, p.nombre AS paciente_nombre, s.nombre AS sucursal_nombre
                FROM ventas v
                LEFT JOIN pacientes p ON v.paciente_id = p.id
                LEFT JOIN sucursales s ON v.sucursal_id = s.id
                WHERE DATE(v.created_at) BETWEEN ? AND ? AND v.estado = 'Completada'";
        $params = [$desde, $hasta];
        if ($sucursal_id) { $sql .= " AND v.sucursal_id = ?"; $params[] = $sucursal_id; }
        $sql .= " ORDER BY v.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ===== LIBRO DIARIO DETALLADO =====
    public function libroDiarioDetallado($desde, $hasta, $sucursal_id = null) {
        $sql = "SELECT a.fecha, a.numero_asiento, a.glosa, pc.codigo AS cuenta_codigo,
                       pc.nombre AS cuenta_nombre, ad.debe, ad.haber, ad.referencia,
                       u.nombre AS usuario_nombre, s.nombre AS sucursal_nombre
                FROM asientos_contables a
                JOIN asiento_detalles ad ON a.id = ad.asiento_id
                JOIN plan_cuentas pc ON ad.cuenta_id = pc.id
                LEFT JOIN usuarios u ON a.usuario_id = u.id
                LEFT JOIN sucursales s ON a.sucursal_id = s.id
                WHERE a.fecha BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($sucursal_id) { $sql .= " AND a.sucursal_id = ?"; $params[] = $sucursal_id; }
        $sql .= " ORDER BY a.fecha, a.numero_asiento, pc.codigo";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
