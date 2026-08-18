<?php
class Proveedor {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query("SELECT * FROM proveedores WHERE activo = 1 ORDER BY empresa ASC")->fetchAll();
    }

    public function create($data) {
        $sql = "INSERT INTO proveedores (empresa, ruc, contacto, telefono, email, direccion) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['empresa'],
            $data['ruc'],
            $data['contacto'],
            $data['telefono'],
            $data['email'],
            $data['direccion']
        ]);
    }

    public function update($data) {
        $sql = "UPDATE proveedores SET empresa = ?, ruc = ?, contacto = ?, telefono = ?, email = ?, direccion = ? WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $data['empresa'],
            $data['ruc'],
            $data['contacto'],
            $data['telefono'],
            $data['email'],
            $data['direccion'],
            $data['id']
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("UPDATE proveedores SET activo = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }
}