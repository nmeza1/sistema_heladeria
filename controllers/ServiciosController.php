<?php
require_once __DIR__ . '/../config/database.php';

class ServiciosController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $servicios = $this->pdo->query("SELECT * FROM servicios WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/servicios/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=servicios");
            exit();
        }
        $stmt = $this->pdo->prepare(
            "INSERT INTO servicios (nombre, descripcion, precio) VALUES (?, ?, ?)"
        );
        $stmt->execute([
            $_POST['nombre'] ?? '',
            $_POST['descripcion'] ?? null,
            $_POST['precio'] ?? 0,
        ]);
        header("Location: index.php?page=servicios&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=servicios");
            exit();
        }
        $stmt = $this->pdo->prepare(
            "UPDATE servicios SET nombre=?, descripcion=?, precio=? WHERE id=?"
        );
        $stmt->execute([
            $_POST['nombre'] ?? '',
            $_POST['descripcion'] ?? null,
            $_POST['precio'] ?? 0,
            $_POST['id'],
        ]);
        header("Location: index.php?page=servicios&msg=actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->pdo->prepare("UPDATE servicios SET activo = 0 WHERE id = ?")->execute([$id]);
        }
        header("Location: index.php?page=servicios&msg=eliminado");
        exit();
    }
}
