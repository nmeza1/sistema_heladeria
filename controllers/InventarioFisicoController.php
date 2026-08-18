<?php
require_once __DIR__ . '/../helpers/Pagination.php';

class InventarioFisicoController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $socios = $this->pdo->query("SELECT ID_Socio, NombreSocio FROM Socios WHERE Activo = 1")->fetchAll();

        list($page, $perPage, $offset) = Pagination::getParams(20, 'if');
        $total = (int)$this->pdo->query("SELECT COUNT(*) FROM inventario_fisico")->fetchColumn();
        $totalPages = (int)ceil($total / $perPage);
        $baseUrl = 'index.php?page=inventario_fisico';
        $pagination = Pagination::render($page, $totalPages, $baseUrl, $total, $perPage, 'if');

        $inventarios = $this->pdo->prepare(
            "SELECT f.*, s.NombreSocio, u.nombre AS usuario_nombre
             FROM inventario_fisico f
             LEFT JOIN Socios s ON f.socio_id = s.ID_Socio
             LEFT JOIN Usuarios u ON f.usuario_id = u.id
             ORDER BY f.created_at DESC
             LIMIT ? OFFSET ?"
        );
        $inventarios->execute([$perPage, $offset]);
        $inventarios = $inventarios->fetchAll();

        require_once __DIR__ . '/../views/inventario_fisico/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=inventario_fisico");
            exit();
        }
        $socioId = $_POST['socio_id'] ?? null;
        $fecha = $_POST['fecha'] ?? date('Y-m-d');
        $obs = $_POST['observaciones'] ?? null;
        $userId = $_SESSION['usuario_id'] ?? 1;

        $this->pdo->prepare(
            "INSERT INTO inventario_fisico (socio_id, fecha, estado, usuario_id, observaciones)
             VALUES (?, ?, 'Abierto', ?, ?)"
        )->execute([$socioId, $fecha, $userId, $obs]);

        $invId = $this->pdo->lastInsertId();

        $productos = $this->pdo->prepare(
            "SELECT ID_Producto, StockActual FROM Productos WHERE Activo = 1 AND ControlaStock = 1" .
            ($socioId ? " AND ID_Socio = ?" : "")
        );
        $productos->execute($socioId ? [$socioId] : []);
        $productos = $productos->fetchAll();

        $stmtDet = $this->pdo->prepare(
            "INSERT INTO inventario_fisico_detalle (inventario_id, producto_id, stock_sistema, diferencia)
             VALUES (?, ?, ?, 0)"
        );
        foreach ($productos as $p) {
            $stmtDet->execute([$invId, $p['ID_Producto'], (int)$p['StockActual']]);
        }

        $this->pdo->prepare("UPDATE inventario_fisico SET total_productos = ? WHERE id = ?")
            ->execute([count($productos), $invId]);

        header("Location: index.php?page=inventario_fisico&msg=creado");
        exit();
    }

    public function cargar() {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { header('HTTP/1.1 400'); exit('ID requerido'); }

        $inv = $this->pdo->prepare("SELECT * FROM inventario_fisico WHERE id = ? AND estado = 'Abierto'");
        $inv->execute([$id]);
        $inv = $inv->fetch();
        if (!$inv) { header('HTTP/1.1 404'); exit('Inventario no encontrado o ya cerrado'); }

        $detalle = $this->pdo->prepare(
            "SELECT d.*, p.Nombre AS producto_nombre, p.Codigo, s.NombreSocio AS socio_nombre
             FROM inventario_fisico_detalle d
             JOIN Productos p ON d.producto_id = p.ID_Producto
             LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
             WHERE d.inventario_id = ?
             ORDER BY p.Nombre"
        );
        $detalle->execute([$id]);

        header('Content-Type: application/json');
        echo json_encode(['inventario' => $inv, 'detalle' => $detalle->fetchAll()]);
        exit();
    }

    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('HTTP/1.1 405'); exit('Metodo no permitido');
        }
        $invId = (int)($_POST['inventario_id'] ?? 0);
        $detId = (int)($_POST['detalle_id'] ?? 0);
        $stockFisico = (int)($_POST['stock_fisico'] ?? 0);

        $det = $this->pdo->prepare(
            "SELECT d.*, f.estado FROM inventario_fisico_detalle d
             JOIN inventario_fisico f ON d.inventario_id = f.id
             WHERE d.id = ? AND d.inventario_id = ?"
        );
        $det->execute([$detId, $invId]);
        $det = $det->fetch();
        if (!$det || $det['estado'] !== 'Abierto') {
            header('HTTP/1.1 400'); exit('Registro no disponible o inventario cerrado');
        }

        $diferencia = $stockFisico - (int)$det['stock_sistema'];
        $this->pdo->prepare(
            "UPDATE inventario_fisico_detalle SET stock_fisico = ?, diferencia = ? WHERE id = ?"
        )->execute([$stockFisico, $diferencia, $detId]);

        $conDiff = $this->pdo->prepare(
            "SELECT COUNT(*) FROM inventario_fisico_detalle WHERE inventario_id = ? AND diferencia != 0"
        );
        $conDiff->execute([$invId]);
        $this->pdo->prepare("UPDATE inventario_fisico SET total_con_diferencia = ? WHERE id = ?")
            ->execute([(int)$conDiff->fetchColumn(), $invId]);

        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'diferencia' => $diferencia]);
        exit();
    }

    public function cerrar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=inventario_fisico");
            exit();
        }
        $invId = (int)($_POST['id'] ?? 0);

        $inv = $this->pdo->prepare("SELECT * FROM inventario_fisico WHERE id = ? AND estado = 'Abierto'");
        $inv->execute([$invId]);
        $inv = $inv->fetch();
        if (!$inv) { header("Location: index.php?page=inventario_fisico&error=no_abierto"); exit(); }

        $detalles = $this->pdo->prepare(
            "SELECT * FROM inventario_fisico_detalle WHERE inventario_id = ? AND diferencia != 0 AND ajustado = 0"
        );
        $detalles->execute([$invId]);
        $detalles = $detalles->fetchAll();

        $userId = $_SESSION['usuario_id'] ?? 1;
        $ajustados = 0;

        $this->pdo->beginTransaction();
        try {
            foreach ($detalles as $d) {
                $ajuste = $d['diferencia'];
                $tipo = $ajuste > 0 ? 'Entrada' : 'Salida';
                $cant = abs($ajuste);

                $this->pdo->prepare("UPDATE Productos SET StockActual = StockActual + ? WHERE ID_Producto = ?")
                    ->execute([$ajuste, $d['producto_id']]);

                $this->pdo->prepare(
                    "INSERT INTO inventariomovimientos (ID_Producto, ID_Usuario, Tipo, Cantidad, StockAntes, StockDespues, Nota)
                     VALUES (?, ?, 'Ajuste', ?, ?, ?, ?)"
                )->execute([
                    $d['producto_id'], $userId, $cant,
                    $d['stock_sistema'], $d['stock_sistema'] + $ajuste,
                    "Ajuste por inventario fisico #{$invId}"
                ]);

                $this->pdo->prepare("UPDATE inventario_fisico_detalle SET ajustado = 1 WHERE id = ?")
                    ->execute([$d['id']]);
                $ajustados++;
            }

            $this->pdo->prepare("UPDATE inventario_fisico SET estado = 'Cerrado' WHERE id = ?")
                ->execute([$invId]);

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            header("Location: index.php?page=inventario_fisico&error=error_ajuste");
            exit();
        }

        header("Location: index.php?page=inventario_fisico&msg=cerrado&ajustados=$ajustados");
        exit();
    }

    public function detalle() {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { header("Location: index.php?page=inventario_fisico"); exit(); }

        $inv = $this->pdo->prepare(
            "SELECT f.*, s.NombreSocio, u.nombre AS usuario_nombre
             FROM inventario_fisico f
             LEFT JOIN Socios s ON f.socio_id = s.ID_Socio
             LEFT JOIN Usuarios u ON f.usuario_id = u.id
             WHERE f.id = ?"
        );
        $inv->execute([$id]);
        $inv = $inv->fetch();
        if (!$inv) { header("Location: index.php?page=inventario_fisico"); exit(); }

        $detalle = $this->pdo->prepare(
            "SELECT d.*, p.Nombre AS producto_nombre, p.Codigo, p.PrecioCosto, s.NombreSocio AS socio_nombre
             FROM inventario_fisico_detalle d
             JOIN Productos p ON d.producto_id = p.ID_Producto
             LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
             WHERE d.inventario_id = ?
             ORDER BY ABS(d.diferencia) DESC, p.Nombre"
        );
        $detalle->execute([$id]);
        $detalle = $detalle->fetchAll();

        header('Content-Type: application/json');
        echo json_encode(['inventario' => $inv, 'detalle' => $detalle]);
        exit();
    }

    public function eliminar() {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $inv = $this->pdo->prepare("SELECT estado FROM inventario_fisico WHERE id = ?");
            $inv->execute([$id]);
            $inv = $inv->fetch();
            if ($inv && $inv['estado'] === 'Abierto') {
                $this->pdo->prepare("DELETE FROM inventario_fisico_detalle WHERE inventario_id = ?")->execute([$id]);
                $this->pdo->prepare("DELETE FROM inventario_fisico WHERE id = ?")->execute([$id]);
            }
        }
        header("Location: index.php?page=inventario_fisico&msg=eliminado");
        exit();
    }

    public function exportar() {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { header("Location: index.php?page=inventario_fisico"); exit(); }

        $inv = $this->pdo->prepare(
            "SELECT f.*, s.NombreSocio, u.nombre AS usuario_nombre
             FROM inventario_fisico f
             LEFT JOIN Socios s ON f.socio_id = s.ID_Socio
             LEFT JOIN Usuarios u ON f.usuario_id = u.id
             WHERE f.id = ?"
        );
        $inv->execute([$id]);
        $inv = $inv->fetch();

        $detalle = $this->pdo->prepare(
            "SELECT d.*, p.Nombre AS producto_nombre, p.Codigo, p.PrecioCosto
             FROM inventario_fisico_detalle d
             JOIN Productos p ON d.producto_id = p.ID_Producto
             WHERE d.inventario_id = ?
             ORDER BY p.Nombre"
        );
        $detalle->execute([$id]);

        header('Content-Type: application/vnd.ms-excel');
        header("Content-Disposition: attachment; filename=inventario_fisico_{$id}.xls");
        echo '<table border="1">';
        echo '<tr><th colspan="7" style="background:#0f1d35; color:#fff; font-size:14px;">INVENTARIO FISICO #' . $id . '</th></tr>';
        echo '<tr><td colspan="2"><b>Socio:</b> ' . htmlspecialchars($inv['NombreSocio'] ?? 'Todos') . '</td>';
        echo '<td colspan="2"><b>Fecha:</b> ' . $inv['fecha'] . '</td>';
        echo '<td colspan="3"><b>Estado:</b> ' . $inv['estado'] . '</td></tr>';
        echo '<tr style="background:#e8f5e9;"><td colspan="2"><b>Total Productos:</b> ' . $inv['total_productos'] . '</td>';
        echo '<td colspan="2"><b>Con Diferencia:</b> ' . $inv['total_con_diferencia'] . '</td>';
        echo '<td colspan="3"><b>Valor Diferencia:</b> S/ ' . number_format(array_reduce(iterator_to_array($detalle), function($c, $d) { return $c + ($d['diferencia'] * (float)$d['PrecioCosto']); }, 0), 2) . '</td></tr>';
        echo '<tr style="background:#0f1d35; color:#fff;"><th>#</th><th>Producto</th><th>Stock Sistema</th><th>Stock Fisico</th><th>Diferencia</th><th>Costo Unit.</th><th>Valor Diferencia</th></tr>';
        $i = 1;
        $detalle->execute([$id]);
        foreach ($detalle as $d) {
            $color = $d['diferencia'] > 0 ? '#e8f5e9' : ($d['diferencia'] < 0 ? '#ffebee' : '#fff');
            echo "<tr style='background:$color;'>";
            echo "<td>$i</td>";
            echo "<td>" . htmlspecialchars($d['producto_nombre']) . "</td>";
            echo "<td style='text-align:right;'>{$d['stock_sistema']}</td>";
            echo "<td style='text-align:right;'>" . ($d['stock_fisico'] !== null ? $d['stock_fisico'] : '-') . "</td>";
            echo "<td style='text-align:right; font-weight:600;'>" . ($d['diferencia'] > 0 ? '+' : '') . "{$d['diferencia']}</td>";
            echo "<td style='text-align:right;'>S/ " . number_format((float)$d['PrecioCosto'], 2) . "</td>";
            echo "<td style='text-align:right;'>S/ " . number_format($d['diferencia'] * (float)$d['PrecioCosto'], 2) . "</td>";
            echo "</tr>";
            $i++;
        }
        echo '</table>';
        exit();
    }
}
