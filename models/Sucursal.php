<?php
require_once __DIR__ . '/../config/database.php';

class Sucursal {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function listar() {
        return $this->pdo->query("SELECT * FROM sucursales WHERE activo = 1 ORDER BY nombre")->fetchAll();
    }

    public function listarTodas() {
        return $this->pdo->query("SELECT * FROM sucursales ORDER BY activo DESC, nombre")->fetchAll();
    }

    public function obtener($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM sucursales WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function crear($data) {
        $stmt = $this->pdo->prepare("INSERT INTO sucursales (nombre, direccion, telefono, ciudad) VALUES (?, ?, ?, ?)");
        $stmt->execute([$data['nombre'], $data['direccion'], $data['telefono'], $data['ciudad']]);
        return $this->pdo->lastInsertId();
    }

    public function editar($id, $data) {
        $stmt = $this->pdo->prepare("UPDATE sucursales SET nombre=?, direccion=?, telefono=?, ciudad=? WHERE id=?");
        $stmt->execute([$data['nombre'], $data['direccion'], $data['telefono'], $data['ciudad'], $id]);
    }

    public function eliminar($id) {
        $this->pdo->prepare("UPDATE sucursales SET activo = 0 WHERE id = ?")->execute([$id]);
    }
}
