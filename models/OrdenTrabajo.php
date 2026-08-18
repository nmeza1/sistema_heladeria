<?php
class OrdenTrabajo {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($estado = '', $fecha_desde = '', $fecha_hasta = '') {
        $sql = "SELECT o.*, p.nombre AS paciente_nombre, opt.nombre AS optometrista_nombre,
                       pr.nombre AS montura_producto_nombre
                FROM ordenes_trabajo o
                LEFT JOIN pacientes p ON o.paciente_id = p.id
                LEFT JOIN optometristas opt ON o.optometrista_id = opt.id
                LEFT JOIN productos pr ON o.montura_producto_id = pr.id";
        $params = [];
        $where = [];
        if ($estado !== '') {
            $where[] = "o.estado = ?";
            $params[] = $estado;
        }
        if ($fecha_desde && $fecha_hasta) {
            $where[] = "DATE(o.fecha_creacion) BETWEEN ? AND ?";
            $params[] = $fecha_desde;
            $params[] = $fecha_hasta;
        } elseif ($fecha_desde) {
            $where[] = "DATE(o.fecha_creacion) >= ?";
            $params[] = $fecha_desde;
        } elseif ($fecha_hasta) {
            $where[] = "DATE(o.fecha_creacion) <= ?";
            $params[] = $fecha_hasta;
        }
        if ($where) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        $sql .= " ORDER BY o.fecha_creacion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, p.nombre AS paciente_nombre, p.tipo_documento, p.numero_documento,
                    p.telefono AS paciente_telefono,
                    opt.nombre AS optometrista_nombre, opt.numero_colegiatura,
                    pr.nombre AS montura_producto_nombre, pr.codigo AS montura_producto_codigo
             FROM ordenes_trabajo o
             LEFT JOIN pacientes p ON o.paciente_id = p.id
             LEFT JOIN optometristas opt ON o.optometrista_id = opt.id
             LEFT JOIN productos pr ON o.montura_producto_id = pr.id
             WHERE o.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getProximoNumero() {
        $config = $this->pdo->query(
            "SELECT clave, valor FROM configuracion WHERE clave IN ('serie_orden', 'numero_correlativo')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $prefijo = $config['serie_orden'] ?? 'OT';
        $cfgNum = (int)($config['numero_correlativo'] ?? 1);
        $stmt = $this->pdo->prepare(
            "SELECT numero_orden FROM ordenes_trabajo WHERE numero_orden LIKE ? ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(["{$prefijo}-%"]);
        $ultimo = $stmt->fetch();
        if ($ultimo) {
            $parts = explode('-', $ultimo['numero_orden']);
            $num = max($cfgNum, (int)end($parts) + 1);
        } else {
            $num = $cfgNum;
        }
        return $prefijo . "-" . str_pad($num, 6, "0", STR_PAD_LEFT);
    }

    public function create($data) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO ordenes_trabajo (
                    numero_orden, venta_id, examen_id, paciente_id, optometrista_id,
                    fecha_creacion, fecha_entrega,
                    tipo, material, indice, tratamientos, color,
                    od_esfera, od_cilindro, od_eje, od_adicion,
                    oi_esfera, oi_cilindro, oi_eje, oi_adicion, dp_mm,
                    montura_producto_id, montura_codigo, montura_descripcion,
                    estado, observaciones, usuario_id
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?,
                    ?, ?, ?
                )"
            );
            $stmt->execute([
                $data['numero_orden'],
                $data['venta_id'] ?? null,
                $data['examen_id'] ?? null,
                $data['paciente_id'],
                $data['optometrista_id'] ?? null,
                $data['fecha_creacion'],
                $data['fecha_entrega'] ?? null,
                $data['tipo'] ?? null,
                $data['material'] ?? null,
                $data['indice'] ?? null,
                $data['tratamientos'] ?? null,
                $data['color'] ?? null,
                $data['od_esfera'] ?? null,
                $data['od_cilindro'] ?? null,
                $data['od_eje'] ?? null,
                $data['od_adicion'] ?? null,
                $data['oi_esfera'] ?? null,
                $data['oi_cilindro'] ?? null,
                $data['oi_eje'] ?? null,
                $data['oi_adicion'] ?? null,
                $data['dp_mm'] ?? null,
                $data['montura_producto_id'] ?? null,
                $data['montura_codigo'] ?? null,
                $data['montura_descripcion'] ?? null,
                'Pendiente',
                $data['observaciones'] ?? null,
                $data['usuario_id'],
            ]);
            $id = $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $id;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update($id, $data) {
        $stmt = $this->pdo->prepare(
            "UPDATE ordenes_trabajo SET 
                venta_id=?, examen_id=?, paciente_id=?, optometrista_id=?,
                fecha_creacion=?, fecha_entrega=?,
                tipo=?, material=?, indice=?, tratamientos=?, color=?,
                od_esfera=?, od_cilindro=?, od_eje=?, od_adicion=?,
                oi_esfera=?, oi_cilindro=?, oi_eje=?, oi_adicion=?, dp_mm=?,
                montura_producto_id=?, montura_codigo=?, montura_descripcion=?,
                estado=?, observaciones=?
             WHERE id=?"
        );
        return $stmt->execute([
            $data['venta_id'] ?? null,
            $data['examen_id'] ?? null,
            $data['paciente_id'],
            $data['optometrista_id'] ?? null,
            $data['fecha_creacion'],
            $data['fecha_entrega'] ?? null,
            $data['tipo'] ?? null,
            $data['material'] ?? null,
            $data['indice'] ?? null,
            $data['tratamientos'] ?? null,
            $data['color'] ?? null,
            $data['od_esfera'] ?? null,
            $data['od_cilindro'] ?? null,
            $data['od_eje'] ?? null,
            $data['od_adicion'] ?? null,
            $data['oi_esfera'] ?? null,
            $data['oi_cilindro'] ?? null,
            $data['oi_eje'] ?? null,
            $data['oi_adicion'] ?? null,
            $data['dp_mm'] ?? null,
            $data['montura_producto_id'] ?? null,
            $data['montura_codigo'] ?? null,
            $data['montura_descripcion'] ?? null,
            $data['estado'],
            $data['observaciones'] ?? null,
            $id
        ]);
    }

    public function updateEstado($id, $estado) {
        if ($estado === 'Entregado') {
            $stmt = $this->pdo->prepare(
                "UPDATE ordenes_trabajo SET estado = ?, fecha_entregado = NOW() WHERE id = ?"
            );
        } else {
            $stmt = $this->pdo->prepare(
                "UPDATE ordenes_trabajo SET estado = ? WHERE id = ?"
            );
        }
        return $stmt->execute([$estado, $id]);
    }

    public function getByVenta($venta_id) {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, p.nombre AS paciente_nombre 
             FROM ordenes_trabajo o 
             LEFT JOIN pacientes p ON o.paciente_id = p.id 
             WHERE o.venta_id = ? 
             ORDER BY o.fecha_creacion DESC"
        );
        $stmt->execute([$venta_id]);
        return $stmt->fetchAll();
    }

    public function getPendientes() {
        $stmt = $this->pdo->query(
            "SELECT COUNT(*) as total FROM ordenes_trabajo WHERE estado IN ('Pendiente', 'En Proceso')"
        );
        return $stmt->fetch();
    }

    public function getByPaciente($paciente_id) {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, opt.nombre AS optometrista_nombre 
             FROM ordenes_trabajo o 
             LEFT JOIN optometristas opt ON o.optometrista_id = opt.id 
             WHERE o.paciente_id = ? 
             ORDER BY o.fecha_creacion DESC"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }
}
