<?php
class HistorialClinico {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getResumenPaciente($paciente_id) {
        $paciente = $this->pdo->prepare(
            "SELECT *, TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) AS edad,
                     DATE_FORMAT(created_at, '%d/%m/%Y') AS fecha_registro
             FROM pacientes WHERE id = ? AND activo = 1"
        );
        $paciente->execute([$paciente_id]);
        $data = $paciente->fetch();
        if (!$data) return null;

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM citas WHERE paciente_id = ?");
        $stmt->execute([$paciente_id]);
        $data['total_citas'] = $stmt->fetchColumn();

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM examenes WHERE paciente_id = ?");
        $stmt->execute([$paciente_id]);
        $data['total_examenes'] = $stmt->fetchColumn();

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM ordenes_trabajo WHERE paciente_id = ?");
        $stmt->execute([$paciente_id]);
        $data['total_ordenes'] = $stmt->fetchColumn();

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM ventas WHERE paciente_id = ?");
        $stmt->execute([$paciente_id]);
        $data['total_ventas'] = $stmt->fetchColumn();

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM garantias WHERE paciente_id = ? AND activo = 1");
        $stmt->execute([$paciente_id]);
        $data['total_garantias'] = $stmt->fetchColumn();

        $stmt = $this->pdo->prepare("SELECT SUM(total) as total FROM ventas WHERE paciente_id = ? AND estado = 'Completada'");
        $stmt->execute([$paciente_id]);
        $data['total_gastado'] = $stmt->fetchColumn() ?? 0;

        return $data;
    }

    public function getCitas($paciente_id, $limite = 10) {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, m.nombre AS optometrista_nombre
             FROM citas c
             LEFT JOIN optometristas m ON c.optometrista_id = m.id
             WHERE c.paciente_id = ?
             ORDER BY c.fecha_cita DESC, c.hora_cita DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }

