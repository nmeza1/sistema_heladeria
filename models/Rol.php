<?php
class Rol {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query("SELECT * FROM roles ORDER BY nombre")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM roles WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("INSERT INTO roles (nombre, descripcion) VALUES (?, ?)");
        return $stmt->execute([$data['nombre'], $data['descripcion'] ?? null]);
    }

    public function update($data) {
        $stmt = $this->pdo->prepare("UPDATE roles SET nombre = ?, descripcion = ? WHERE id = ?");
        return $stmt->execute([$data['nombre'], $data['descripcion'] ?? null, $data['id']]);
    }

    public function delete($id) {
        $this->pdo->prepare("UPDATE usuarios SET rol_id = NULL WHERE rol_id = ?")->execute([$id]);
        $stmt = $this->pdo->prepare("DELETE FROM roles WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
