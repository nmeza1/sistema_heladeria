<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Presupuesto.php';
require_once __DIR__ . '/../models/Precio.php';

class PresupuestosController {
    private $pdo;
    private $model;
    private $precio;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->model = new Presupuesto($pdo);
        $this->precio = new Precio($pdo);
    }

    public function index() {
        $this->model->vencidos();
        $estado = $_GET['estado'] ?? 'todos';
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $presupuestos = $this->model->listar($estado, $desde, $hasta);
        require __DIR__ . '/../views/presupuestos/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $items = json_decode($_POST['items_json'] ?? '[]', true);
            if (empty($items)) { header("Location: index.php?page=presupuestos&error=sin_items"); exit(); }
            $_POST['usuario_id'] = $_SESSION['usuario_id'];
            $id = $this->model->crear($_POST, $items);
            header("Location: index.php?page=presupuestos&msg=creado&id=$id");
            exit();
        }
        $pacientes = $this->pdo->query("SELECT id, nombre, tipo_documento, numero_documento FROM pacientes WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $productos = $this->pdo->query("SELECT id, codigo, nombre, precio_venta, stock FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $lista_id = $_GET['lista_id'] ?? null;
        require __DIR__ . '/../views/presupuestos/form.php';
    }

    public function detalle() {
        $id = (int) ($_GET['id'] ?? 0);
        $p = $this->model->obtener($id);
        $items = $this->model->detalle($id);
        header('Content-Type: application/json');
        echo json_encode(['presupuesto' => $p, 'items' => $items]);
    }

    public function imprimir() {
        $id = (int) ($_GET['id'] ?? 0);
        $p = $this->model->obtener($id);
        $items = $this->model->detalle($id);
        if (!$p) { header("Location: index.php?page=presupuestos"); exit(); }
        require __DIR__ . '/../views/presupuestos/imprimir.php';
    }

    public function convertir_venta() {
        $id = (int) ($_POST['id'] ?? 0);
        $p = $this->model->obtener($id);
        if (!$p || $p['estado'] !== 'Pendiente') { header("Location: index.php?page=presupuestos&error=no_convertible"); exit(); }

        $items = $this->model->detalle($id);
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO ventas (paciente_id, usuario_id, subtotal, descuento, total, tipo_pago, estado, sucursal_id)
                 VALUES (?, ?, ?, ?, ?, 'Efectivo', 'Completada', ?)"
            );
            $stmt->execute([$p['paciente_id'], $_SESSION['usuario_id'], $p['subtotal'], $p['descuento'], $p['total'], $p['sucursal_id'] ?? 1]);
            $venta_id = $this->pdo->lastInsertId();

            $stmtDet = $this->pdo->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach ($items as $item) {
                if ($item['tipo_item'] === 'Producto' && $item['producto_id']) {
                    $stmtDet->execute([$venta_id, $item['producto_id'], $item['cantidad'], $item['precio_unitario'], $item['subtotal']]);
                }
            }
            $this->model->cambiarEstado($id, 'Convertido', $venta_id);
            $this->pdo->commit();
            header("Location: index.php?page=ventas&msg=desde_presupuesto");
        } catch (Exception $e) {
            $this->pdo->rollBack();
            header("Location: index.php?page=presupuestos&error=conversion");
        }
    }

    public function convertir_orden() {
        $id = (int) ($_POST['id'] ?? 0);
        $p = $this->model->obtener($id);
        if (!$p || $p['estado'] !== 'Pendiente') { header("Location: index.php?page=presupuestos&error=no_convertible"); exit(); }

        // Crear orden de trabajo desde el presupuesto
        $this->pdo->beginTransaction();
        try {
            $num_orden = $this->generarNumeroOrden();
            $stmt = $this->pdo->prepare(
                "INSERT INTO ordenes_trabajo (numero_orden, paciente_id, usuario_id, fecha_creacion, estado, observaciones)
                 VALUES (?, ?, ?, NOW(), 'Pendiente', ?)"
            );
            $stmt->execute([$num_orden, $p['paciente_id'], $_SESSION['usuario_id'], $p['notas'] ?? 'Creado desde presupuesto ' . $p['numero_presupuesto']]);
            $orden_id = $this->pdo->lastInsertId();
            $this->model->cambiarEstado($id, 'Convertido', null, $orden_id);
            $this->pdo->commit();
            header("Location: index.php?page=ordenes&msg=desde_presupuesto");
        } catch (Exception $e) {
            $this->pdo->rollBack();
            header("Location: index.php?page=presupuestos&error=conversion");
        }
    }

    private function generarNumeroOrden() {
        $stmt = $this->pdo->query("SELECT COALESCE(MAX(id), 0) + 1 AS prox FROM ordenes_trabajo");
        $row = $stmt->fetch();
        return 'OT-' . str_pad($row['prox'], 8, '0', STR_PAD_LEFT);
    }
}
