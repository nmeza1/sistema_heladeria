<?php
class Optometrista {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query(
            "SELECT * FROM optometristas WHERE activo = 1 ORDER BY nombre"
        )->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM optometristas WHERE id = ? AND activo = 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO optometristas (nombre, numero_colegiatura, telefono, email, horario_atencion) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['nombre'],
            $data['numero_colegiatura'] ?? null,
            $data['telefono'] ?? null,
            $data['email'] ?? null,
            $data['horario_atencion'] ?? null,
        ]);
        return $this->pdo->lastInsertId();
    }

    public function update($id, $data) {
        $stmt = $this->pdo->prepare(
            "UPDATE optometristas SET nombre=?, numero_colegiatura=?, telefono=?, email=?, horario_atencion=? WHERE id=?"
        );
        return $stmt->execute([
            $data['nombre'],
            $data['numero_colegiatura'] ?? null,
            $data['telefono'] ?? null,
            $data['email'] ?? null,
            $data['horario_atencion'] ?? null,
            $id
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("UPDATE optometristas SET activo = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
