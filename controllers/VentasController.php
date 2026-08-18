<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class VentasController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->model = new Venta($this->pdo);
    }

    public function index() {
        $desde = $_GET['desde'] ?? date('Y-m-d');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $socio = $_GET['socio'] ?? '0';

        $where = "v.Estado = 'Completada'";
        $params = [];
        if ($desde) { $where .= " AND DATE(v.FechaHora) >= ?"; $params[] = $desde; }
        if ($hasta) { $where .= " AND DATE(v.FechaHora) <= ?"; $params[] = $hasta; }
        if ($socio && $socio !== '0') {
            $where .= " AND dv.ID_Socio = ?";
            $params[] = $socio;
        }

        // Count
        $countSql = "SELECT COUNT(DISTINCT v.ID_Venta) FROM Ventas v
                     LEFT JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta WHERE $where";
        $stmt = $this->pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        list($page, $perPage, $offset) = Pagination::getParams(25);

        $sql = "SELECT v.*, GROUP_CONCAT(DISTINCT s.NombreSocio) as socios
                FROM Ventas v
                LEFT JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
                LEFT JOIN Socios s ON dv.ID_Socio = s.ID_Socio
                WHERE $where
                GROUP BY v.ID_Venta
                ORDER BY v.FechaHora DESC LIMIT $perPage OFFSET $offset";
        $ventas = $this->pdo->prepare($sql);
        $ventas->execute($params);
        $ventas = $ventas->fetchAll();

        $totalPages = (int)ceil($total / $perPage);
        $baseUrl = 'index.php?page=ventas' . ($desde ? '&desde=' . urlencode($desde) : '') . ($hasta ? '&hasta=' . urlencode($hasta) : '') . ($socio !== '0' ? '&socio=' . urlencode($socio) : '');
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        $socios = $this->pdo->query("SELECT * FROM Socios WHERE Activo = 1")->fetchAll();

        // Resumen por socio (con los filtros aplicados)
        $resumenSql = "SELECT s.ID_Socio, s.NombreSocio,
                              COUNT(DISTINCT v.ID_Venta) as total_ventas,
                              COALESCE(SUM(dv.PrecioVendido * dv.Cantidad), 0) as total_monto
                       FROM DetalleVenta dv
                       JOIN Ventas v ON dv.ID_Venta = v.ID_Venta AND v.Estado = 'Completada'
                       JOIN Socios s ON dv.ID_Socio = s.ID_Socio";
        $resumenParams = [];
        $resumenWhere = [];
        if ($desde) { $resumenWhere[] = "DATE(v.FechaHora) >= ?"; $resumenParams[] = $desde; }
        if ($hasta) { $resumenWhere[] = "DATE(v.FechaHora) <= ?"; $resumenParams[] = $hasta; }
        if ($socio && $socio !== '0') { $resumenWhere[] = "dv.ID_Socio = ?"; $resumenParams[] = $socio; }
        if ($resumenWhere) { $resumenSql .= " WHERE " . implode(' AND ', $resumenWhere); }
        $resumenSql .= " GROUP BY s.ID_Socio, s.NombreSocio ORDER BY s.ID_Socio";
        $resumenStmt = $this->pdo->prepare($resumenSql);
        $resumenStmt->execute($resumenParams);
        $resumenSocios = $resumenStmt->fetchAll();

        $totalGeneral = 0;
        $totalVentasGeneral = 0;
        foreach ($resumenSocios as $rs) {
            $totalGeneral += (float)$rs['total_monto'];
            $totalVentasGeneral += (int)$rs['total_ventas'];
        }

        require_once __DIR__ . '/../views/ventas/index.php';
    }

    public function exportar() {
        $desde = $_GET['desde'] ?? date('Y-m-d');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');
        $socio = $_GET['socio'] ?? '0';
        $formato = $_GET['formato'] ?? 'excel';

        $where = "v.Estado = 'Completada'";
        $params = [];
        if ($desde) { $where .= " AND DATE(v.FechaHora) >= ?"; $params[] = $desde; }
        if ($hasta) { $where .= " AND DATE(v.FechaHora) <= ?"; $params[] = $hasta; }
        if ($socio && $socio !== '0') { $where .= " AND dv.ID_Socio = ?"; $params[] = $socio; }

        $sql = "SELECT v.ID_Venta, v.FechaHora, GROUP_CONCAT(DISTINCT s.NombreSocio SEPARATOR ', ') as socios,
                       v.MetodoPago, v.TotalGeneral, v.UsuarioVendedor, v.Estado
                FROM Ventas v
                LEFT JOIN DetalleVenta dv ON v.ID_Venta = dv.ID_Venta
                LEFT JOIN Socios s ON dv.ID_Socio = s.ID_Socio
                WHERE $where
                GROUP BY v.ID_Venta
                ORDER BY v.FechaHora DESC LIMIT 5000";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $ventas = $stmt->fetchAll();

        // Resumen
        $resumenSql = "SELECT s.NombreSocio, COUNT(DISTINCT v.ID_Venta) as total_ventas,
                       COALESCE(SUM(dv.PrecioVendido * dv.Cantidad), 0) as total_monto
                       FROM DetalleVenta dv
                       JOIN Ventas v ON dv.ID_Venta = v.ID_Venta AND v.Estado = 'Completada'
                       JOIN Socios s ON dv.ID_Socio = s.ID_Socio";
        $rp = [];
        $rw = [];
        if ($desde) { $rw[] = "DATE(v.FechaHora) >= ?"; $rp[] = $desde; }
        if ($hasta) { $rw[] = "DATE(v.FechaHora) <= ?"; $rp[] = $hasta; }
        if ($socio && $socio !== '0') { $rw[] = "dv.ID_Socio = ?"; $rp[] = $socio; }
        if ($rw) { $resumenSql .= " WHERE " . implode(' AND ', $rw); }
        $resumenSql .= " GROUP BY s.ID_Socio, s.NombreSocio";
        $resumenStmt = $this->pdo->prepare($resumenSql);
        $resumenStmt->execute($rp);
        $resumen = $resumenStmt->fetchAll();

        $totalGeneral = array_sum(array_column($resumen, 'total_monto'));
        $totalVentas = array_sum(array_column($resumen, 'total_ventas'));

        if ($formato === 'excel') {
            $this->exportarExcel($ventas, $resumen, $totalGeneral, $totalVentas, $desde, $hasta);
        } else {
            $this->exportarPdf($ventas, $resumen, $totalGeneral, $totalVentas, $desde, $hasta);
        }
    }

    private function exportarExcel($ventas, $resumen, $totalGeneral, $totalVentas, $desde, $hasta) {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="ventas_' . $desde . '_' . $hasta . '.xls"');
        echo '<table border="1">';
        echo '<tr><th colspan="7" style="background:#0f1d35; color:#fff; font-size:14px;">REPORTE DE VENTAS</th></tr>';
        echo '<tr><td colspan="2"><b>Desde:</b> ' . $desde . '</td><td colspan="2"><b>Hasta:</b> ' . $hasta . '</td><td colspan="3"><b>Generado:</b> ' . date('d/m/Y H:i') . '</td></tr>';

        // Resumen por socio
        echo '<tr style="background:#e8f5e9;"><th>Socio</th><th>Ventas</th><th>Total</th></tr>';
        foreach ($resumen as $r) {
            echo "<tr><td>{$r['NombreSocio']}</td><td>{$r['total_ventas']}</td><td>S/ " . number_format($r['total_monto'], 2) . "</td></tr>";
        }
        echo "<tr style='background:#fff3e0; font-weight:bold;'><td>TOTAL</td><td>{$totalVentas}</td><td>S/ " . number_format($totalGeneral, 2) . "</td></tr>";

        // Detalle
        echo '<tr style="background:#0f1d35; color:#fff;"><th>#</th><th>Fecha</th><th>Socios</th><th>Metodo</th><th>Total</th><th>Vendedor</th><th>Estado</th></tr>';
        foreach ($ventas as $v) {
            echo "<tr>";
            echo "<td>{$v['ID_Venta']}</td>";
            echo "<td>" . date('d/m/Y H:i', strtotime($v['FechaHora'])) . "</td>";
            echo "<td>{$v['socios']}</td>";
            echo "<td>{$v['MetodoPago']}</td>";
            echo "<td>S/ " . number_format($v['TotalGeneral'], 2) . "</td>";
            echo "<td>{$v['UsuarioVendedor']}</td>";
            echo "<td>{$v['Estado']}</td>";
            echo "</tr>";
        }
        echo '</table>';
        exit();
    }

    private function exportarPdf($ventas, $resumen, $totalGeneral, $totalVentas, $desde, $hasta) {
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="ventas_' . $desde . '_' . $hasta . '.html"');
        ?>
        <!DOCTYPE html>
        <html><head><meta charset="UTF-8"><title>Reporte de Ventas</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; }
            h1 { font-size: 16px; color: #0f1d35; margin-bottom: 5px; }
            .info { color: #666; margin-bottom: 10px; }
            .resumen { display: flex; gap: 12px; margin-bottom: 12px; flex-wrap: wrap; }
            .resumen .box { background: #f5f5f5; border: 1px solid #ddd; border-radius: 6px; padding: 8px 14px; text-align: center; min-width: 120px; }
            .resumen .box b { display: block; font-size: 14px; color: #0f1d35; }
            .resumen .box small { color: #666; font-size: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background: #0f1d35; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
            td { padding: 5px 8px; border-bottom: 1px solid #eee; font-size: 10px; }
            tr:nth-child(even) { background: #fafafa; }
            .total-row { background: #fff3e0; font-weight: bold; }
        </style></head><body>
        <h1>REPORTE DE VENTAS</h1>
        <div class="info">Periodo: <?= $desde ?> - <?= $hasta ?> | Generado: <?= date('d/m/Y H:i') ?></div>
        <div class="resumen">
            <?php foreach ($resumen as $r): ?>
            <div class="box"><b><?= $r['total_ventas'] ?></b><small><?= $r['NombreSocio'] ?></small><br>S/ <?= number_format($r['total_monto'], 2) ?></div>
            <?php endforeach; ?>
            <div class="box" style="border-color:#d97706;"><b><?= $totalVentas ?></b><small>TOTAL</small><br><b style="color:#d97706;">S/ <?= number_format($totalGeneral, 2) ?></b></div>
        </div>
        <table>
            <tr><th>#</th><th>Fecha</th><th>Socios</th><th>Metodo</th><th>Total</th><th>Vendedor</th></tr>
            <?php foreach ($ventas as $v): ?>
            <tr>
                <td><?= $v['ID_Venta'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($v['FechaHora'])) ?></td>
                <td><?= $v['socios'] ?></td>
                <td><?= $v['MetodoPago'] ?></td>
                <td>S/ <?= number_format($v['TotalGeneral'], 2) ?></td>
                <td><?= $v['UsuarioVendedor'] ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row"><td colspan="4">TOTAL GENERAL</td><td>S/ <?= number_format($totalGeneral, 2) ?></td><td></td></tr>
        </table>
        </body></html>
        <?php
        exit();
    }

    public function pos() {
        $productos = $this->model->getProductosActivos();
        $socios = $this->pdo->query("SELECT * FROM Socios WHERE Activo = 1")->fetchAll();
        $categorias = $this->pdo->query("SELECT ID_Categoria as id, NombreCategoria as nombre FROM Categorias ORDER BY NombreCategoria")->fetchAll();
        $caja = $this->model->getCajaAbierta();
        $configRows = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $posVistaModo = $configRows['pos_vista_modo'] ?? 'grid';
        $posPermitirSinStock = $configRows['pos_permitir_venta_sin_stock'] ?? '0';
        $comprobanteDefault = $configRows['comprobante_default'] ?? 'ticket';
        require_once __DIR__ . '/../views/ventas/pos.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=ventas.pos");
            exit();
        }
        $total = (float)($_POST['total'] ?? 0);
        $tipoComprobante = $_POST['tipo_comprobante'] ?? 'ticket';

        // Obtener serie y correlativo
        $serieKey = $tipoComprobante . '_serie';
        $corrKey  = $tipoComprobante . '_correlativo';
        $configRows = $this->pdo->query("SELECT clave, valor FROM configuracion WHERE clave IN ('$serieKey','$corrKey')")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $serie = $configRows[$serieKey] ?? '001';
        $corr  = (int)($configRows[$corrKey] ?? 1);
        $numeroComprobante = str_pad($corr, 8, '0', STR_PAD_LEFT);

        $data = [
            'total'      => $total,
            'tipo_pago'  => $_POST['tipo_pago'] ?? 'Efectivo',
            'usuario_id' => $_SESSION['nombre'] ?? 'vendedora',
            'tipo_comprobante' => $tipoComprobante,
            'serie_comprobante' => $serie,
            'numero_comprobante' => $numeroComprobante,
            'corr_key'   => $corrKey,   // para incrementar dentro de la transaccion
            'corr_val'   => $corr,
        ];
        $detalles = [];
        if (!empty($_POST['producto_id'])) {
            foreach ($_POST['producto_id'] as $i => $prodId) {
                $cant = (int)($_POST['cantidad'][$i] ?? 0);
                if ($prodId && $cant > 0) {
                    $detalles[] = [
                        'producto_id'     => $prodId,
                        'cantidad'        => $cant,
                        'precio_unitario' => (float)($_POST['precio_unitario'][$i] ?? 0),
                    ];
                }
            }
        }
        try {
            $ventaId = $this->model->crear($data, $detalles);
            header("Location: index.php?page=ventas.pos&msg=creada&id=$ventaId");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=ventas.pos&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function anular() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            try {
                $this->model->anular($id);
                header("Location: index.php?page=ventas&msg=anulada");
                exit();
            } catch (\Exception $e) {
                header("Location: index.php?page=ventas&error=" . urlencode($e->getMessage()));
                exit();
            }
        }
        header("Location: index.php?page=ventas");
        exit();
    }

    public function detalle() {
        if (isset($_GET['ajax']) && isset($_GET['id'])) {
            $detalle = $this->model->getDetalles((int)$_GET['id']);
            header('Content-Type: application/json');
            echo json_encode($detalle);
            exit();
        }
        header("Location: index.php?page=ventas");
        exit();
    }

    public function imprimir() {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { header("Location: index.php?page=ventas"); exit(); }
        $venta = $this->model->getById($id);
        if (!$venta) { header("Location: index.php?page=ventas"); exit(); }
        $detalle = $this->model->getDetalles($id);
        $configRows = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $config = $configRows;
        $tipo = $_GET['tipo'] ?? 'a4';
        header('Content-Type: text/html; charset=utf-8');
        require_once __DIR__ . '/../views/ventas/imprimir.php';
        exit();
    }
}
