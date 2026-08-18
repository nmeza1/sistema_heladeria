<?php
class Usuario {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query(
            "SELECT u.*, r.nombre as rol_nombre 
             FROM usuarios u 
             LEFT JOIN roles r ON u.rol_id = r.id 
             ORDER BY u.nombre"
        )->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $hash = password_hash($data['password'], PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare(
            "INSERT INTO usuarios (nombre, email, username, password_hash, rol_id, activo) VALUES (?, ?, ?, ?, ?, ?)"
        );
        return $stmt->execute([
            $data['nombre'], $data['email'], $data['username'],
            $hash, $data['rol_id'], $data['activo'] ?? 1
        ]);
    }

    public function update($data) {
        if (!empty($data['password'])) {
            $hash = password_hash($data['password'], PASSWORD_BCRYPT);
            $stmt = $this->pdo->prepare(
                "UPDATE usuarios SET nombre = ?, email = ?, username = ?, password_hash = ?, rol_id = ?, activo = ? WHERE id = ?"
            );
            return $stmt->execute([
                $data['nombre'], $data['email'], $data['username'],
                $hash, $data['rol_id'], $data['activo'] ?? 1, $data['id']
            ]);
        }
        $stmt = $this->pdo->prepare(
            "UPDATE usuarios SET nombre = ?, email = ?, username = ?, rol_id = ?, activo = ? WHERE id = ?"
        );
        return $stmt->execute([
            $data['nombre'], $data['email'], $data['username'],
            $data['rol_id'], $data['activo'] ?? 1, $data['id']
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("UPDATE usuarios SET activo = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
