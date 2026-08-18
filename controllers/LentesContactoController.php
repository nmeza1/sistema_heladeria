<?php
require_once __DIR__ . '/../models/LenteContacto.php';

class LentesContactoController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new LenteContacto($pdo);
    }

    public function index() {
        $lentes      = $this->model->getAll();
        $proveedores = $this->pdo->query("SELECT id, empresa AS nombre FROM proveedores WHERE activo = 1 ORDER BY empresa")->fetchAll();
        require_once __DIR__ . '/../views/lentes_contacto/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=lentes_contacto");
            exit();
        }
        $this->model->create([
            'codigo'        => $_POST['codigo'] ?: null,
            'nombre'        => $_POST['nombre'] ?? '',
            'marca'         => $_POST['marca'] ?? null,
            'material'      => $_POST['material'] ?? 'Hidrogel',
            'tipo_lente'    => $_POST['tipo_lente'] ?? 'Desechable Mensual',
            'graduacion_od' => $_POST['graduacion_od'] ?: null,
            'graduacion_oi' => $_POST['graduacion_oi'] ?: null,
            'curva_base'    => $_POST['curva_base'] ?: null,
            'diametro'      => $_POST['diametro'] ?: null,
            'cilindro_od'   => $_POST['cilindro_od'] ?: null,
            'cilindro_oi'   => $_POST['cilindro_oi'] ?: null,
            'eje_od'        => $_POST['eje_od'] ?: null,
            'eje_oi'        => $_POST['eje_oi'] ?: null,
            'adicion_od'    => $_POST['adicion_od'] ?: null,
            'adicion_oi'    => $_POST['adicion_oi'] ?: null,
            'color'         => $_POST['color'] ?? null,
            'precio_compra' => $_POST['precio_compra'] ?? 0,
            'precio_venta'  => $_POST['precio_venta'] ?? 0,
            'stock'         => $_POST['stock'] ?? 0,
            'stock_minimo'  => $_POST['stock_minimo'] ?? 5,
            'proveedor_id'  => $_POST['proveedor_id'] ?: null,
        ]);
        header("Location: index.php?page=lentes_contacto&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=lentes_contacto");
            exit();
        }
        $this->model->update([
            'id'            => $_POST['id'],
            'codigo'        => $_POST['codigo'] ?: null,
            'nombre'        => $_POST['nombre'] ?? '',
            'marca'         => $_POST['marca'] ?? null,
            'material'      => $_POST['material'] ?? 'Hidrogel',
            'tipo_lente'    => $_POST['tipo_lente'] ?? 'Desechable Mensual',
            'graduacion_od' => $_POST['graduacion_od'] ?: null,
            'graduacion_oi' => $_POST['graduacion_oi'] ?: null,
            'curva_base'    => $_POST['curva_base'] ?: null,
            'diametro'      => $_POST['diametro'] ?: null,
            'cilindro_od'   => $_POST['cilindro_od'] ?: null,
            'cilindro_oi'   => $_POST['cilindro_oi'] ?: null,
            'eje_od'        => $_POST['eje_od'] ?: null,
            'eje_oi'        => $_POST['eje_oi'] ?: null,
            'adicion_od'    => $_POST['adicion_od'] ?: null,
            'adicion_oi'    => $_POST['adicion_oi'] ?: null,
            'color'         => $_POST['color'] ?? null,
            'precio_compra' => $_POST['precio_compra'] ?? 0,
            'precio_venta'  => $_POST['precio_venta'] ?? 0,
            'stock'         => $_POST['stock'] ?? 0,
            'stock_minimo'  => $_POST['stock_minimo'] ?? 5,
            'proveedor_id'  => $_POST['proveedor_id'] ?: null,
        ]);
        header("Location: index.php?page=lentes_contacto&msg=actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=lentes_contacto&msg=eliminado");
        exit();
    }
}
