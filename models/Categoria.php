<?php
class Categoria {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query("SELECT * FROM Categorias ORDER BY NombreCategoria")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM Categorias WHERE ID_Categoria = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("INSERT INTO Categorias (NombreCategoria, Activo) VALUES (?, ?)");
        return $stmt->execute([$data['nombre'], $data['activo'] ?? 1]);
    }

    public function update($data) {
        $stmt = $this->pdo->prepare("UPDATE Categorias SET NombreCategoria = ?, Activo = ? WHERE ID_Categoria = ?");
        return $stmt->execute([$data['nombre'], $data['activo'] ?? 1, $data['id']]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("UPDATE Categorias SET Activo = 0 WHERE ID_Categoria = ?");
        return $stmt->execute([$id]);
    }
}