    public function getExamenes($paciente_id, $limite = 10) {
        $stmt = $this->pdo->prepare(
            "SELECT e.*, o.nombre AS optometrista_nombre
             FROM examenes e
             LEFT JOIN optometristas o ON e.optometrista_id = o.id
             WHERE e.paciente_id = ?
             ORDER BY e.fecha_examen DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }

    public function getOrdenesTrabajo($paciente_id, $limite = 10) {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, opt.nombre AS optometrista_nombre,
                    pr.nombre AS producto_nombre,
                    pr.codigo AS producto_codigo, pr.marca, pr.modelo
             FROM ordenes_trabajo o
             LEFT JOIN optometristas opt ON o.optometrista_id = opt.id
             LEFT JOIN productos pr ON o.montura_producto_id = pr.id
             WHERE o.paciente_id = ?
             ORDER BY o.fecha_creacion DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }

    public function getProductosComprados($paciente_id, $limite = 20) {
        $stmt = $this->pdo->prepare(
            "SELECT v.created_at, v.numero_comprobante, v.tipo_pago, dv.cantidad, dv.subtotal,
                    p.nombre AS producto_nombre, p.codigo AS producto_codigo,
                    p.marca, p.modelo, p.tipo_lente, p.material, p.color
             FROM ventas v
             JOIN detalle_ventas dv ON v.id = dv.venta_id
             JOIN productos p ON dv.producto_id = p.id
             WHERE v.paciente_id = ? AND v.estado = 'Completada'
             ORDER BY v.created_at DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }

    public function getVentas($paciente_id, $limite = 10) {
        $stmt = $this->pdo->prepare(
            "SELECT v.*, u.nombre AS usuario_nombre
             FROM ventas v
             LEFT JOIN usuarios u ON v.usuario_id = u.id
             WHERE v.paciente_id = ?
             ORDER BY v.created_at DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }

    public function getGarantias($paciente_id, $limite = 10) {
        $stmt = $this->pdo->prepare(
            "SELECT g.*, pr.nombre AS producto_nombre
             FROM garantias g
             LEFT JOIN productos pr ON g.producto_id = pr.id
             WHERE g.paciente_id = ? AND g.activo = 1
             ORDER BY g.fecha_inicio DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }

    public function getDetalleExamen($id) {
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

    public function buscarPacientesJSON($buscar) {
        $sql = "SELECT id, nombre, apellidos, tipo_documento, numero_documento,
                       telefono, email, sexo
                FROM pacientes WHERE activo = 1";
        $params = [];
        if ($buscar !== '') {
            $sql .= " AND (nombre LIKE ? OR apellidos LIKE ? OR numero_documento LIKE ? OR telefono LIKE ?)";
            $like = "%$buscar%";
            $params = [$like, $like, $like, $like];
        }
        $sql .= " ORDER BY nombre LIMIT 50";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getMedidasOpticas($paciente_id) {
        $data = [];

        $stmt = $this->pdo->prepare(
            "SELECT fecha_examen AS fecha, 'examen' AS origen, id AS origen_id,
                    od_esfera, od_cilindro, od_eje, od_adicion, od_av_sc, od_av_cc,
                    oi_esfera, oi_cilindro, oi_eje, oi_adicion, oi_av_sc, oi_av_cc,
                    dp_mm, NULL AS altura, observaciones AS notas,
                    NULL AS tipo_luna,
                    CONCAT('Examen #', numero_comprobante) AS titulo
             FROM examenes
             WHERE paciente_id = ? AND estado = 'Completada'
             ORDER BY fecha_examen DESC"
        );
        $stmt->execute([$paciente_id]);
        $examenes = $stmt->fetchAll();
        $data = array_merge($data, $examenes);

        $stmt = $this->pdo->prepare(
            "SELECT fecha_creacion AS fecha, 'orden' AS origen, id AS origen_id,
                    od_esfera, od_cilindro, od_eje, od_adicion, NULL AS od_av_sc, NULL AS od_av_cc,
                    oi_esfera, oi_cilindro, oi_eje, oi_adicion, NULL AS oi_av_sc, NULL AS oi_av_cc,
                    dp_mm, NULL AS altura, tratamientos AS notas,
                    tipo AS tipo_luna,
                    CONCAT('Orden #', numero_orden) AS titulo
             FROM ordenes_trabajo
             WHERE paciente_id = ?
               AND (od_esfera IS NOT NULL OR oi_esfera IS NOT NULL)
             ORDER BY fecha_creacion DESC"
        );
        $stmt->execute([$paciente_id]);
        $ordenes = $stmt->fetchAll();
        $data = array_merge($data, $ordenes);

        $stmt = $this->pdo->prepare(
            "SELECT fecha_medicion AS fecha, 'medicion' AS origen, id AS origen_id,
                    od_esfera, od_cilindro, od_eje, od_adicion, NULL AS od_av_sc, NULL AS od_av_cc,
                    oi_esfera, oi_cilindro, oi_eje, oi_adicion, NULL AS oi_av_sc, NULL AS oi_av_cc,
                    distancia_interpupilar AS dp_mm, altura, notas,
                    NULL AS tipo_luna,
                    CONCAT('Medición ', COALESCE(tipo, '')) AS titulo
             FROM medidas_paciente
             WHERE paciente_id = ?
             ORDER BY fecha_medicion DESC"
        );
        $stmt->execute([$paciente_id]);
        $mediciones = $stmt->fetchAll();
        $data = array_merge($data, $mediciones);

        usort($data, function($a, $b) {
            return strtotime($b['fecha']) - strtotime($a['fecha']);
        });
        return $data;
    }

    public function getHistorialCronologico($paciente_id, $limite = 50) {
        $items = [];

        $stmt = $this->pdo->prepare(
            "SELECT v.created_at AS fecha, 'venta' AS tipo, v.id AS origen_id,
                    v.numero_comprobante AS titulo, v.total AS monto, v.tipo_pago,
                    v.estado, MAX(u.nombre) AS usuario_nombre, NULL AS optometrista_nombre,
                    GROUP_CONCAT(CONCAT(p.nombre, ' x', dv.cantidad) SEPARATOR ', ') AS detalle
             FROM ventas v
             LEFT JOIN usuarios u ON v.usuario_id = u.id
             LEFT JOIN detalle_ventas dv ON dv.venta_id = v.id
             LEFT JOIN productos p ON p.id = dv.producto_id
             WHERE v.paciente_id = ?
             GROUP BY v.id
             ORDER BY v.created_at DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        $items = array_merge($items, $stmt->fetchAll());

        $stmt = $this->pdo->prepare(
            "SELECT c.fecha_cita AS fecha, 'cita' AS tipo, c.id AS origen_id,
                    c.hora_cita AS titulo, NULL AS monto, NULL AS tipo_pago,
                    c.estado, NULL AS usuario_nombre, m.nombre AS optometrista_nombre,
                    c.motivo AS detalle
             FROM citas c
             LEFT JOIN optometristas m ON c.optometrista_id = m.id
             WHERE c.paciente_id = ?
             ORDER BY c.fecha_cita DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        $items = array_merge($items, $stmt->fetchAll());

        $stmt = $this->pdo->prepare(
            "SELECT e.fecha_examen AS fecha, 'examen' AS tipo, e.id AS origen_id,
                    e.numero_comprobante AS titulo, e.total AS monto, e.tipo_pago,
                    e.estado, NULL AS usuario_nombre, o.nombre AS optometrista_nombre,
                    e.diagnostico AS detalle
             FROM examenes e
             LEFT JOIN optometristas o ON e.optometrista_id = o.id
             WHERE e.paciente_id = ?
             ORDER BY e.fecha_examen DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        $items = array_merge($items, $stmt->fetchAll());

        $stmt = $this->pdo->prepare(
            "SELECT ot.fecha_creacion AS fecha, 'orden' AS tipo, ot.id AS origen_id,
                    ot.numero_orden AS titulo, NULL AS monto, NULL AS tipo_pago,
                    ot.estado, NULL AS usuario_nombre, op.nombre AS optometrista_nombre,
                    CONCAT('Montura: ', COALESCE(pr.nombre, ''), ' | Luna: ', COALESCE(ot.tipo, '')) AS detalle
             FROM ordenes_trabajo ot
             LEFT JOIN optometristas op ON ot.optometrista_id = op.id
             LEFT JOIN productos pr ON ot.montura_producto_id = pr.id
             WHERE ot.paciente_id = ?
             ORDER BY ot.fecha_creacion DESC
             LIMIT $limite"
        );
        $stmt->execute([$paciente_id]);
        $items = array_merge($items, $stmt->fetchAll());

        usort($items, function($a, $b) {
            return strtotime($b['fecha']) - strtotime($a['fecha']);
        });
        return array_slice($items, 0, $limite);
    }

    public function getPagosDelDia() {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(tipo_pago, 'Otro') AS tipo_pago,
                    COUNT(*) AS cantidad,
                    SUM(total) AS total
             FROM ventas
             WHERE DATE(created_at) = CURDATE()
               AND estado = 'Completada'
             GROUP BY tipo_pago
             ORDER BY total DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
