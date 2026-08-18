<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class GastosController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Listado de gastos con filtros y paginación
     */
    public function index() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $categoria = $_GET['categoria'] ?? '0';
        $buscar = $_GET['buscar'] ?? '';

        $categorias = $this->pdo->query("SELECT * FROM gastos_categorias WHERE activo = 1 ORDER BY nombre")->fetchAll();

        // Construir WHERE dinámico
        $where = "1=1";
        $params = [];

        if (!empty($desde) && !empty($hasta)) {
            $where .= " AND g.fecha BETWEEN ? AND ?";
            $params[] = $desde;
            $params[] = $hasta;
        }
        if ($categoria !== '0') {
            $where .= " AND g.categoria_id = ?";
            $params[] = (int)$categoria;
        }
        if (!empty($buscar)) {
            $where .= " AND (g.descripcion LIKE ? OR g.comprobante LIKE ? OR g.proveedor LIKE ?)";
            $term = "%{$buscar}%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        // Paginación
        list($page, $perPage, $offset) = Pagination::getParams(25);
        $sql = "SELECT g.*, gc.nombre as categoria_nombre, gc.color as categoria_color, gc.icono as categoria_icono,
                       u.nombre as usuario_nombre
                FROM gastos g
                JOIN gastos_categorias gc ON g.categoria_id = gc.id
                LEFT JOIN Usuarios u ON g.usuario_id = u.id
                WHERE {$where}
                ORDER BY g.fecha DESC, g.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $gastos = $stmt->fetchAll();

        $countSql = "SELECT COUNT(*) FROM gastos g WHERE {$where}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();
        $totalPages = (int)ceil($total / $perPage);
        $baseUrl = "index.php?page=gastos&desde=" . urlencode($desde) . "&hasta=" . urlencode($hasta) . "&categoria=" . urlencode($categoria) . "&buscar=" . urlencode($buscar);
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        // Totales
        $totalSql = "SELECT COALESCE(SUM(g.monto), 0) as total FROM gastos g WHERE {$where}";
        $totalStmt = $this->pdo->prepare($totalSql);
        $totalStmt->execute($params);
        $totalMonto = (float)$totalStmt->fetchColumn();

        // Totales por categoría
        $catTotalSql = "SELECT gc.id, gc.nombre, gc.color, gc.icono, COUNT(*) as items, COALESCE(SUM(g.monto), 0) as total
                        FROM gastos g
                        JOIN gastos_categorias gc ON g.categoria_id = gc.id
                        WHERE {$where}
                        GROUP BY gc.id, gc.nombre, gc.color, gc.icono
                        ORDER BY total DESC";
        $catTotalStmt = $this->pdo->prepare($catTotalSql);
        $catTotalStmt->execute($params);
        $totalesCategoria = $catTotalStmt->fetchAll();

        require_once __DIR__ . '/../views/gastos/index.php';
    }

    /**
     * Crear un nuevo gasto
     */
    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $categoria_id = (int)$_POST['categoria_id'];
            $descripcion = trim($_POST['descripcion']);
            $monto = (float)$_POST['monto'];
            $fecha = $_POST['fecha'];
            $comprobante = trim($_POST['comprobante'] ?? '');
            $proveedor = trim($_POST['proveedor'] ?? '');
            $metodo_pago = $_POST['metodo_pago'] ?? 'Efectivo';
            $notas = trim($_POST['notas'] ?? '');
            $es_recurrente = isset($_POST['es_recurrente']) ? 1 : 0;
            $usuario_id = (int)($_SESSION['usuario_id'] ?? 1);

            if (empty($descripcion) || $monto <= 0 || empty($fecha)) {
                header("Location: index.php?page=gastos&msg=error_validacion");
                exit();
            }

            $stmt = $this->pdo->prepare(
                "INSERT INTO gastos (categoria_id, descripcion, monto, fecha, comprobante, proveedor, metodo_pago, notas, usuario_id, es_recurrente)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$categoria_id, $descripcion, $monto, $fecha,
                $comprobante ?: null, $proveedor ?: null, $metodo_pago,
                $notas ?: null, $usuario_id, $es_recurrente]);

            header("Location: index.php?page=gastos&msg=creado");
            exit();
        }
        header("Location: index.php?page=gastos");
        exit();
    }

    /**
     * Editar un gasto existente (AJAX)
     */
    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)$_POST['id'];
            $categoria_id = (int)$_POST['categoria_id'];
            $descripcion = trim($_POST['descripcion']);
            $monto = (float)$_POST['monto'];
            $fecha = $_POST['fecha'];
            $comprobante = trim($_POST['comprobante'] ?? '');
            $proveedor = trim($_POST['proveedor'] ?? '');
            $metodo_pago = $_POST['metodo_pago'] ?? 'Efectivo';
            $notas = trim($_POST['notas'] ?? '');
            $es_recurrente = isset($_POST['es_recurrente']) ? 1 : 0;

            $stmt = $this->pdo->prepare(
                "UPDATE gastos SET categoria_id = ?, descripcion = ?, monto = ?, fecha = ?,
                 comprobante = ?, proveedor = ?, metodo_pago = ?, notas = ?, es_recurrente = ?
                 WHERE id = ?"
            );
            $stmt->execute([$categoria_id, $descripcion, $monto, $fecha,
                $comprobante ?: null, $proveedor ?: null, $metodo_pago,
                $notas ?: null, $es_recurrente, $id]);

            header("Location: index.php?page=gastos&msg=actualizado");
            exit();
        }
        header("Location: index.php?page=gastos");
        exit();
    }

    /**
     * Eliminar un gasto
     */
    public function eliminar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)$_POST['id'];
            $stmt = $this->pdo->prepare("DELETE FROM gastos WHERE id = ?");
            $stmt->execute([$id]);
            header("Location: index.php?page=gastos&msg=eliminado");
            exit();
        }
        header("Location: index.php?page=gastos");
        exit();
    }

    /**
     * Obtener datos de un gasto para edición (AJAX)
     */
    public function obtener() {
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $this->pdo->prepare("SELECT * FROM gastos WHERE id = ?");
        $stmt->execute([$id]);
        $gasto = $stmt->fetch();
        header('Content-Type: application/json');
        echo json_encode($gasto ?: null);
        exit();
    }

    /**
     * Reporte mensual: gastos vs ganancias
     */
    public function reporte() {
        $anio = (int)($_GET['anio'] ?? date('Y'));
        $categoria = $_GET['categoria'] ?? '0';

        $categorias = $this->pdo->query("SELECT * FROM gastos_categorias WHERE activo = 1 ORDER BY nombre")->fetchAll();

        // --- Ganancias mensuales (Ingresos - Costo de venta) ---
        $sqlGanancias = "SELECT
                            MONTH(v.FechaHora) as mes,
                            COALESCE(SUM(dv.PrecioVendido * dv.Cantidad), 0) as ingresos,
                            COALESCE(SUM(p.PrecioCosto * dv.Cantidad), 0) as costos,
                            COALESCE(SUM(dv.PrecioVendido * dv.Cantidad) - SUM(p.PrecioCosto * dv.Cantidad), 0) as ganancia_bruta
                         FROM Ventas v
                         JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
                         JOIN Productos p ON dv.ID_Producto = p.ID_Producto
                         WHERE v.Estado = 'Completada' AND YEAR(v.FechaHora) = ?
                         GROUP BY MONTH(v.FechaHora)
                         ORDER BY MONTH(v.FechaHora)";
        $stmtG = $this->pdo->prepare($sqlGanancias);
        $stmtG->execute([$anio]);
        $gananciasPorMes = [];
        foreach ($stmtG->fetchAll() as $row) {
            $gananciasPorMes[(int)$row['mes']] = $row;
        }

        // --- Gastos mensuales ---
        $whereCat = ($categoria !== '0') ? " AND g.categoria_id = " . (int)$categoria : "";
        $sqlGastos = "SELECT
                        MONTH(g.fecha) as mes,
                        COUNT(*) as num_gastos,
                        COALESCE(SUM(g.monto), 0) as total_gastos
                      FROM gastos g
                      WHERE YEAR(g.fecha) = ? {$whereCat}
                      GROUP BY MONTH(g.fecha)
                      ORDER BY MONTH(g.fecha)";
        $stmtGastos = $this->pdo->prepare($sqlGastos);
        $stmtGastos->execute([$anio]);
        $gastosPorMes = [];
        foreach ($stmtGastos->fetchAll() as $row) {
            $gastosPorMes[(int)$row['mes']] = $row;
        }

        // --- Combinar datos mensuales ---
        $meses = [];
        $nombresMeses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                         'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        $totalIngresos = 0;
        $totalCostos = 0;
        $totalGananciaBruta = 0;
        $totalGastos = 0;
        $totalNeto = 0;

        for ($m = 1; $m <= 12; $m++) {
            $g = $gananciasPorMes[$m] ?? ['ingresos' => 0, 'costos' => 0, 'ganancia_bruta' => 0];
            $ga = $gastosPorMes[$m] ?? ['num_gastos' => 0, 'total_gastos' => 0];

            $ingresos = (float)$g['ingresos'];
            $costos = (float)$g['costos'];
            $gananciaBruta = (float)$g['ganancia_bruta'];
            $gastosMonto = (float)$ga['total_gastos'];
            $neto = $gananciaBruta - $gastosMonto;

            $meses[] = [
                'mes_num'        => $m,
                'mes_nombre'     => $nombresMeses[$m],
                'ingresos'       => $ingresos,
                'costos'         => $costos,
                'ganancia_bruta' => $gananciaBruta,
                'num_gastos'     => (int)($ga['num_gastos'] ?? 0),
                'total_gastos'   => $gastosMonto,
                'neto'           => $neto,
                'margen'         => $ingresos > 0 ? ($neto / $ingresos * 100) : 0,
            ];

            $totalIngresos += $ingresos;
            $totalCostos += $costos;
            $totalGananciaBruta += $gananciaBruta;
            $totalGastos += $gastosMonto;
            $totalNeto += $neto;
        }

        // --- Gastos por categoría en el año ---
        $sqlCatTotal = "SELECT gc.id, gc.nombre, gc.color, gc.icono, COUNT(*) as items, COALESCE(SUM(g.monto), 0) as total
                        FROM gastos g
                        JOIN gastos_categorias gc ON g.categoria_id = gc.id
                        WHERE YEAR(g.fecha) = ?
                        GROUP BY gc.id, gc.nombre, gc.color, gc.icono
                        ORDER BY total DESC";
        $stmtCat = $this->pdo->prepare($sqlCatTotal);
        $stmtCat->execute([$anio]);
        $gastosPorCategoria = $stmtCat->fetchAll();
        $totalGastosAnual = array_sum(array_column($gastosPorCategoria, 'total'));

        // --- Gastos del año seleccionado ---
        $anioInicio = $anio . '-01-01';
        $anioFin = $anio . '-12-31';
        $sqlDetalle = "SELECT g.*, gc.nombre as categoria_nombre, gc.color as categoria_color, gc.icono as categoria_icono,
                              u.nombre as usuario_nombre
                       FROM gastos g
                       JOIN gastos_categorias gc ON g.categoria_id = gc.id
                       LEFT JOIN Usuarios u ON g.usuario_id = u.id
                       WHERE g.fecha BETWEEN ? AND ?
                       ORDER BY g.fecha DESC, g.id DESC
                       LIMIT 100";
        $stmtDet = $this->pdo->prepare($sqlDetalle);
        $stmtDet->execute([$anioInicio, $anioFin]);
        $ultimosGastos = $stmtDet->fetchAll();

        require_once __DIR__ . '/../views/gastos/reporte.php';
    }

    /**
     * Exportar gastos a Excel
     */
    public function exportar() {
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $categoria = $_GET['categoria'] ?? '0';
        $buscar = $_GET['buscar'] ?? '';

        $where = "g.fecha BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($categoria !== '0') {
            $where .= " AND g.categoria_id = ?";
            $params[] = (int)$categoria;
        }
        if (!empty($buscar)) {
            $where .= " AND (g.descripcion LIKE ? OR g.comprobante LIKE ? OR g.proveedor LIKE ?)";
            $term = "%{$buscar}%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql = "SELECT g.fecha, gc.nombre as categoria, g.descripcion, g.monto, g.comprobante,
                       g.proveedor, g.metodo_pago, g.notas
                FROM gastos g
                JOIN gastos_categorias gc ON g.categoria_id = gc.id
                WHERE {$where}
                ORDER BY g.fecha DESC, g.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $gastos = $stmt->fetchAll();

        $total = array_sum(array_column($gastos, 'monto'));

        header('Content-Type: application/vnd.ms-excel');
        header("Content-Disposition: attachment; filename=gastos_{$desde}_{$hasta}.xls");
        echo '<table border="1">';
        echo '<tr><th colspan="8" style="background:#0f1d35; color:#fff; font-size:14px;">REPORTE DE GASTOS</th></tr>';
        echo '<tr><td colspan="4"><b>Desde:</b> ' . $desde . '</td><td colspan="4"><b>Hasta:</b> ' . $hasta . '</td></tr>';
        echo '<tr style="background:#e8f5e9;"><th>Fecha</th><th>Categoria</th><th>Descripcion</th><th>Monto</th><th>Comprobante</th><th>Proveedor</th><th>Metodo Pago</th><th>Notas</th></tr>';
        foreach ($gastos as $g) {
            echo '<tr>';
            echo '<td>' . date('d/m/Y', strtotime($g['fecha'])) . '</td>';
            echo '<td>' . htmlspecialchars($g['categoria']) . '</td>';
            echo '<td>' . htmlspecialchars($g['descripcion']) . '</td>';
            echo '<td style="text-align:right;">S/ ' . number_format((float)$g['monto'], 2) . '</td>';
            echo '<td>' . htmlspecialchars($g['comprobante'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($g['proveedor'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($g['metodo_pago'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($g['notas'] ?? '-') . '</td>';
            echo '</tr>';
        }
        echo '<tr style="background:#fff3e0; font-weight:bold;"><td colspan="3">TOTAL</td><td style="text-align:right;">S/ ' . number_format($total, 2) . '</td><td colspan="4"></td></tr>';
        echo '</table>';
        exit();
    }
}
