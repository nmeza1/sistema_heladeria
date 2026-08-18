<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Categoria.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class CategoriasController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Categoria($this->pdo);
    }

    public function index() {
        $buscar = $_GET['buscar'] ?? '';
        list($page, $perPage, $offset) = Pagination::getParams(50);

        $where = "1=1";
        $params = [];
        if ($buscar) {
            $where .= " AND NombreCategoria LIKE ?";
            $params[] = "%$buscar%";
        }

        $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM Categorias WHERE $where");
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();
        $totalPages = (int)ceil($total / $perPage);

        $sql = "SELECT * FROM Categorias WHERE $where ORDER BY NombreCategoria ASC LIMIT $perPage OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $categorias = $stmt->fetchAll();

        $baseUrl = 'index.php?page=categorias' . ($buscar ? '&buscar=' . urlencode($buscar) : '');
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        require_once __DIR__ . '/../views/categorias/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=categorias");
            exit();
        }
        $data = [
            'nombre'      => $_POST['nombre']      ?? '',
            'descripcion' => $_POST['descripcion'] ?? null,
            'activo'      => $_POST['activo']      ?? 1,
        ];
        $this->model->create($data);
        header("Location: index.php?page=categorias&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=categorias");
            exit();
        }
        $data = [
            'id'          => $_POST['id'],
            'nombre'      => $_POST['nombre']      ?? '',
            'descripcion' => $_POST['descripcion'] ?? null,
            'activo'      => $_POST['activo']      ?? 1,
        ];
        $this->model->update($data);
        header("Location: index.php?page=categorias&msg=actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=categorias&msg=eliminado");
        exit();
    }
}
