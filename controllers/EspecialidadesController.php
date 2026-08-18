<?php
require_once __DIR__ . '/../models/Servicio.php';

class ServiciosController {
    private $model;

    public function __construct($pdo) {
        $this->model = new Servicio($pdo);
    }

    public function index() {
        $servicios = $this->model->getAll();
        require_once __DIR__ . '/../views/servicios/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->create([
                'nombre'      => $_POST['nombre'] ?? '',
                'descripcion' => $_POST['descripcion'] ?? null,
            ]);
            header("Location: index.php?page=servicios&msg=creado");
            exit();
        }
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->update([
                'id'          => $_POST['id'],
                'nombre'      => $_POST['nombre'] ?? '',
                'descripcion' => $_POST['descripcion'] ?? null,
            ]);
            header("Location: index.php?page=servicios&msg=actualizado");
            exit();
        }
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=servicios&msg=eliminado");
        exit();
    }
}
