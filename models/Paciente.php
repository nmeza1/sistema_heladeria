<?php
class Paciente {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query("SELECT * FROM pacientes WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM pacientes WHERE id = ? AND activo = 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO pacientes (nombre, apellidos, tipo_documento, numero_documento, fecha_nacimiento, sexo, telefono, email, direccion, alergias, observaciones_medicas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['nombre'],
            $data['apellidos'] ?? null,
            $data['tipo_documento'],
            $data['numero_documento'],
            $data['fecha_nacimiento'] ?? null,
            $data['sexo'] ?? null,
            $data['telefono'],
            $data['email'],
            $data['direccion'],
            $data['alergias'] ?? null,
            $data['observaciones_medicas'] ?? null,
        ]);
        return $this->pdo->lastInsertId();
    }

    public function update($data) {
        $sql = "UPDATE pacientes SET nombre=?, apellidos=?, tipo_documento=?, numero_documento=?, fecha_nacimiento=?, sexo=?, telefono=?, email=?, direccion=?, alergias=?, observaciones_medicas=? WHERE id=?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['nombre'],
            $data['apellidos'] ?? null,
            $data['tipo_documento'],
            $data['numero_documento'],
            $data['fecha_nacimiento'] ?? null,
            $data['sexo'] ?? null,
            $data['telefono'],
            $data['email'],
            $data['direccion'],
            $data['alergias'] ?? null,
            $data['observaciones_medicas'] ?? null,
            $data['id'],
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("UPDATE pacientes SET activo = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // MEDIDAS
    public function medidasByPaciente($paciente_id) {
        $stmt = $this->pdo->prepare(
            "SELECT m.*, u.nombre AS usuario_nombre
             FROM medidas_paciente m
             LEFT JOIN usuarios u ON m.usuario_id = u.id
             WHERE m.paciente_id = ?
             ORDER BY m.fecha_medicion DESC, m.created_at DESC"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }

    public function ultimaMedida($paciente_id) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM medidas_paciente WHERE paciente_id = ? ORDER BY fecha_medicion DESC, id DESC LIMIT 1"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetch();
    }

    public function guardarMedida($data) {
        if (!empty($data['id'])) {
            $stmt = $this->pdo->prepare(
                "UPDATE medidas_paciente SET tipo=?, od_esfera=?, od_cilindro=?, od_eje=?, od_adicion=?,
                 oi_esfera=?, oi_cilindro=?, oi_eje=?, oi_adicion=?, distancia_interpupilar=?, altura=?, notas=?
                 WHERE id=? AND paciente_id=?"
            );
            $stmt->execute([
                $data['tipo'], $data['od_esfera'], $data['od_cilindro'], $data['od_eje'], $data['od_adicion'],
                $data['oi_esfera'], $data['oi_cilindro'], $data['oi_eje'], $data['oi_adicion'],
                $data['distancia_interpupilar'], $data['altura'], $data['notas'],
                $data['id'], $data['paciente_id']
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                "INSERT INTO medidas_paciente (paciente_id, fecha_medicion, tipo,
                 od_esfera, od_cilindro, od_eje, od_adicion,
                 oi_esfera, oi_cilindro, oi_eje, oi_adicion,
                 distancia_interpupilar, altura, usuario_id, notas)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $data['paciente_id'], $data['fecha_medicion'] ?? date('Y-m-d'), $data['tipo'],
                $data['od_esfera'], $data['od_cilindro'], $data['od_eje'], $data['od_adicion'],
                $data['oi_esfera'], $data['oi_cilindro'], $data['oi_eje'], $data['oi_adicion'],
                $data['distancia_interpupilar'], $data['altura'],
                $data['usuario_id'] ?? null, $data['notas']
            ]);
        }
    }

    // HISTORIAL DE PRODUCTOS COMPRADOS
    public function productosComprados($paciente_id) {
        $sql = "SELECT
                    ot.id AS orden_id, ot.numero_orden, ot.fecha_creacion,
                    ot.tipo AS tipo_luna, ot.material, ot.indice, ot.tratamientos, ot.color,
                    ot.montura_codigo, ot.montura_descripcion,
                    pr.nombre AS montura_producto_nombre,
                    ot.od_esfera, ot.od_cilindro, ot.od_eje, ot.od_adicion,
                    ot.oi_esfera, ot.oi_cilindro, ot.oi_eje, ot.oi_adicion, ot.dp_mm
                FROM ordenes_trabajo ot
                LEFT JOIN productos pr ON ot.montura_producto_id = pr.id
                WHERE ot.paciente_id = ?
                ORDER BY ot.fecha_creacion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }

    public function ventasProductos($paciente_id) {
        $sql = "SELECT v.id AS venta_id, v.created_at, v.total, v.numero_comprobante,
                       dv.cantidad, dv.precio_unitario, dv.subtotal,
                       p.nombre AS producto_nombre, p.codigo AS producto_codigo,
                       p.marca, p.modelo, p.color, p.material, p.tipo_lente
                FROM ventas v
                JOIN detalle_ventas dv ON v.id = dv.venta_id
                JOIN productos p ON dv.producto_id = p.id
                WHERE v.paciente_id = ? AND v.estado = 'Completada'
                ORDER BY v.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }
}
