<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class ReportesController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $tipo  = $_GET['tipo'] ?? 'ventas';
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $socio = $_GET['socio'] ?? '0';
        list($page, $perPage, $offset) = Pagination::getParams(25);

        $titulo = match($tipo) {
            'ventas'    => 'Reporte de Ventas por Socio',
            'productos' => 'Productos Mas Vendidos',
            'socios'    => 'Cierre por Socio',
            default     => 'Reporte'
        };

        $socios = $this->pdo->query("SELECT * FROM Socios WHERE Activo = 1")->fetchAll();

        $resumen = $this->getResumen($desde, $hasta, $socio);
        $data = $this->getData($tipo, $desde, $hasta, $socio, $perPage, $offset);
        $total = $this->getDataCount($tipo, $desde, $hasta, $socio);
        $totalPages = (int)ceil($total / $perPage);

        $baseUrl = "index.php?page=reportes&tipo=$tipo&desde=" . urlencode($desde) . "&hasta=" . urlencode($hasta) . "&socio=" . urlencode($socio);
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        require_once __DIR__ . '/../views/reportes/index.php';
    }

    private function getResumen($desde, $hasta, $socio) {
        $where = "v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($socio !== '0') { $where .= " AND dv.ID_Socio = ?"; $params[] = $socio; }

        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(v.TotalGeneral), 0) AS total_ventas, COUNT(DISTINCT v.ID_Venta) AS num_ventas
             FROM Ventas v
             JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
             WHERE $where"
        );
        $stmt->execute($params);
        return $stmt->fetch();
    }

    private function getDataCount($tipo, $desde, $hasta, $socio) {
        switch ($tipo) {
            case 'ventas':
                $sql = "SELECT COUNT(DISTINCT v.ID_Venta) FROM Ventas v
                        JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
                        WHERE v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?";
                $params = [$desde, $hasta];
                if ($socio !== '0') { $sql .= " AND dv.ID_Socio = ?"; $params[] = $socio; }
                break;
            case 'productos':
                $sql = "SELECT COUNT(*) FROM (SELECT dv.ID_Producto FROM DetalleVenta dv
                        JOIN Ventas v ON dv.ID_Venta = dv.ID_Venta
                        WHERE v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?
                        GROUP BY dv.ID_Producto) t";
                $params = [$desde, $hasta];
                break;
            case 'socios':
                $sql = "SELECT COUNT(*) FROM (SELECT dv.ID_Socio FROM DetalleVenta dv
                        JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
                        WHERE v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?
                        GROUP BY dv.ID_Socio, v.MetodoPago) t";
                $params = [$desde, $hasta];
                break;
            default:
                return 0;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function getData($tipo, $desde, $hasta, $socio, $limit = 25, $offset = 0) {
        $params = [$desde, $hasta];

        switch ($tipo) {
            case 'ventas':
                $where = "v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?";
                if ($socio !== '0') { $where .= " AND dv.ID_Socio = ?"; $params[] = $socio; }
                $sql = "SELECT v.ID_Venta, v.FechaHora, v.MetodoPago, v.TotalGeneral, v.UsuarioVendedor,
                        GROUP_CONCAT(DISTINCT s.NombreSocio SEPARATOR ', ') as socios
                        FROM Ventas v JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
                        JOIN Socios s ON dv.ID_Socio = s.ID_Socio
                        WHERE $where GROUP BY v.ID_Venta ORDER BY v.FechaHora DESC LIMIT $limit OFFSET $offset";
                break;

            case 'productos':
                $sql = "SELECT p.Nombre, s.NombreSocio as socio, SUM(dv.Cantidad) AS total_vendido,
                        SUM(dv.PrecioVendido * dv.Cantidad) AS total_ingresos
                        FROM DetalleVenta dv JOIN Productos p ON dv.ID_Producto = p.ID_Producto
                        JOIN Ventas v ON dv.ID_Venta = v.ID_Venta JOIN Socios s ON dv.ID_Socio = s.ID_Socio
                        WHERE v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?
                        GROUP BY dv.ID_Producto ORDER BY total_vendido DESC LIMIT $limit OFFSET $offset";
                break;

            case 'socios':
                $sql = "SELECT s.NombreSocio, v.MetodoPago, SUM(v.TotalGeneral) as total,
                        COUNT(DISTINCT v.ID_Venta) as facturas
                        FROM Ventas v JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
                        JOIN Socios s ON dv.ID_Socio = s.ID_Socio
                        WHERE v.Estado = 'Completada' AND DATE(v.FechaHora) BETWEEN ? AND ?
                        GROUP BY dv.ID_Socio, s.NombreSocio, v.MetodoPago ORDER BY s.NombreSocio
                        LIMIT $limit OFFSET $offset";
                break;

            default:
                return [];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function exportar() {
        $tipo  = $_GET['tipo'] ?? 'ventas';
        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $socio = $_GET['socio'] ?? '0';
        $formato = $_GET['formato'] ?? 'excel';

        $data = $this->getData($tipo, $desde, $hasta, $socio, 10000, 0);
        $resumen = $this->getResumen($desde, $hasta, $socio);

        if ($formato === 'excel') {
            header('Content-Type: application/vnd.ms-excel');
            header("Content-Disposition: attachment; filename={$tipo}_{$desde}_{$hasta}.xls");
            echo '<table border="1">';
            echo '<tr><th colspan="6" style="background:#0f1d35; color:#fff;">REPORTE DE ' . strtoupper($tipo) . '</th></tr>';
            echo '<tr><td colspan="2"><b>Desde:</b> ' . $desde . '</td><td colspan="2"><b>Hasta:</b> ' . $hasta . '</td><td colspan="2"><b>Generado:</b> ' . date('d/m/Y H:i') . '</td></tr>';
            echo '<tr style="background:#e8f5e9;"><th>Total Ventas</th><th>N° Ventas</th></tr>';
            echo "<tr><td>S/ " . number_format((float)$resumen['total_ventas'], 2) . "</td><td>{$resumen['num_ventas']}</td></tr>";
            echo '</table><br>';
            echo '<table border="1">';
            if (!empty($data)) {
                echo '<tr style="background:#0f1d35; color:#fff;">';
                foreach (array_keys($data[0]) as $k) echo "<th>{$k}</th>";
                echo '</tr>';
                foreach ($data as $row) {
                    echo '<tr>';
                    foreach ($row as $v) echo "<td>" . htmlspecialchars($v) . "</td>";
                    echo '</tr>';
                }
            }
            echo '</table>';
        } else {
            header('Content-Type: text/html; charset=utf-8');
            header("Content-Disposition: attachment; filename={$tipo}_{$desde}_{$hasta}.html");
            ?>
            <!DOCTYPE html>
            <html><head><meta charset="UTF-8"><title>Reporte <?= ucfirst($tipo) ?></title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; }
                h1 { font-size: 16px; color: #0f1d35; }
                .info { color: #666; margin-bottom: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th { background: #0f1d35; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
                td { padding: 5px 8px; border-bottom: 1px solid #eee; font-size: 10px; }
                tr:nth-child(even) { background: #fafafa; }
                .total-row { background: #fff3e0; font-weight: bold; }
            </style></head><body>
            <h1>REPORTE DE <?= strtoupper($tipo) ?></h1>
            <div class="info">Periodo: <?= $desde ?> - <?= $hasta ?> | Generado: <?= date('d/m/Y H:i') ?></div>
            <p><b>Total ventas:</b> S/ <?= number_format((float)$resumen['total_ventas'], 2) ?> | <b>N° ventas:</b> <?= $resumen['num_ventas'] ?></p>
            <table>
            <?php if (!empty($data)): ?>
            <tr><?php foreach (array_keys($data[0]) as $k) echo "<th>{$k}</th>"; ?></tr>
            <?php foreach ($data as $row): ?>
            <tr><?php foreach ($row as $v) echo "<td>" . htmlspecialchars($v) . "</td>"; ?></tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </table></body></html>
            <?php
        }
        exit();
    }
}
