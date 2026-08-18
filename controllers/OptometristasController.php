<?php
require_once __DIR__ . '/../config/database.php';

class OptometristasController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $optometristas = $this->pdo->query("SELECT * FROM optometristas WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/optometristas/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=optometristas");
            exit();
        }
        $stmt = $this->pdo->prepare(
            "INSERT INTO optometristas (nombre, numero_colegiatura, telefono, email, horario_atencion) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $_POST['nombre'] ?? '',
            $_POST['numero_colegiatura'] ?? null,
            $_POST['telefono'] ?? null,
            $_POST['email'] ?? null,
            $_POST['horario_atencion'] ?? null,
        ]);
        header("Location: index.php?page=optometristas&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=optometristas");
            exit();
        }
        $stmt = $this->pdo->prepare(
            "UPDATE optometristas SET nombre=?, numero_colegiatura=?, telefono=?, email=?, horario_atencion=? WHERE id=?"
        );
        $stmt->execute([
            $_POST['nombre'] ?? '',
            $_POST['numero_colegiatura'] ?? null,
            $_POST['telefono'] ?? null,
            $_POST['email'] ?? null,
            $_POST['horario_atencion'] ?? null,
            $_POST['id'],
        ]);
        header("Location: index.php?page=optometristas&msg=actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->pdo->prepare("UPDATE optometristas SET activo = 0 WHERE id = ?")->execute([$id]);
        }
        header("Location: index.php?page=optometristas&msg=eliminado");
        exit();
    }
}
