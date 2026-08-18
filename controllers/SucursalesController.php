<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Sucursal.php';

class SucursalesController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->model = new Sucursal($pdo);
    }

    public function index() {
        $sucursales = $this->model->listarTodas();
        require __DIR__ . '/../views/sucursales/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->crear($_POST);
            header("Location: index.php?page=sucursales&msg=creada");
            exit();
        }
        require __DIR__ . '/../views/sucursales/form.php';
    }

    public function editar() {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->editar($id, $_POST);
            header("Location: index.php?page=sucursales&msg=actualizada");
            exit();
        }
        $sucursal = $this->model->obtener($id);
        require __DIR__ . '/../views/sucursales/form.php';
    }

    public function eliminar() {
        $id = (int) ($_POST['id'] ?? 0);
        $this->model->eliminar($id);
        header("Location: index.php?page=sucursales&msg=eliminada");
        exit();
    }
}
