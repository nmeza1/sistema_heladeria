<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class ProveedoresController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $buscar = $_GET['buscar'] ?? '';
        list($page, $perPage, $offset) = Pagination::getParams(25);

        $where = "1=1";
        $params = [];
        if ($buscar) {
            $where .= " AND (empresa LIKE ? OR ruc LIKE ? OR contacto LIKE ?)";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
        }

        $total = (int)$this->pdo->prepare("SELECT COUNT(*) FROM Proveedores WHERE $where")->execute($params) ? $this->pdo->prepare("SELECT COUNT(*) FROM Proveedores WHERE $where") : null;
        $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM Proveedores WHERE $where");
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();
        $totalPages = (int)ceil($total / $perPage);

        $sql = "SELECT * FROM Proveedores WHERE $where ORDER BY empresa ASC LIMIT $perPage OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $proveedores = $stmt->fetchAll();

        $baseUrl = 'index.php?page=proveedores' . ($buscar ? '&buscar=' . urlencode($buscar) : '');
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        require_once __DIR__ . '/../views/proveedores/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php?page=proveedores"); exit(); }
        $stmt = $this->pdo->prepare("INSERT INTO Proveedores (empresa, ruc, contacto, telefono, email, direccion) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['empresa'], $_POST['ruc'] ?? '', $_POST['contacto'] ?? '', $_POST['telefono'] ?? '', $_POST['email'] ?? '', $_POST['direccion'] ?? '']);
        header("Location: index.php?page=proveedores&msg=creado"); exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php?page=proveedores"); exit(); }
        $stmt = $this->pdo->prepare("UPDATE Proveedores SET empresa=?, ruc=?, contacto=?, telefono=?, email=?, direccion=? WHERE id=?");
        $stmt->execute([$_POST['empresa'], $_POST['ruc'] ?? '', $_POST['contacto'] ?? '', $_POST['telefono'] ?? '', $_POST['email'] ?? '', $_POST['direccion'] ?? '', $_POST['id']]);
        header("Location: index.php?page=proveedores&msg=actualizado"); exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) { $this->pdo->prepare("UPDATE Proveedores SET activo = 0 WHERE id = ?")->execute([$id]); }
        header("Location: index.php?page=proveedores&msg=eliminado"); exit();
    }
}
