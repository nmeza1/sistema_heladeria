<?php
class Servicio {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query(
            "SELECT * FROM servicios WHERE activo = 1 ORDER BY nombre"
        )->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM servicios WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO servicios (nombre, descripcion, precio) VALUES (?, ?, ?)"
        );
        $stmt->execute([
            $data['nombre'],
            $data['descripcion'] ?? null,
            $data['precio'],
        ]);
        return $this->pdo->lastInsertId();
    }

    public function update($id, $data) {
        $stmt = $this->pdo->prepare(
            "UPDATE servicios SET nombre=?, descripcion=?, precio=? WHERE id=?"
        );
        return $stmt->execute([
            $data['nombre'],
            $data['descripcion'] ?? null,
            $data['precio'],
            $id
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("UPDATE servicios SET activo = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
