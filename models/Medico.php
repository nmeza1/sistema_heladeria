<?php
class Medico {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query(
            "SELECT m.*, e.nombre as servicio_nombre 
             FROM optometristas m 
             LEFT JOIN servicios e ON m.servicio_id = e.id 
             WHERE m.activo = 1 ORDER BY m.nombre"
        )->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM optometristas WHERE id = ? AND activo = 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO optometristas (nombre, servicio_id, numero_colegiatura, telefono, email, horario_atencion) VALUES (?, ?, ?, ?, ?, ?)"
        );
        return $stmt->execute([
            $data['nombre'],
            $data['servicio_id'] ?? null,
            $data['numero_colegiatura'] ?? null,
            $data['telefono'] ?? null,
            $data['email'] ?? null,
            $data['horario_atencion'] ?? null,
        ]);
    }

    public function update($data) {
        $stmt = $this->pdo->prepare(
            "UPDATE optometristas SET nombre=?, servicio_id=?, numero_colegiatura=?, telefono=?, email=?, horario_atencion=? WHERE id=?"
        );
        return $stmt->execute([
            $data['nombre'],
            $data['servicio_id'] ?? null,
            $data['numero_colegiatura'] ?? null,
            $data['telefono'] ?? null,
            $data['email'] ?? null,
            $data['horario_atencion'] ?? null,
            $data['id'],
        ]);
    }

    public function delete($id) {
        return $this->pdo->prepare("UPDATE optometristas SET activo=0 WHERE id=?")->execute([$id]);
    }
}
