<?php
require_once __DIR__ . '/../models/TallerCinta.php';

class TallerController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new TallerCinta($pdo);
    }

    public function index() {
        $etapa   = $_GET['etapa'] ?? null;
        $cintas  = $this->model->getAll($etapa);
        $resumen = $this->model->getResumenTaller();
        $ordenes = $this->pdo->query(
            "SELECT ot.id, ot.numero_orden, p.nombre AS paciente_nombre
             FROM ordenes_trabajo ot
             LEFT JOIN pacientes p ON ot.paciente_id = p.id
             WHERE ot.estado IN ('Pendiente','En_Proceso')
             ORDER BY ot.fecha_creacion DESC"
        )->fetchAll();
        $pacientes = $this->pdo->query("SELECT id, nombre FROM pacientes WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $tecnicos = $this->pdo->query("SELECT id, nombre FROM usuarios WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/taller/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=taller");
            exit();
        }
        try {
            $this->model->create([
                'codigo_cinta'       => $_POST['codigo_cinta'] ?? null,
                'orden_trabajo_id'   => $_POST['orden_trabajo_id'] ?: null,
                'paciente_id'        => $_POST['paciente_id'],
                'tecnico_id'         => $_POST['tecnico_id'] ?: null,
                'prioridad'          => $_POST['prioridad'] ?? 'Normal',
                'fecha_prometida'    => $_POST['fecha_prometida'] ?: null,
                'observaciones'      => $_POST['observaciones'] ?? null,
            ]);
            header("Location: index.php?page=taller&msg=creada");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=taller&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function avanzar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=taller");
            exit();
        }
        $id = $_POST['id'] ?? null;
        $etapa = $_POST['etapa'] ?? null;
        if ($id && $etapa) {
            try {
                $this->model->avanzarEtapa(
                    $id,
                    $etapa,
                    $_SESSION['usuario_id'],
                    $_POST['observaciones'] ?? null
                );
                header("Location: index.php?page=taller&msg=avanzada");
                exit();
            } catch (\Exception $e) {
                header("Location: index.php?page=taller&error=" . urlencode($e->getMessage()));
                exit();
            }
        }
        header("Location: index.php?page=taller");
        exit();
    }

    public function detalle() {
        if (isset($_GET['ajax']) && isset($_GET['id'])) {
            $cinta = $this->model->getById((int) $_GET['id']);
            $historial = $this->model->getHistorial((int) $_GET['id']);
            header('Content-Type: application/json');
            echo json_encode(['cinta' => $cinta, 'historial' => $historial]);
            exit();
        }
        header("Location: index.php?page=taller");
        exit();
    }
}
