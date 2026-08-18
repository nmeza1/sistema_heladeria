<?php
require_once __DIR__ . '/../models/Cirugia.php';

class CirugiasController {
    private $model;
    private $pdo;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Cirugia($pdo);
    }

    public function index() {
        $desde    = $_GET['desde'] ?? null;
        $hasta    = $_GET['hasta'] ?? null;
        $ordenes = $this->model->getAll($desde, $hasta);
        $optometristas  = $this->pdo->query("SELECT id, nombre FROM optometristas WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $pacientes = $this->pdo->query("SELECT id, nombre FROM pacientes WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/ordenes/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=ordenes");
            exit();
        }
        $precio    = (float) ($_POST['precio'] ?? 0);
        $descuento = (float) ($_POST['descuento'] ?? 0);
        $total     = $precio - $descuento;
        $monto_recibido = (float) ($_POST['monto_recibido'] ?? 0);
        if ($monto_recibido > 0 && $monto_recibido < $total) {
            header("Location: index.php?page=ordenes&error=" . urlencode("El monto recibido no puede ser menor al total"));
            exit();
        }
        $caja      = $this->model->getCajaAbierta();

        try {
            $this->model->crear([
                'numero_comprobante'  => $this->model->getUltimoComprobante(),
                'paciente_id'         => $_POST['paciente_id'] ?: null,
                'optometrista_id'           => $_POST['optometrista_id'] ?: null,
                'fecha_orden'       => $_POST['fecha_orden'] ?? date('Y-m-d H:i:s'),
                'nombre_orden'      => $_POST['nombre_orden'] ?? '',
                'descripcion'         => $_POST['descripcion'] ?? null,
                'notas_preoperatorias'=> $_POST['notas_preoperatorias'] ?? null,
                'notas_postoperatorias'=> $_POST['notas_postoperatorias'] ?? null,
                'precio'              => $precio,
                'descuento'           => $descuento,
                'total'               => $total,
                'tipo_pago'           => $_POST['tipo_pago'] ?? 'Efectivo',
                'monto_recibido'      => $monto_recibido,
                'vuelto'              => $monto_recibido - $total,
                'caja_id'             => $caja['id'] ?? null,
                'usuario_id'          => $_SESSION['usuario_id'],
            ]);
            header("Location: index.php?page=ordenes&msg=creada");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=ordenes&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=ordenes");
            exit();
        }
        $id = $_POST['id'] ?? null;
        if (!$id) { header("Location: index.php?page=ordenes"); exit(); }
        try {
            $this->model->update($id, [
                'optometrista_id'            => $_POST['optometrista_id'] ?: null,
                'fecha_orden'        => $_POST['fecha_orden'] ?? date('Y-m-d H:i:s'),
                'nombre_orden'       => $_POST['nombre_orden'] ?? '',
                'descripcion'          => $_POST['descripcion'] ?? null,
                'notas_preoperatorias' => $_POST['notas_preoperatorias'] ?? null,
                'notas_postoperatorias'=> $_POST['notas_postoperatorias'] ?? null,
            ]);
            header("Location: index.php?page=ordenes&msg=actualizada");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=ordenes&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function detalle() {
        if (isset($_GET['ajax']) && isset($_GET['id'])) {
            $orden = $this->model->getById((int) $_GET['id']);
            header('Content-Type: application/json');
            echo json_encode($orden);
            exit();
        }
        header("Location: index.php?page=ordenes");
        exit();
    }

    public function anular() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            try {
                $this->model->anular($id);
                header("Location: index.php?page=ordenes&msg=anulada");
                exit();
            } catch (\Exception $e) {
                header("Location: index.php?page=ordenes&error=" . urlencode($e->getMessage()));
                exit();
            }
        }
        header("Location: index.php?page=ordenes");
        exit();
    }

    public function imprimir() {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) { header("Location: index.php?page=ordenes"); exit(); }
        $orden = $this->model->getById($id);
        if (!$orden) { header("Location: index.php?page=ordenes"); exit(); }
        $config = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $paciente = null;
        if ($orden['paciente_id']) {
            $stmt = $this->pdo->prepare("SELECT * FROM pacientes WHERE id = ?");
            $stmt->execute([$orden['paciente_id']]);
            $paciente = $stmt->fetch();
        }
        $optometrista = null;
        if ($orden['optometrista_id']) {
            $stmt = $this->pdo->prepare("SELECT * FROM optometristas WHERE id = ?");
            $stmt->execute([$orden['optometrista_id']]);
            $optometrista = $stmt->fetch();
        }
        require_once __DIR__ . '/../views/ordenes/imprimir.php';
    }
}
