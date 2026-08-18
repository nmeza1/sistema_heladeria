<?php
require_once __DIR__ . '/../config/database.php';

class DashboardController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        // Verificar acceso al menu
        require_once __DIR__ . '/../models/MenuItem.php';
        $menuModel = new MenuItem($this->pdo);
        $visible = $menuModel->getVisible($_SESSION['rol_id'] ?? null);
        $acceso = false;
        foreach ($visible as $item) {
            if ($item['ruta'] === 'dashboard') { $acceso = true; break; }
        }
        if (!$acceso) {
            $primera = '';
            foreach ($visible as $item) {
                if (!$item['es_seccion'] && $item['ruta']) { $primera = $item['ruta']; break; }
            }
            header("Location: index.php?page=" . ($primera ?: 'login'));
            exit();
        }

        // Ventas del dia por socio
        $stmt = $this->pdo->query(
            "SELECT s.NombreSocio, COALESCE(SUM(dv.PrecioVendido * dv.Cantidad), 0) as total, COUNT(DISTINCT v.ID_Venta) as cantidad
             FROM Socios s
             LEFT JOIN DetalleVenta dv ON s.ID_Socio = dv.ID_Socio
             LEFT JOIN Ventas v ON dv.ID_Venta = v.ID_Venta AND DATE(v.FechaHora) = CURDATE() AND v.Estado = 'Completada'
             GROUP BY s.ID_Socio, s.NombreSocio"
        );
        $ventasSocios = $stmt->fetchAll();

        // Total general del dia
        $stmt = $this->pdo->query(
            "SELECT COALESCE(SUM(TotalGeneral), 0) as total, COUNT(*) as cantidad
             FROM Ventas WHERE DATE(FechaHora) = CURDATE() AND Estado = 'Completada'"
        );
        $ventasHoy = $stmt->fetch();

        // Ventas de ayer (comparativa)
        $stmt = $this->pdo->query(
            "SELECT COALESCE(SUM(TotalGeneral), 0) as total, COUNT(*) as cantidad
             FROM Ventas WHERE DATE(FechaHora) = CURDATE() - INTERVAL 1 DAY AND Estado = 'Completada'"
        );
        $ventasAyer = $stmt->fetch();

        // Ventas del mes actual
        $stmt = $this->pdo->query(
            "SELECT COALESCE(SUM(TotalGeneral), 0) as total, COUNT(*) as cantidad
             FROM Ventas WHERE MONTH(FechaHora) = MONTH(CURDATE()) AND YEAR(FechaHora) = YEAR(CURDATE()) AND Estado = 'Completada'"
        );
        $ventasMes = $stmt->fetch();

        // Metodos de pago del dia
        $stmt = $this->pdo->query(
            "SELECT MetodoPago, COUNT(*) as cantidad, COALESCE(SUM(TotalGeneral), 0) as total
             FROM Ventas WHERE DATE(FechaHora) = CURDATE() AND Estado = 'Completada'
             GROUP BY MetodoPago ORDER BY total DESC"
        );
        $metodosPago = $stmt->fetchAll();

        // Tendencia ultimos 7 dias
        $stmt = $this->pdo->query(
            "SELECT DATE(FechaHora) as fecha, COALESCE(SUM(TotalGeneral), 0) as total, COUNT(*) as cantidad
             FROM Ventas WHERE FechaHora >= CURDATE() - INTERVAL 6 DAY AND Estado = 'Completada'
             GROUP BY DATE(FechaHora) ORDER BY fecha ASC"
        );
        $ventas7dias = $stmt->fetchAll();

        // Top productos mas vendidos hoy
        $stmt = $this->pdo->query(
            "SELECT p.Nombre, SUM(dv.Cantidad) as total_vendido, SUM(dv.PrecioVendido * dv.Cantidad) as total_soles
             FROM DetalleVenta dv
             JOIN Productos p ON dv.ID_Producto = p.ID_Producto
             JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
             WHERE v.Estado = 'Completada' AND DATE(v.FechaHora) = CURDATE()
             GROUP BY dv.ID_Producto
             ORDER BY total_vendido DESC
             LIMIT 10"
        );
        $productosTop = $stmt->fetchAll();

        // Stock critico (solo los que controlan stock)
        $stmt = $this->pdo->query(
            "SELECT p.Nombre, p.StockActual, s.NombreSocio as socio
             FROM Productos p
             JOIN Socios s ON p.ID_Socio = s.ID_Socio
             WHERE p.ControlaStock = 1 AND p.StockActual <= 10 AND p.Activo = 1
             ORDER BY p.StockActual ASC LIMIT 10"
        );
        $stockCritico = $stmt->fetchAll();

        // Productos mas vendidos por socio (hoy)
        $stmt = $this->pdo->query(
            "SELECT s.NombreSocio, p.Nombre as Producto, SUM(dv.Cantidad) as Cantidad
             FROM DetalleVenta dv
             JOIN Ventas v ON dv.ID_Venta = v.ID_Venta
             JOIN Productos p ON dv.ID_Producto = p.ID_Producto
             JOIN Socios s ON dv.ID_Socio = s.ID_Socio
             WHERE v.Estado = 'Completada' AND DATE(v.FechaHora) = CURDATE()
             GROUP BY s.NombreSocio, dv.ID_Producto
             ORDER BY Cantidad DESC LIMIT 10"
        );
        $topPorSocio = $stmt->fetchAll();

        $totalHoy = $ventasHoy['total'] ?? 0;

        require_once __DIR__ . '/../views/dashboard/index.php';
    }
}
