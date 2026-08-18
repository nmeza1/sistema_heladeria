<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Suplemento.php';

class SuplementosController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Suplemento($this->pdo);
    }

    public function index() {
        $productos   = $this->model->getAll();
        $categorias  = $this->getCategorias();
        $proveedores = $this->getProveedores();
        require_once __DIR__ . '/../views/suplementos/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=productos");
            exit();
        }

        $data = [
            'codigo'        => $this->codigoNull($_POST['codigo'] ?? ''),
            'nombre'        => $_POST['nombre'] ?? '',
            'descripcion'   => $_POST['descripcion'] ?? null,
            'categoria_id'  => $_POST['categoria_id'] ?: null,
            'proveedor_id'  => $_POST['proveedor_id'] ?: null,
            'marca'         => $_POST['marca'] ?? null,
            'modelo'        => $_POST['modelo'] ?? null,
            'tipo_producto' => $_POST['tipo_producto'] ?? null,
            'precio_compra' => $_POST['precio_compra'] ?? 0,
            'precio_venta'  => $_POST['precio_venta'] ?? 0,
            'stock'         => $_POST['stock'] ?? 0,
            'stock_minimo'  => $_POST['stock_minimo'] ?? 5,
            'unidad'        => $_POST['unidad'] ?? 'und',
            'imagen'        => null,
        ];

        $data['imagen'] = $this->subirImagen();
        $this->model->create($data);
        header("Location: index.php?page=productos&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=productos");
            exit();
        }

        $data = [
            'id'            => $_POST['id'],
            'codigo'        => $this->codigoNull($_POST['codigo'] ?? ''),
            'nombre'        => $_POST['nombre'] ?? '',
            'descripcion'   => $_POST['descripcion'] ?? null,
            'categoria_id'  => $_POST['categoria_id'] ?: null,
            'proveedor_id'  => $_POST['proveedor_id'] ?: null,
            'marca'         => $_POST['marca'] ?? null,
            'modelo'        => $_POST['modelo'] ?? null,
            'tipo_producto' => $_POST['tipo_producto'] ?? null,
            'precio_compra' => $_POST['precio_compra'] ?? 0,
            'precio_venta'  => $_POST['precio_venta'] ?? 0,
            'stock'         => $_POST['stock'] ?? 0,
            'stock_minimo'  => $_POST['stock_minimo'] ?? 5,
            'unidad'        => $_POST['unidad'] ?? 'und',
        ];

        $img = $this->subirImagen();
        if ($img) {
            $data['imagen'] = $img;
        }

        $this->model->update($data);
        header("Location: index.php?page=productos&msg=actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=productos&msg=eliminado");
        exit();
    }

    private function codigoNull($val) {
        $v = trim($val ?? '');
        return $v === '' ? null : $v;
    }

    private function getCategorias() {
        return $this->pdo->query("SELECT id, nombre FROM categorias WHERE activo = 1 ORDER BY nombre")->fetchAll();
    }

    private function getProveedores() {
        return $this->pdo->query("SELECT id, empresa AS nombre FROM proveedores WHERE activo = 1 ORDER BY empresa")->fetchAll();
    }

    private function subirImagen() {
        if (empty($_FILES['imagen']['name'])) {
            return null;
        }

        $archivo = $_FILES['imagen'];
        $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true)) {
            return null;
        }

        $dir = __DIR__ . '/../assets/uploads/productos/';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $nombre = uniqid('prod_') . '.' . $ext;
        $ruta = $dir . $nombre;
        if (move_uploaded_file($archivo['tmp_name'], $ruta)) {
            $this->redimensionar($ruta, $ext, 200);
            return 'assets/uploads/productos/' . $nombre;
        }

        return null;
    }

    private function redimensionar($ruta, $ext, $max) {
        [$w, $h] = getimagesize($ruta);
        if ($w <= $max && $h <= $max) {
            return;
        }

        $ratio = min($max / $w, $max / $h);
        $nw = round($w * $ratio);
        $nh = round($h * $ratio);
        $src = match($ext) {
            'jpg', 'jpeg' => imagecreatefromjpeg($ruta),
            'png' => imagecreatefrompng($ruta),
            'webp' => imagecreatefromwebp($ruta),
            'gif' => imagecreatefromgif($ruta),
            default => null,
        };
        if (!$src) {
            return;
        }

        $dst = imagecreatetruecolor($nw, $nh);
        if ($ext === 'png') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        match($ext) {
            'jpg', 'jpeg' => imagejpeg($dst, $ruta, 85),
            'png' => imagepng($dst, $ruta, 8),
            'webp' => imagewebp($dst, $ruta, 85),
            'gif' => imagegif($dst, $ruta),
        };
        imagedestroy($src);
        imagedestroy($dst);
    }
}
