<?php
class Servicio {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query("SELECT * FROM servicios WHERE activo = 1 ORDER BY nombre")->fetchAll();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("INSERT INTO servicios (nombre, descripcion) VALUES (?, ?)");
        return $stmt->execute([$data['nombre'], $data['descripcion'] ?? null]);
    }

    public function update($data) {
        $stmt = $this->pdo->prepare("UPDATE servicios SET nombre=?, descripcion=? WHERE id=?");
        return $stmt->execute([$data['nombre'], $data['descripcion'] ?? null, $data['id']]);
    }

    public function delete($id) {
        return $this->pdo->prepare("UPDATE servicios SET activo=0 WHERE id=?")->execute([$id]);
    }
}
