<?php
class Consulta {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($desde = null, $hasta = null) {
        $sql = "SELECT e.*, p.nombre AS paciente_nombre, o.nombre AS optometrista_nombre
                FROM examenes e
                LEFT JOIN pacientes p ON e.paciente_id = p.id
                LEFT JOIN optometristas o ON e.optometrista_id = o.id";
        $params = [];

        if ($desde && $hasta) {
            $sql .= " WHERE DATE(e.created_at) BETWEEN ? AND ?";
            $params = [$desde, $hasta];
        } elseif ($desde) {
            $sql .= " WHERE DATE(e.created_at) >= ?";
            $params = [$desde];
        } elseif ($hasta) {
            $sql .= " WHERE DATE(e.created_at) <= ?";
            $params = [$hasta];
        }

        $sql .= " ORDER BY e.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare(
            "SELECT e.*, p.nombre AS paciente_nombre, o.nombre AS optometrista_nombre
             FROM examenes e
             LEFT JOIN pacientes p ON e.paciente_id = p.id
             LEFT JOIN optometristas o ON e.optometrista_id = o.id
             WHERE e.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getUltimoComprobante() {
        $series = $this->pdo->query(
            "SELECT clave, valor FROM configuracion WHERE clave IN ('serie_examen_visual','numero_correlativo')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $prefijo = explode('-', $series['serie_examen_visual'] ?? 'EXM')[0];
        $cfgNum = (int) ($series['numero_correlativo'] ?? 1);

        $stmt = $this->pdo->prepare(
            "SELECT numero_comprobante FROM examenes WHERE numero_comprobante LIKE ? ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(["{$prefijo}-%"]);
        $ultimo = $stmt->fetch();
        $num = $ultimo ? max($cfgNum, (int)end(explode('-', $ultimo['numero_comprobante'])) + 1) : $cfgNum;

        return $prefijo . '-' . str_pad($num, 8, '0', STR_PAD_LEFT);
    }

    public function update($id, $data) {
        $sql = "UPDATE examenes
                SET optometrista_id = ?, fecha_examen = ?, motivo = ?, resultado = ?, receta_optica = ?
                WHERE id = ? AND estado = 'Completada'";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['optometrista_id'] ?? null,
            $data['fecha_examen'],
            $data['motivo'] ?? null,
            $data['resultado'] ?? null,
            $data['receta_optica'] ?? null,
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
                "INSERT INTO examenes
                 (numero_comprobante, paciente_id, optometrista_id, fecha_examen, motivo, resultado,
                  receta_optica, precio, descuento, total, tipo_pago, monto_recibido, vuelto, caja_id,
                  estado, usuario_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Completada', ?)"
            );
            $stmt->execute([
                $data['numero_comprobante'],
                $data['paciente_id'] ?? null,
                $data['optometrista_id'] ?? null,
                $data['fecha_examen'],
                $data['motivo'] ?? null,
                $data['resultado'] ?? null,
                $data['receta_optica'] ?? null,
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
                    "UPDATE caja SET total_examenes_visuales = total_examenes_visuales + ?, updated_at = NOW() WHERE id = ?"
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
            $examen = $this->getById($id);
            if (!$examen || $examen['estado'] !== 'Completada') {
                throw new \Exception('Examen visual no encontrado o ya anulado');
            }

            $this->pdo->prepare("UPDATE examenes SET estado = 'Anulada' WHERE id = ?")->execute([$id]);

            $caja = $this->getCajaAbierta();
            if ($caja && $examen['caja_id']) {
                $this->pdo->prepare(
                    "UPDATE caja SET total_examenes_visuales = GREATEST(total_examenes_visuales - ?, 0), updated_at = NOW() WHERE id = ?"
                )->execute([$examen['total'], $caja['id']]);
            }

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
