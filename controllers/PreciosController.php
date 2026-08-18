<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Precio.php';

class PreciosController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->model = new Precio($pdo);
    }

    public function index() {
        $listas = $this->model->listas();
        $lista_id = $_GET['lista_id'] ?? ($listas[0]['id'] ?? null);
        $precios = $lista_id ? $this->model->preciosPorLista($lista_id) : [];
        $productos = $this->pdo->query("SELECT id, codigo, nombre, precio_venta FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require __DIR__ . '/../views/precios/index.php';
    }

    public function lista_crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $this->model->crearLista($_POST);
            if ($_POST['generar_precios'] ?? false) {
                $this->model->generarPreciosPorcentuales($id);
            }
            header("Location: index.php?page=precios&msg=lista_creada");
            exit();
        }
        require __DIR__ . '/../views/precios/lista_form.php';
    }

    public function lista_editar() {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model->editarLista($id, $_POST);
            header("Location: index.php?page=precios&msg=lista_actualizada");
            exit();
        }
        $lista = $this->model->listaPorId($id);
        require __DIR__ . '/../views/precios/lista_form.php';
    }

    public function lista_eliminar() {
        $id = (int) ($_POST['id'] ?? 0);
        $this->model->eliminarLista($id);
        header("Location: index.php?page=precios&msg=lista_eliminada");
        exit();
    }

    public function actualizar_precio() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $lista_id = (int) ($_POST['lista_id'] ?? 0);
            $producto_id = (int) ($_POST['producto_id'] ?? 0);
            $precio = (float) ($_POST['precio'] ?? 0);
            $anterior = $this->model->precioProductoLista($producto_id, $lista_id) ?: 0;
            $this->model->actualizarPrecio($lista_id, $producto_id, $precio);
            $this->model->registrarCambio($producto_id, $precio, $anterior, $lista_id, 'Manual', 'Actualizacion manual desde listas');
            header("Location: index.php?page=precios&lista_id=$lista_id&msg=precio_actualizado");
            exit();
        }
    }

    public function generar_precios() {
        $lista_id = (int) ($_POST['lista_id'] ?? 0);
        $this->model->generarPreciosPorcentuales($lista_id);
        header("Location: index.php?page=precios&lista_id=$lista_id&msg=precios_generados");
        exit();
    }

    public function historial() {
        $producto_id = $_GET['producto_id'] ?? null;
        $desde = $_GET['desde'] ?? null;
        $hasta = $_GET['hasta'] ?? null;
        $historial = $this->model->historial($producto_id, $desde, $hasta);
        $productos = $this->pdo->query("SELECT id, codigo, nombre FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require __DIR__ . '/../views/precios/historial.php';
    }
}
