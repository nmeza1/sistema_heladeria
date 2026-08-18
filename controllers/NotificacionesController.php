<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Notificacion.php';

class NotificacionesController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->model = new Notificacion($pdo);
    }

    public function index() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $tipo = $_GET['tipo'] ?? null;
        $estado = $_GET['estado'] ?? null;
        $notificaciones = $this->model->listar($desde, $hasta, $tipo, $estado);
        require __DIR__ . '/../views/notificaciones/index.php';
    }

    public function enviar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $this->model->registrar($_POST + ['usuario_id' => $_SESSION['usuario_id']]);
            $this->model->enviar($id);
            header("Location: index.php?page=notificaciones&msg=enviada");
            exit();
        }
        $plantillas = $this->model->plantillas();
        $pacientes = $this->pdo->query("SELECT id, nombre, telefono, email FROM pacientes WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $citas = $this->pdo->query("SELECT c.id, p.nombre, c.fecha_cita, c.hora_cita FROM citas c JOIN pacientes p ON c.paciente_id = p.id WHERE c.estado = 'Programada' ORDER BY c.fecha_cita")->fetchAll();
        require __DIR__ . '/../views/notificaciones/enviar.php';
    }

    public function plantillas() {
        $tipo = $_GET['tipo'] ?? null;
        $plantillas = $this->model->plantillas($tipo);
        require __DIR__ . '/../views/notificaciones/plantillas.php';
    }

    public function plantilla_editar() {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->guardarPlantilla($_POST);
            header("Location: index.php?page=notificaciones.plantillas&msg=guardada");
            exit();
        }
        $plantilla = $this->model->plantillaPorId($id);
        require __DIR__ . '/../views/notificaciones/plantilla_form.php';
    }

    public function config() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->guardarConfig($_POST);
            header("Location: index.php?page=notificaciones.config&msg=guardado");
            exit();
        }
        $config = $this->model->getConfig();
        require __DIR__ . '/../views/notificaciones/config.php';
    }

    public function procesar() {
        $count = $this->model->procesarRecordatorios();
        echo json_encode(['ok' => true, 'recordatorios_procesados' => $count]);
    }
}
