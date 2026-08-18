<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class StockController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $desde = $_GET['desde'] ?? null;
        $hasta = $_GET['hasta'] ?? null;
        $producto_id = $_GET['producto_id'] ?? null;
        $tipo = $_GET['tipo'] ?? null;
        $socio_id = $_GET['socio_id'] ?? null;
        list($page, $perPage, $offset) = Pagination::getParams(50);

        $where = $this->buildWhere($desde, $hasta, $producto_id, $tipo, $socio_id);

        $countSql = "SELECT COUNT(*) FROM inventariomovimientos m
                     LEFT JOIN Productos p ON m.ID_Producto = p.ID_Producto" . ($where ? " WHERE $where[sql]" : "");
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($where ? $where['params'] : []);
        $total = (int)$stmtCount->fetchColumn();
        $totalPages = (int)ceil($total / $perPage);

        $sql = "SELECT m.*, p.Nombre AS producto_nombre, p.ID_Socio, s.NombreSocio AS socio_nombre, u.nombre AS usuario_nombre
                FROM inventariomovimientos m
                LEFT JOIN Productos p ON m.ID_Producto = p.ID_Producto
                LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
                LEFT JOIN Usuarios u ON m.ID_Usuario = u.id" .
                ($where ? " WHERE {$where['sql']}" : "") .
                " ORDER BY m.FechaHora DESC LIMIT $perPage OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($where ? $where['params'] : []);
        $movimientos = $stmt->fetchAll();

        $baseUrl = 'index.php?page=stock'
            . ($desde ? '&desde=' . urlencode($desde) : '')
            . ($hasta ? '&hasta=' . urlencode($hasta) : '')
            . ($producto_id ? '&producto_id=' . urlencode($producto_id) : '')
            . ($tipo ? '&tipo=' . urlencode($tipo) : '')
            . ($socio_id ? '&socio_id=' . urlencode($socio_id) : '');
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage);

        $productos = $this->getProductos($socio_id);
        $socios = $this->pdo->query("SELECT * FROM Socios WHERE Activo = 1 ORDER BY NombreSocio")->fetchAll();
        $resumen = $this->getResumen($desde, $hasta, $producto_id, $tipo, $socio_id);

        require_once __DIR__ . '/../views/stock/index.php';
    }

    public function exportar() {
        $desde = $_GET['desde'] ?? null;
        $hasta = $_GET['hasta'] ?? null;
        $producto_id = $_GET['producto_id'] ?? null;
        $tipo = $_GET['tipo'] ?? null;
        $socio_id = $_GET['socio_id'] ?? null;
        $formato = $_GET['formato'] ?? 'excel';

        $movimientos = $this->getMovimientosAll($desde, $hasta, $producto_id, $tipo, $socio_id);
        $resumen = $this->getResumen($desde, $hasta, $producto_id, $tipo, $socio_id);
        $socios = $this->pdo->query("SELECT * FROM Socios WHERE Activo = 1")->fetchAll();
        $sociosMap = [];
        foreach ($socios as $s) $sociosMap[$s['ID_Socio']] = $s['NombreSocio'];

        if ($formato === 'excel') {
            $this->exportarExcel($movimientos, $resumen, $sociosMap, $desde, $hasta);
        } else {
            $this->exportarPdf($movimientos, $resumen, $sociosMap, $desde, $hasta);
        }
    }

    private function buildWhere($desde, $hasta, $producto_id, $tipo, $socio_id) {
        $params = [];
        $conditions = [];
        if ($desde) { $conditions[] = "DATE(m.FechaHora) >= ?"; $params[] = $desde; }
        if ($hasta) { $conditions[] = "DATE(m.FechaHora) <= ?"; $params[] = $hasta; }
        if ($producto_id) { $conditions[] = "m.ID_Producto = ?"; $params[] = $producto_id; }
        if ($tipo && $tipo !== 'todos') { $conditions[] = "m.Tipo = ?"; $params[] = $tipo; }
        if ($socio_id && $socio_id !== '0') { $conditions[] = "p.ID_Socio = ?"; $params[] = $socio_id; }
        if (empty($conditions)) return null;
        return ['sql' => implode(' AND ', $conditions), 'params' => $params];
    }

    private function getMovimientosAll($desde, $hasta, $producto_id, $tipo, $socio_id) {
        $sql = "SELECT m.*, p.Nombre AS producto_nombre, p.ID_Socio, s.NombreSocio AS socio_nombre, u.nombre AS usuario_nombre
                FROM inventariomovimientos m
                LEFT JOIN Productos p ON m.ID_Producto = p.ID_Producto
                LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
                LEFT JOIN Usuarios u ON m.ID_Usuario = u.id";
        $where = $this->buildWhere($desde, $hasta, $producto_id, $tipo, $socio_id);
        if ($where) { $sql .= " WHERE {$where['sql']}"; }
        $sql .= " ORDER BY m.FechaHora DESC LIMIT 2000";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($where['params'] ?? []);
        return $stmt->fetchAll();
    }

    private function getProductos($socio_id = null) {
        $sql = "SELECT p.ID_Producto, p.Nombre, p.StockActual, p.ID_Socio, s.NombreSocio
                FROM Productos p
                LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
                WHERE p.ControlaStock = 1 AND p.Activo = 1";
        $params = [];
        if ($socio_id && $socio_id !== '0') {
            $sql .= " AND p.ID_Socio = ?";
            $params[] = $socio_id;
        }
        $sql .= " ORDER BY s.NombreSocio, p.Nombre";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function getResumen($desde, $hasta, $producto_id, $tipo, $socio_id) {
        $sql = "SELECT
                    COUNT(*) as total_movimientos,
                    SUM(CASE WHEN m.Tipo = 'Entrada' THEN m.Cantidad ELSE 0 END) as total_entradas,
                    SUM(CASE WHEN m.Tipo = 'Salida' THEN m.Cantidad ELSE 0 END) as total_salidas,
                    SUM(CASE WHEN m.Tipo = 'Venta' THEN m.Cantidad ELSE 0 END) as total_ventas,
                    SUM(CASE WHEN m.Tipo = 'Ajuste' THEN m.Cantidad ELSE 0 END) as total_ajustes
                FROM inventariomovimientos m
                LEFT JOIN Productos p ON m.ID_Producto = p.ID_Producto";
        $params = [];
        $where = [];
        if ($desde) { $where[] = "DATE(m.FechaHora) >= ?"; $params[] = $desde; }
        if ($hasta) { $where[] = "DATE(m.FechaHora) <= ?"; $params[] = $hasta; }
        if ($producto_id) { $where[] = "m.ID_Producto = ?"; $params[] = $producto_id; }
        if ($tipo && $tipo !== 'todos') { $where[] = "m.Tipo = ?"; $params[] = $tipo; }
        if ($socio_id && $socio_id !== '0') { $where[] = "p.ID_Socio = ?"; $params[] = $socio_id; }
        if ($where) { $sql .= " WHERE " . implode(' AND ', $where); }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function agregar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=productos");
            exit();
        }
        $this->registrarMovimiento($_POST['producto_id'], 'Entrada', $_POST['cantidad'], $_POST['motivo'] ?? 'Ingreso de stock');
        header("Location: index.php?page=productos&msg=stock_agregado");
        exit();
    }

    public function quitar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=productos");
            exit();
        }
        $this->registrarMovimiento($_POST['producto_id'], 'Salida', $_POST['cantidad'], $_POST['motivo'] ?? 'Salida');
        header("Location: index.php?page=productos&msg=stock_quitado");
        exit();
    }

    private function registrarMovimiento($productoId, $tipo, $cantidad, $motivo) {
        $this->pdo->beginTransaction();
        try {
            $prod = $this->pdo->prepare("SELECT StockActual FROM Productos WHERE ID_Producto = ?");
            $prod->execute([$productoId]);
            $producto = $prod->fetch();
            if (!$producto) throw new \Exception('Producto no encontrado');

            $stockAntes = (int)$producto['StockActual'];
            $delta = ($tipo === 'Entrada') ? abs((int)$cantidad) : -abs((int)$cantidad);
            $nuevoStock = $stockAntes + $delta;
            if ($nuevoStock < 0) throw new \Exception('Stock no puede ser negativo');

            $this->pdo->prepare("UPDATE Productos SET StockActual = ? WHERE ID_Producto = ?")
                ->execute([$nuevoStock, $productoId]);

            $this->pdo->prepare(
                "INSERT INTO inventariomovimientos (ID_Producto, ID_Usuario, Tipo, Cantidad, StockAntes, StockDespues, Nota)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $productoId, $_SESSION['usuario_id'],
                $tipo, abs((int)$cantidad), $stockAntes, $nuevoStock, $motivo
            ]);

            $this->pdo->commit();
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function exportarExcel($movimientos, $resumen, $sociosMap, $desde, $hasta) {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="kardex_stock_' . date('Y-m-d') . '.xls"');
        echo '<table border="1">';
        echo '<tr><th colspan="8" style="background:#0f1d35; color:#fff; font-size:14px;">KARDEX DE INVENTARIO</th></tr>';
        echo '<tr><td colspan="2"><b>Desde:</b> ' . ($desde ?: 'Todas') . '</td><td colspan="2"><b>Hasta:</b> ' . ($hasta ?: 'Todas') . '</td><td colspan="4"><b>Fecha reporte:</b> ' . date('d/m/Y H:i') . '</td></tr>';
        echo '<tr style="background:#e8f5e9;"><td><b>Total Entradas</b></td><td>' . ($resumen['total_entradas'] ?? 0) . '</td><td><b>Total Salidas</b></td><td>' . ($resumen['total_salidas'] ?? 0) . '</td><td><b>Total Ventas</b></td><td>' . ($resumen['total_ventas'] ?? 0) . '</td><td><b>Movimientos</b></td><td>' . ($resumen['total_movimientos'] ?? 0) . '</td></tr>';
        echo '<tr style="background:#0f1d35; color:#fff;"><th>#</th><th>Fecha</th><th>Producto</th><th>Socio</th><th>Tipo</th><th>Cantidad</th><th>Stock Antes</th><th>Stock Despues</th></tr>';
        foreach ($movimientos as $m) {
            $color = match($m['Tipo']) { 'Entrada' => '#e8f5e9', 'Salida' => '#ffebee', 'Venta' => '#fff3e0', default => '#fff' };
            echo "<tr style='background:$color;'>";
            echo "<td>{$m['ID_Mov']}</td>";
            echo "<td>" . date('d/m/Y H:i', strtotime($m['FechaHora'])) . "</td>";
            echo "<td>" . htmlspecialchars($m['producto_nombre'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($m['socio_nombre'] ?? '') . "</td>";
            echo "<td>{$m['Tipo']}</td>";
            echo "<td>{$m['Cantidad']}</td>";
            echo "<td>{$m['StockAntes']}</td>";
            echo "<td>{$m['StockDespues']}</td>";
            echo "</tr>";
        }
        echo '</table>';
        exit();
    }

    private function exportarPdf($movimientos, $resumen, $sociosMap, $desde, $hasta) {
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="kardex_stock_' . date('Y-m-d') . '.html"');
        ?>
        <!DOCTYPE html>
        <html><head><meta charset="UTF-8"><title>Kardex de Inventario</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; }
            h1 { font-size: 16px; color: #0f1d35; margin-bottom: 5px; }
            .info { color: #666; margin-bottom: 10px; }
            .resumen { display: flex; gap: 12px; margin-bottom: 12px; }
            .resumen .box { background: #f5f5f5; border: 1px solid #ddd; border-radius: 6px; padding: 8px 14px; text-align: center; }
            .resumen .box b { display: block; font-size: 14px; color: #0f1d35; }
            table { width: 100%; border-collapse: collapse; }
            th { background: #0f1d35; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
            td { padding: 5px 8px; border-bottom: 1px solid #eee; font-size: 10px; }
            tr:nth-child(even) { background: #fafafa; }
            .badge { padding: 2px 6px; border-radius: 4px; font-size: 9px; color: #fff; }
            .b-entrada { background: #4caf50; }
            .b-salida { background: #f44336; }
            .b-venta { background: #ff9800; }
            .b-ajuste { background: #2196f3; }
            .b-compra { background: #9c27b0; }
        </style></head><body>
        <h1>KARDEX DE INVENTARIO</h1>
        <div class="info">Periodo: <?= $desde ?: 'Inicio' ?> - <?= $hasta ?: 'Fin' ?> | Generado: <?= date('d/m/Y H:i') ?></div>
        <div class="resumen">
            <div class="box"><b><?= $resumen['total_movimientos'] ?? 0 ?></b>Movimientos</div>
            <div class="box"><b><?= $resumen['total_entradas'] ?? 0 ?></b>Entradas</div>
            <div class="box"><b><?= $resumen['total_salidas'] ?? 0 ?></b>Salidas</div>
            <div class="box"><b><?= $resumen['total_ventas'] ?? 0 ?></b>Ventas</div>
        </div>
        <table>
            <tr><th>#</th><th>Fecha</th><th>Producto</th><th>Socio</th><th>Tipo</th><th>Cantidad</th><th>Stock Ant.</th><th>Stock Act.</th><th>Nota</th></tr>
            <?php foreach ($movimientos as $m): ?>
            <tr>
                <td><?= $m['ID_Mov'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($m['FechaHora'])) ?></td>
                <td><?= htmlspecialchars($m['producto_nombre'] ?? '') ?></td>
                <td><?= htmlspecialchars($m['socio_nombre'] ?? '') ?></td>
                <td><span class="badge b-<?= strtolower($m['Tipo']) ?>"><?= $m['Tipo'] ?></span></td>
                <td><?= $m['Cantidad'] ?></td>
                <td><?= $m['StockAntes'] ?></td>
                <td><?= $m['StockDespues'] ?></td>
                <td><?= htmlspecialchars($m['Nota'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        </body></html>
        <?php
        exit();
    }
}
