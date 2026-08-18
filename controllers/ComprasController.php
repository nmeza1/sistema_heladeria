<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Compra.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class ComprasController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Compra($this->pdo);
    }

    public function index() {
        if (isset($_GET['ajax']) && $_GET['ajax'] === 'detalle' && isset($_GET['id'])) {
            $detalle = $this->model->getDetalles((int) $_GET['id']);
            header('Content-Type: application/json');
            echo json_encode($detalle);
            exit();
        }
        list($page, $perPage, $offset) = Pagination::getParams(25);
        $compras     = $this->model->getPaginated($perPage, $offset);
        $total       = $this->model->countAll();
        $totalPages  = (int)ceil($total / $perPage);
        $baseUrl     = 'index.php?page=compras';
        $pagination  = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);
        $proveedores = $this->pdo->query("SELECT id, empresa FROM proveedores WHERE activo = 1 ORDER BY empresa")->fetchAll();
        $productos = $this->pdo->query("SELECT id, codigo, nombre, precio_compra FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/compras/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=compras");
            exit();
        }
        $subtotal = (float) ($_POST['subtotal'] ?? 0);
        $igv      = (float) ($_POST['igv'] ?? 0);
        $total    = (float) ($_POST['total'] ?? 0);

        $data = [
            'numero_orden'  => $_POST['numero_orden'] ?? null,
            'proveedor_id'  => $_POST['proveedor_id'] ?? 0,
            'usuario_id'    => $_SESSION['usuario_id'],
            'subtotal'      => $subtotal,
            'igv'           => $igv,
            'total'         => $total,
            'estado'        => $_POST['estado'] ?? 'Pendiente',
            'fecha_esperada'=> $_POST['fecha_esperada'] ?? null,
            'observaciones' => $_POST['observaciones'] ?? null,
        ];
        $compraId = $this->model->create($data);

        if ($compraId && !empty($_POST['producto_id'])) {
            $stmt = $this->pdo->prepare(
                "INSERT INTO detalle_compras (compra_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($_POST['producto_id'] as $i => $prodId) {
                $cant = (int) ($_POST['cantidad'][$i] ?? 0);
                $pUnit = (float) ($_POST['precio_unitario'][$i] ?? 0);
                $sub = $cant * $pUnit;
                if ($prodId && $cant > 0) {
                    $stmt->execute([$compraId, $prodId, $cant, $pUnit, $sub]);
                }
            }
        }

        header("Location: index.php?page=compras&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=compras");
            exit();
        }
        $data = [
            'id'            => $_POST['id'],
            'numero_orden'  => $_POST['numero_orden'] ?? null,
            'proveedor_id'  => $_POST['proveedor_id'] ?? 0,
            'estado'        => $_POST['estado'] ?? 'Pendiente',
            'fecha_esperada'=> $_POST['fecha_esperada'] ?? null,
            'observaciones' => $_POST['observaciones'] ?? null,
        ];
        $this->model->update($data);
        header("Location: index.php?page=compras&msg=actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=compras&msg=eliminado");
        exit();
    }
}
