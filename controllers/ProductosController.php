<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class ProductosController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->model = new Producto($pdo);
    }

    public function index() {
        $buscar = $_GET['buscar'] ?? '';
        $filtroSocio = $_GET['socio_id'] ?? '';
        list($page, $perPage, $offset) = Pagination::getParams(25);

        $where = "p.Activo = 1";
        $params = [];

        if ($buscar) {
            $where .= " AND (p.Nombre LIKE ? OR p.Codigo LIKE ?)";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
        }
        if ($filtroSocio && $filtroSocio !== '0') {
            $where .= " AND p.ID_Socio = ?";
            $params[] = $filtroSocio;
        }

        // Count total
        $countSql = "SELECT COUNT(*) FROM Productos p WHERE $where";
        $stmt = $this->pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();
        $totalPages = (int)ceil($total / $perPage);

        // Fetch page
        $sql = "SELECT p.*, c.NombreCategoria as categoria_nombre, s.NombreSocio as socio_nombre
                FROM Productos p
                LEFT JOIN Categorias c ON p.ID_Categoria = c.ID_Categoria
                LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
                WHERE $where
                ORDER BY p.Nombre ASC
                LIMIT $perPage OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $productos = $stmt->fetchAll();

        $baseUrl = 'index.php?page=productos' . ($buscar ? '&buscar=' . urlencode($buscar) : '') . ($filtroSocio ? '&socio_id=' . urlencode($filtroSocio) : '');
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        $categorias = $this->pdo->query("SELECT * FROM Categorias WHERE Activo = 1 ORDER BY NombreCategoria")->fetchAll();
        $socios = $this->pdo->query("SELECT * FROM Socios WHERE Activo = 1 ORDER BY NombreSocio")->fetchAll();
        require_once __DIR__ . '/../views/productos/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=productos");
            exit();
        }

        $imagen = null;
        if (!empty($_FILES['imagen']['name'])) {
            $imagen = Producto::uploadImage($_FILES['imagen']);
        }

        $data = [
            'nombre'       => $_POST['nombre'] ?? '',
            'precio'       => $_POST['precio'] ?? 0,
            'precio_costo' => $_POST['precio_costo'] ?? 0,
            'id_categoria' => $_POST['id_categoria'] ?? null,
            'id_socio'     => $_POST['id_socio'] ?? 1,
            'controla_stock' => $_POST['controla_stock'] ?? 0,
            'stock_actual' => $_POST['stock_actual'] ?? 0,
            'imagen'       => $imagen,
        ];
        $this->model->create($data);
        header("Location: index.php?page=productos&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=productos");
            exit();
        }

        $id = $_POST['id'];
        $current = $this->model->getById($id);

        $imagen = $current['Imagen'] ?? null;
        if (!empty($_FILES['imagen']['name'])) {
            Producto::deleteImage($current['Imagen'] ?? null);
            $imagen = Producto::uploadImage($_FILES['imagen']);
        }

        $data = [
            'nombre'       => $_POST['nombre'] ?? '',
            'precio'       => $_POST['precio'] ?? 0,
            'precio_costo' => $_POST['precio_costo'] ?? 0,
            'id_categoria' => $_POST['id_categoria'] ?? null,
            'id_socio'     => $_POST['id_socio'] ?? 1,
            'controla_stock' => $_POST['controla_stock'] ?? 0,
            'stock_actual' => $current['StockActual'] ?? 0,
            'imagen'       => $imagen,
            'activo'       => $_POST['activo'] ?? 1,
        ];
        $this->model->update($id, $data);
        header("Location: index.php?page=productos&msg=actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $current = $this->model->getById($id);
            if ($current && !empty($current['Imagen'])) {
                Producto::deleteImage($current['Imagen']);
            }
            $this->model->delete($id);
        }
        header("Location: index.php?page=productos&msg=eliminado");
        exit();
    }
}
