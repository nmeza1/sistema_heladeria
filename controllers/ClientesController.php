<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class ClientesController {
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
            $where .= " AND (cliente_nombre LIKE ? OR cliente_documento LIKE ? OR cliente_telefono LIKE ?)";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
        }

        $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM medidas_cliente WHERE $where");
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();
        $totalPages = (int)ceil($total / $perPage);

        $sql = "SELECT * FROM medidas_cliente WHERE $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $clientes = $stmt->fetchAll();

        $baseUrl = 'index.php?page=clientes' . ($buscar ? '&buscar=' . urlencode($buscar) : '');
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        require_once __DIR__ . '/../views/clientes/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php?page=clientes"); exit(); }
        $stmt = $this->pdo->prepare("INSERT INTO medidas_cliente (cliente_nombre, cliente_documento, cliente_telefono, fecha_medicion, od_esfera, od_cilindro, od_eje, od_adicion, oi_esfera, oi_cilindro, oi_eje, oi_adicion, distancia_interpupilar, altura, notas, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['cliente_nombre'], $_POST['cliente_documento'] ?? '', $_POST['cliente_telefono'] ?? '',
            $_POST['fecha_medicion'], $_POST['od_esfera'] ?? 0, $_POST['od_cilindro'] ?? 0, $_POST['od_eje'] ?? 0,
            $_POST['od_adicion'] ?? 0, $_POST['oi_esfera'] ?? 0, $_POST['oi_cilindro'] ?? 0, $_POST['oi_eje'] ?? 0,
            $_POST['oi_adicion'] ?? 0, $_POST['distancia_interpupilar'] ?? 0, $_POST['altura'] ?? 0,
            $_POST['notas'] ?? '', $_SESSION['usuario_id'] ?? 1
        ]);
        header("Location: index.php?page=clientes&msg=creado"); exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) { $this->pdo->prepare("DELETE FROM medidas_cliente WHERE id = ?")->execute([$id]); }
        header("Location: index.php?page=clientes&msg=eliminado"); exit();
    }
}
