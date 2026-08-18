<?php
require_once __DIR__ . '/../models/Cita.php';

class CitasController {
    private $model;
    private $pdo;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Cita($pdo);
    }

    public function index() {
        $fecha  = $_GET['fecha'] ?? date('Y-m-d');
        $citas  = $this->model->getAll($fecha);
        $optometristas = $this->pdo->query(
            "SELECT m.id, m.nombre, e.nombre as servicio_nombre 
             FROM optometristas m LEFT JOIN servicios e ON m.servicio_id = e.id 
             WHERE m.activo = 1 ORDER BY m.nombre"
        )->fetchAll();
        $pacientes = $this->pdo->query("SELECT id, nombre FROM pacientes WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/citas/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->create([
                'paciente_id' => $_POST['paciente_id'] ?? null,
                'optometrista_id'   => $_POST['optometrista_id'] ?? null,
                'fecha_cita'  => $_POST['fecha_cita'],
                'hora_cita'   => $_POST['hora_cita'],
                'tipo'        => $_POST['tipo'] ?? 'examen visual',
                'motivo'      => $_POST['motivo'] ?? null,
                'notas'       => $_POST['notas'] ?? null,
                'usuario_id'  => $_SESSION['usuario_id'],
            ]);
            header("Location: index.php?page=citas&msg=creada");
            exit();
        }
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->update([
                'id'          => $_POST['id'],
                'paciente_id' => $_POST['paciente_id'] ?? null,
                'optometrista_id'   => $_POST['optometrista_id'] ?? null,
                'fecha_cita'  => $_POST['fecha_cita'],
                'hora_cita'   => $_POST['hora_cita'],
                'tipo'        => $_POST['tipo'] ?? 'examen visual',
                'motivo'      => $_POST['motivo'] ?? null,
                'notas'       => $_POST['notas'] ?? null,
            ]);
            header("Location: index.php?page=citas&msg=actualizada");
            exit();
        }
    }

    public function estado() {
        $id     = $_POST['id'] ?? null;
        $estado = $_POST['estado'] ?? null;
        if ($id && $estado) {
            $this->model->updateEstado($id, $estado);
        }
        header("Location: index.php?page=citas&msg=estado_actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=citas&msg=eliminada");
        exit();
    }
}
