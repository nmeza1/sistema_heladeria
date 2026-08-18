<?php
class Examen {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($fecha_desde = '', $fecha_hasta = '') {
        $sql = "SELECT e.*, p.nombre AS paciente_nombre, o.nombre AS optometrista_nombre 
                FROM examenes e 
                LEFT JOIN pacientes p ON e.paciente_id = p.id
                LEFT JOIN optometristas o ON e.optometrista_id = o.id";
        $params = [];
        if ($fecha_desde && $fecha_hasta) {
            $sql .= " WHERE DATE(e.fecha_examen) BETWEEN ? AND ?";
            $params = [$fecha_desde, $fecha_hasta];
        } elseif ($fecha_desde) {
            $sql .= " WHERE DATE(e.fecha_examen) >= ?";
            $params = [$fecha_desde];
        } elseif ($fecha_hasta) {
            $sql .= " WHERE DATE(e.fecha_examen) <= ?";
            $params = [$fecha_hasta];
        }
        $sql .= " ORDER BY e.fecha_examen DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare(
            "SELECT e.*, p.nombre AS paciente_nombre, p.tipo_documento, p.numero_documento, 
                    p.telefono AS paciente_telefono, p.email AS paciente_email,
                    o.nombre AS optometrista_nombre, o.numero_colegiatura
             FROM examenes e 
             LEFT JOIN pacientes p ON e.paciente_id = p.id
             LEFT JOIN optometristas o ON e.optometrista_id = o.id
             WHERE e.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getProximoNumero() {
        $config = $this->pdo->query(
            "SELECT clave, valor FROM configuracion WHERE clave IN ('serie_examen', 'numero_correlativo')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $prefijo = $config['serie_examen'] ?? 'EXM';
        $cfgNum = (int)($config['numero_correlativo'] ?? 1);
        $stmt = $this->pdo->prepare(
            "SELECT numero_comprobante FROM examenes WHERE numero_comprobante LIKE ? ORDER BY id DESC LIMIT 1"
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

    public function create($data) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO examenes (
                    numero_comprobante, paciente_id, optometrista_id, fecha_examen, motivo, diagnostico,
                    od_esfera, od_cilindro, od_eje, od_adicion, od_av_sc, od_av_cc,
                    oi_esfera, oi_cilindro, oi_eje, oi_adicion, oi_av_sc, oi_av_cc,
                    dp_mm, armazon_recomendado, tratamiento_recomendado, observaciones, receta,
                    precio, descuento, total, tipo_pago, monto_recibido, vuelto, caja_id, estado, usuario_id
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?, ?
                )"
            );
            $stmt->execute([
                $data['numero_comprobante'],
                $data['paciente_id'],
                $data['optometrista_id'] ?? null,
                $data['fecha_examen'],
                $data['motivo'] ?? null,
                $data['diagnostico'] ?? null,
                $data['od_esfera'] ?? null,
                $data['od_cilindro'] ?? null,
                $data['od_eje'] ?? null,
                $data['od_adicion'] ?? null,
                $data['od_av_sc'] ?? null,
                $data['od_av_cc'] ?? null,
                $data['oi_esfera'] ?? null,
                $data['oi_cilindro'] ?? null,
                $data['oi_eje'] ?? null,
                $data['oi_adicion'] ?? null,
                $data['oi_av_sc'] ?? null,
                $data['oi_av_cc'] ?? null,
                $data['dp_mm'] ?? null,
                $data['armazon_recomendado'] ?? null,
                $data['tratamiento_recomendado'] ?? null,
                $data['observaciones'] ?? null,
                $data['receta'] ?? null,
                $data['precio'],
                $data['descuento'] ?? 0,
                $data['total'],
                $data['tipo_pago'],
                $data['monto_recibido'],
                $data['vuelto'],
                $data['caja_id'] ?? null,
                'Completada',
                $data['usuario_id'],
            ]);
            $id = $this->pdo->lastInsertId();

            if (!empty($data['caja_id'])) {
                $this->pdo->prepare(
                    "UPDATE caja SET total_examenes = total_examenes + ?, updated_at = NOW() WHERE id = ?"
                )->execute([$data['total'], $data['caja_id']]);
            }

            $this->pdo->commit();
            return $id;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update($id, $data) {
        $sql = "UPDATE examenes SET 
                paciente_id=?, optometrista_id=?, fecha_examen=?, motivo=?, diagnostico=?,
                od_esfera=?, od_cilindro=?, od_eje=?, od_adicion=?, od_av_sc=?, od_av_cc=?,
                oi_esfera=?, oi_cilindro=?, oi_eje=?, oi_adicion=?, oi_av_sc=?, oi_av_cc=?,
                dp_mm=?, armazon_recomendado=?, tratamiento_recomendado=?, observaciones=?, receta=?,
                precio=?, descuento=?, total=?, tipo_pago=?, monto_recibido=?, vuelto=?
                WHERE id=? AND estado='Completada'";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['paciente_id'],
            $data['optometrista_id'] ?? null,
            $data['fecha_examen'],
            $data['motivo'] ?? null,
            $data['diagnostico'] ?? null,
            $data['od_esfera'] ?? null,
            $data['od_cilindro'] ?? null,
            $data['od_eje'] ?? null,
            $data['od_adicion'] ?? null,
            $data['od_av_sc'] ?? null,
            $data['od_av_cc'] ?? null,
            $data['oi_esfera'] ?? null,
            $data['oi_cilindro'] ?? null,
            $data['oi_eje'] ?? null,
            $data['oi_adicion'] ?? null,
            $data['oi_av_sc'] ?? null,
            $data['oi_av_cc'] ?? null,
            $data['dp_mm'] ?? null,
            $data['armazon_recomendado'] ?? null,
            $data['tratamiento_recomendado'] ?? null,
            $data['observaciones'] ?? null,
            $data['receta'] ?? null,
            $data['precio'],
            $data['descuento'] ?? 0,
            $data['total'],
            $data['tipo_pago'],
            $data['monto_recibido'],
            $data['vuelto'],
            $id
        ]);
    }

    public function delete($id) {
        $this->pdo->beginTransaction();
        try {
            $examen = $this->getById($id);
            if (!$examen || $examen['estado'] !== 'Completada') {
                throw new \Exception('Examen no encontrado o ya anulado');
            }
            $this->pdo->prepare("UPDATE examenes SET estado = 'Anulada' WHERE id = ?")->execute([$id]);

            if ($examen['caja_id']) {
                $this->pdo->prepare(
                    "UPDATE caja SET total_examenes = GREATEST(total_examenes - ?, 0), updated_at = NOW() WHERE id = ?"
                )->execute([$examen['total'], $examen['caja_id']]);
            }

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getByPaciente($paciente_id) {
        $stmt = $this->pdo->prepare(
            "SELECT e.*, o.nombre AS optometrista_nombre 
             FROM examenes e 
             LEFT JOIN optometristas o ON e.optometrista_id = o.id 
             WHERE e.paciente_id = ? 
             ORDER BY e.fecha_examen DESC"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }
}
