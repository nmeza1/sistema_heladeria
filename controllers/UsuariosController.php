<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Rol.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class UsuariosController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Usuario($this->pdo);
    }

    public function index() {
        $buscar = $_GET['buscar'] ?? '';
        list($page, $perPage, $offset) = Pagination::getParams(25);

        $where = "u.activo = 1";
        $params = [];
        if ($buscar) {
            $where .= " AND (u.nombre LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
        }

        $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM usuarios u WHERE $where");
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();
        $totalPages = (int)ceil($total / $perPage);

        $sql = "SELECT u.*, r.nombre as rol_nombre
                FROM usuarios u
                LEFT JOIN roles r ON u.rol_id = r.id
                WHERE $where
                ORDER BY u.nombre ASC
                LIMIT $perPage OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $usuarios = $stmt->fetchAll();

        $baseUrl = 'index.php?page=usuarios' . ($buscar ? '&buscar=' . urlencode($buscar) : '');
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        $roles = (new Rol($this->pdo))->getAll();
        require_once __DIR__ . '/../views/usuarios/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=usuarios");
            exit();
        }
        $data = [
            'nombre'   => $_POST['nombre'] ?? '',
            'email'    => $_POST['email'] ?? '',
            'username' => $_POST['username'] ?? '',
            'password' => $_POST['password'] ?? '',
            'rol_id'   => $_POST['rol_id'] ?? 2,
            'activo'   => $_POST['activo'] ?? 1,
        ];
        $this->model->create($data);
        header("Location: index.php?page=usuarios&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=usuarios");
            exit();
        }
        $data = [
            'id'       => $_POST['id'],
            'nombre'   => $_POST['nombre'] ?? '',
            'email'    => $_POST['email'] ?? '',
            'username' => $_POST['username'] ?? '',
            'password' => $_POST['password'] ?? '',
            'rol_id'   => $_POST['rol_id'] ?? 2,
            'activo'   => $_POST['activo'] ?? 1,
        ];
        $this->model->update($data);
        header("Location: index.php?page=usuarios&msg=actualizado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=usuarios&msg=eliminado");
        exit();
    }
}
