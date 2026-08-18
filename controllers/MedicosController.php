<?php
require_once __DIR__ . '/../models/Medico.php';

class MedicosController {
    private $model;
    private $pdo;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Medico($pdo);
    }

    public function index() {
        $optometristas       = $this->model->getAll();
        $servicios = $this->pdo->query("SELECT id, nombre FROM servicios WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/optometristas/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->create([
                'nombre'             => $_POST['nombre'] ?? '',
                'servicio_id'    => $_POST['servicio_id'] ?? null,
                'numero_colegiatura' => $_POST['numero_colegiatura'] ?? null,
                'telefono'           => $_POST['telefono'] ?? null,
                'email'              => $_POST['email'] ?? null,
                'horario_atencion'   => $_POST['horario_atencion'] ?? null,
            ]);
            header("Location: index.php?page=optometristas&msg=creado");
            exit();
        }
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->update([
                'id'                 => $_POST['id'],
                'nombre'             => $_POST['nombre'] ?? '',
                'servicio_id'    => $_POST['servicio_id'] ?? null,
                'numero_colegiatura' => $_POST['numero_colegiatura'] ?? null,
                'telefono'           => $_POST['telefono'] ?? null,
                'email'              => $_POST['email'] ?? null,
                'horario_atencion'   => $_POST['horario_atencion'] ?? null,
            ]);
            header("Location: index.php?page=optometristas&msg=actualizado");
            exit();
        }
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=optometristas&msg=eliminado");
        exit();
    }
}
