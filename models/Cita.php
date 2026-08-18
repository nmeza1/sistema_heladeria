<?php
class Cita {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($fecha = null) {
        $sql = "SELECT c.*, p.nombre AS paciente_nombre, m.nombre AS optometrista_nombre, e.nombre AS servicio_nombre
                FROM citas c
                LEFT JOIN pacientes p ON c.paciente_id = p.id
                LEFT JOIN optometristas m ON c.optometrista_id = m.id
                LEFT JOIN servicios e ON m.servicio_id = e.id";
        $params = [];
        if ($fecha) {
            $sql .= " WHERE c.fecha_cita = ?";
            $params = [$fecha];
        }
        $sql .= " ORDER BY c.fecha_cita DESC, c.hora_cita ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM citas WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO citas (paciente_id, optometrista_id, fecha_cita, hora_cita, tipo, motivo, estado, notas, usuario_id) 
             VALUES (?, ?, ?, ?, ?, ?, 'Programada', ?, ?)"
        );
        return $stmt->execute([
            $data['paciente_id'] ?? null,
            $data['optometrista_id'] ?? null,
            $data['fecha_cita'],
            $data['hora_cita'],
            $data['tipo'] ?? 'examen visual',
            $data['motivo'] ?? null,
            $data['notas'] ?? null,
            $data['usuario_id'],
        ]);
    }

    public function update($data) {
        $stmt = $this->pdo->prepare(
            "UPDATE citas SET paciente_id=?, optometrista_id=?, fecha_cita=?, hora_cita=?, tipo=?, motivo=?, notas=? WHERE id=?"
        );
        return $stmt->execute([
            $data['paciente_id'] ?? null,
            $data['optometrista_id'] ?? null,
            $data['fecha_cita'],
            $data['hora_cita'],
            $data['tipo'] ?? 'examen visual',
            $data['motivo'] ?? null,
            $data['notas'] ?? null,
            $data['id'],
        ]);
    }

    public function updateEstado($id, $estado) {
        return $this->pdo->prepare("UPDATE citas SET estado=? WHERE id=?")->execute([$estado, $id]);
    }

    public function delete($id) {
        return $this->pdo->prepare("DELETE FROM citas WHERE id=?")->execute([$id]);
    }

    public function getHorariosOcupados($optometrista_id, $fecha) {
        $stmt = $this->pdo->prepare(
            "SELECT hora_cita FROM citas WHERE optometrista_id = ? AND fecha_cita = ? AND estado NOT IN ('Cancelada') ORDER BY hora_cita"
        );
        $stmt->execute([$optometrista_id, $fecha]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }
}
