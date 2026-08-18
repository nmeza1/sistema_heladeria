<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Contabilidad.php';

class ContabilidadController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->model = new Contabilidad($pdo);
    }

    public function index() {
        $sucursales = $this->pdo->query("SELECT id, nombre FROM sucursales WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $cuentas = $this->model->planCuentas();
        $fecha_desde = $_GET['desde'] ?? date('Y-m-01');
        $fecha_hasta = $_GET['hasta'] ?? date('Y-m-d');
        $sucursal_id = $_GET['sucursal_id'] ?? null;
        $asientos = $this->model->libroDiario($fecha_desde, $fecha_hasta, $sucursal_id);

        $suma_debe = 0; $suma_haber = 0;
        foreach ($asientos as $a) {
            $det = $this->model->detalleAsiento($a['id']);
            $a['detalles'] = $det;
            foreach ($det as $d) { $suma_debe += $d['debe']; $suma_haber += $d['haber']; }
        }

        require __DIR__ . '/../views/contabilidad/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $detalles = json_decode($_POST['detalles_json'] ?? '[]', true);
            if (empty($detalles)) {
                header("Location: index.php?page=contabilidad&error=detalles_vacios");
                exit();
            }
            $debe = array_sum(array_column($detalles, 'debe'));
            $haber = array_sum(array_column($detalles, 'haber'));
            if (abs($debe - $haber) > 0.01) {
                header("Location: index.php?page=contabilidad&error=cuadre");
                exit();
            }
            $_POST['usuario_id'] = $_SESSION['usuario_id'];
            $this->model->crearAsiento($_POST, $detalles);
            header("Location: index.php?page=contabilidad&msg=creado");
            exit();
        }
        $cuentas = $this->pdo->query("SELECT * FROM plan_cuentas WHERE activo = 1 AND acepta_movimiento = 1 ORDER BY codigo")->fetchAll();
        require __DIR__ . '/../views/contabilidad/form.php';
    }

    public function balance() {
        $fecha = $_GET['fecha'] ?? date('Y-m-d');
        $cuentas = $this->model->balanceGeneral($fecha);
        require __DIR__ . '/../views/contabilidad/balance.php';
    }

    public function libroCompras() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $sucursal_id = $_GET['sucursal_id'] ?? null;
        $sucursales = $this->pdo->query("SELECT id, nombre FROM sucursales WHERE activo = 1")->fetchAll();
        $compras = $this->model->libroCompras($desde, $hasta, $sucursal_id);
        require __DIR__ . '/../views/contabilidad/libro_compras.php';
    }

    public function libroVentas() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $sucursal_id = $_GET['sucursal_id'] ?? null;
        $sucursales = $this->pdo->query("SELECT id, nombre FROM sucursales WHERE activo = 1")->fetchAll();
        $ventas = $this->model->libroVentas($desde, $hasta, $sucursal_id);
        require __DIR__ . '/../views/contabilidad/libro_ventas.php';
    }

    public function detalle() {
        $id = (int) ($_GET['id'] ?? 0);
        $asiento = $this->model->asientoPorId($id);
        $detalles = $this->model->detalleAsiento($id);
        header('Content-Type: application/json');
        echo json_encode(['asiento' => $asiento, 'detalles' => $detalles]);
    }
}
