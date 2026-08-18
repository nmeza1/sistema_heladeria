<?php
require_once __DIR__ . '/../models/Garantia.php';

class GarantiasController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Garantia($pdo);
    }

    public function index() {
        $desde  = $_GET['desde'] ?? null;
        $hasta  = $_GET['hasta'] ?? null;
        $garantias = $this->model->getAll($desde, $hasta);
        $pacientes  = $this->pdo->query("SELECT id, nombre FROM pacientes WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $productos  = $this->pdo->query("SELECT id, nombre FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $lentes     = $this->pdo->query("SELECT id, nombre FROM lentes_contacto WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $ordenes    = $this->pdo->query("SELECT id, numero_orden FROM ordenes_trabajo ORDER BY id DESC LIMIT 50")->fetchAll();
        $cintas     = $this->pdo->query("SELECT id, codigo_cinta FROM taller_cintas ORDER BY id DESC LIMIT 50")->fetchAll();
        require_once __DIR__ . '/../views/garantias/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=garantias");
            exit();
        }
        try {
            $this->model->create([
                'numero_garantia'    => $_POST['numero_garantia'] ?? null,
                'orden_trabajo_id'    => $_POST['orden_trabajo_id'] ?: null,
                'producto_id'        => $_POST['producto_id'] ?: null,
                'lente_contacto_id'  => $_POST['lente_contacto_id'] ?: null,
                'cinta_id'           => $_POST['cinta_id'] ?: null,
                'paciente_id'        => $_POST['paciente_id'],
                'usuario_id'         => $_SESSION['usuario_id'],
                'fecha_inicio'       => $_POST['fecha_inicio'],
                'fecha_fin'          => $_POST['fecha_fin'],
                'tipo'               => $_POST['tipo'],
                'descripcion'        => $_POST['descripcion'] ?? null,
            ]);
            header("Location: index.php?page=garantias&msg=creada");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=garantias&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=garantias");
            exit();
        }
        try {
            $this->model->update([
                'id'                 => $_POST['id'],
                'orden_trabajo_id'   => $_POST['orden_trabajo_id'] ?: null,
                'producto_id'        => $_POST['producto_id'] ?: null,
                'lente_contacto_id'  => $_POST['lente_contacto_id'] ?: null,
                'cinta_id'           => $_POST['cinta_id'] ?: null,
                'fecha_inicio'       => $_POST['fecha_inicio'],
                'fecha_fin'          => $_POST['fecha_fin'],
                'tipo'               => $_POST['tipo'],
                'descripcion'        => $_POST['descripcion'] ?? null,
                'estado'             => $_POST['estado'] ?? 'Activa',
            ]);
            header("Location: index.php?page=garantias&msg=actualizada");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=garantias&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=garantias&msg=eliminada");
        exit();
    }

    public function detalle() {
        if (isset($_GET['ajax']) && isset($_GET['id'])) {
            $garantia = $this->model->getById((int) $_GET['id']);
            header('Content-Type: application/json');
            echo json_encode($garantia);
            exit();
        }
        header("Location: index.php?page=garantias");
        exit();
    }
}
