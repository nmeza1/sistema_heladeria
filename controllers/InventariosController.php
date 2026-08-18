<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Inventario.php';

class InventariosController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Inventario($this->pdo);
    }

    public function index() {
        $desde      = $_GET['desde'] ?? null;
        $hasta      = $_GET['hasta'] ?? null;
        $movimientos = $this->model->getMovimientos($desde, $hasta);
        $productos  = $this->model->getProductos();
        require_once __DIR__ . '/../views/inventarios/index.php';
    }

    public function ajustar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=inventarios");
            exit();
        }
        try {
            $this->model->ajustar([
                'producto_id' => $_POST['producto_id'],
                'usuario_id'    => $_SESSION['usuario_id'],
                'cantidad'      => $_POST['cantidad'],
                'motivo'        => $_POST['motivo'] ?? 'Ajuste manual',
            ]);
            header("Location: index.php?page=inventarios&msg=ajustado");
        } catch (\Exception $e) {
            header("Location: index.php?page=inventarios&error=" . urlencode($e->getMessage()));
        }
        exit();
    }
}
