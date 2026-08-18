<?php
class Cirugia {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($desde = null, $hasta = null) {
        $sql = "SELECT c.*, p.nombre AS paciente_nombre, m.nombre AS optometrista_nombre 
                FROM ordenes c 
                LEFT JOIN pacientes p ON c.paciente_id = p.id
                LEFT JOIN optometristas m ON c.optometrista_id = m.id";
        $params = [];
        if ($desde && $hasta) {
            $sql .= " WHERE DATE(c.created_at) BETWEEN ? AND ?";
            $params = [$desde, $hasta];
        } elseif ($desde) {
            $sql .= " WHERE DATE(c.created_at) >= ?";
            $params = [$desde];
        } elseif ($hasta) {
            $sql .= " WHERE DATE(c.created_at) <= ?";
            $params = [$hasta];
        }
        $sql .= " ORDER BY c.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM ordenes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getUltimoComprobante() {
        $series = $this->pdo->query(
            "SELECT clave, valor FROM configuracion WHERE clave IN ('serie_orden','numero_correlativo')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $prefijo = $series['serie_orden'] ?? 'CRG';
        $cfgNum = (int) ($series['numero_correlativo'] ?? 1);
        $stmt = $this->pdo->prepare(
            "SELECT numero_comprobante FROM ordenes WHERE numero_comprobante LIKE ? ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(["{$prefijo}-%"]);
        $ultimo = $stmt->fetch();
        if ($ultimo) {
            $parts = explode('-', $ultimo['numero_comprobante']);
            $num = max($cfgNum, (int)end($parts) + 1);
        } else {
            $num = $cfgNum;
        }
        return $prefijo . "-" . str_pad($num, 8, "0", STR_PAD_LEFT);
    }

    public function update($id, $data) {
        $sql = "UPDATE ordenes SET optometrista_id = ?, fecha_orden = ?, nombre_orden = ?, descripcion = ?, notas_preoperatorias = ?, notas_postoperatorias = ? WHERE id = ? AND estado = 'Completada'";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['optometrista_id'] ?? null,
            $data['fecha_orden'],
            $data['nombre_orden'],
            $data['descripcion'] ?? null,
            $data['notas_preoperatorias'] ?? null,
            $data['notas_postoperatorias'] ?? null,
            $id
        ]);
    }

    public function getCajaAbierta() {
        $stmt = $this->pdo->query("SELECT * FROM caja WHERE estado = 'Abierta' ORDER BY id DESC LIMIT 1");
        return $stmt->fetch();
    }

    public function crear($data) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO ordenes (numero_comprobante, paciente_id, optometrista_id, fecha_orden, nombre_orden, descripcion, notas_preoperatorias, notas_postoperatorias, precio, descuento, total, tipo_pago, monto_recibido, vuelto, caja_id, estado, usuario_id) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Completada', ?)"
            );
            $stmt->execute([
                $data['numero_comprobante'],
                $data['paciente_id'] ?? null,
                $data['optometrista_id'] ?? null,
                $data['fecha_orden'],
                $data['nombre_orden'],
                $data['descripcion'] ?? null,
                $data['notas_preoperatorias'] ?? null,
                $data['notas_postoperatorias'] ?? null,
                $data['precio'],
                $data['descuento'] ?? 0,
                $data['total'],
                $data['tipo_pago'],
                $data['monto_recibido'],
                $data['vuelto'],
                $data['caja_id'] ?? null,
                $data['usuario_id'],
            ]);
            $id = $this->pdo->lastInsertId();

            $caja = $data['caja_id'] ? $this->getCajaAbierta() : null;
            if ($caja) {
                $this->pdo->prepare(
                    "UPDATE caja SET total_ordenes = total_ordenes + ?, updated_at = NOW() WHERE id = ?"
                )->execute([$data['total'], $caja['id']]);
            }

            $this->pdo->commit();
            return $id;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function anular($id) {
        $this->pdo->beginTransaction();
        try {
            $orden = $this->getById($id);
            if (!$orden || $orden['estado'] !== 'Completada') {
                throw new \Exception('Orden de trabajo no encontrada o ya anulada');
            }
            $this->pdo->prepare("UPDATE ordenes SET estado = 'Anulada' WHERE id = ?")->execute([$id]);

            $caja = $this->getCajaAbierta();
            if ($caja && $orden['caja_id']) {
                $this->pdo->prepare(
                    "UPDATE caja SET total_ordenes = GREATEST(total_ordenes - ?, 0), updated_at = NOW() WHERE id = ?"
                )->execute([$orden['total'], $caja['id']]);
            }

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
