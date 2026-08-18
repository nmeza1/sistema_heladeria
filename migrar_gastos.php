<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

try {
    echo "=== MIGRANDO MODULO DE GASTOS ===<br><br>";

    // =============================================
    // TABLA: gastos_categorias
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS `gastos_categorias` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nombre` VARCHAR(100) NOT NULL,
        `descripcion` VARCHAR(255) DEFAULT NULL,
        `color` VARCHAR(7) DEFAULT '#6b7280',
        `icono` VARCHAR(50) DEFAULT 'fas fa-receipt',
        `activo` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    echo "Tabla gastos_categorias creada/verificada<br>";

    // =============================================
    // TABLA: gastos
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS `gastos` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `categoria_id` INT NOT NULL,
        `descripcion` VARCHAR(255) NOT NULL,
        `monto` DECIMAL(10,2) NOT NULL,
        `fecha` DATE NOT NULL,
        `comprobante` VARCHAR(50) DEFAULT NULL,
        `proveedor` VARCHAR(200) DEFAULT NULL,
        `metodo_pago` ENUM('Efectivo','Yape','Plin','Tarjeta','Transferencia','Otro') DEFAULT 'Efectivo',
        `notas` TEXT DEFAULT NULL,
        `usuario_id` INT NOT NULL,
        `es_recurrente` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`categoria_id`) REFERENCES `gastos_categorias`(`id`) ON DELETE RESTRICT,
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE RESTRICT,
        INDEX `idx_gastos_fecha` (`fecha`),
        INDEX `idx_gastos_categoria` (`categoria_id`),
        INDEX `idx_gastos_usuario` (`usuario_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    echo "Tabla gastos creada/verificada<br>";

    // =============================================
    // CATEGORIAS PREDEFINIDAS
    // =============================================
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM gastos_categorias");
    $stmt->execute();
    $existen = (int)$stmt->fetchColumn();

    if ($existen == 0) {
        $pdo->exec("INSERT INTO `gastos_categorias` (`id`, `nombre`, `descripcion`, `color`, `icono`) VALUES
            (1, 'Luz', 'Pago de servicio de electricidad', '#f59e0b', 'fas fa-bolt'),
            (2, 'Agua', 'Pago de servicio de agua potable', '#3b82f6', 'fas fa-tint'),
            (3, 'Internet', 'Pago de servicio de internet', '#14b8a6', 'fas fa-wifi'),
            (4, 'Telefono', 'Pago de servicio telefónico', '#8b5cf6', 'fas fa-phone'),
            (5, 'Alquiler', 'Pago de alquiler del local', '#7c3aed', 'fas fa-building'),
            (6, 'Insumos', 'Compra de insumos y materia prima', '#10b981', 'fas fa-boxes'),
            (7, 'Mantenimiento', 'Gastos de mantenimiento y reparaciones', '#6366f1', 'fas fa-tools'),
            (8, 'Publicidad', 'Gastos de publicidad y marketing', '#ec4899', 'fas fa-ad'),
            (9, 'Transporte', 'Gastos de transporte y delivery', '#f97316', 'fas fa-truck'),
            (10, 'Utiles', 'Utiles de oficina y limpieza', '#6b7280', 'fas fa-eraser'),
            (11, 'Impuestos', 'Pago de impuestos y tributos', '#ef4444', 'fas fa-file-invoice'),
            (12, 'Sueldos', 'Pago de sueldos y planilla', '#06b6d4', 'fas fa-users'),
            (13, 'Otros', 'Otros gastos no categorizados', '#6b7280', 'fas fa-ellipsis-h')");
        echo "Categorias de gastos insertadas<br>";
    } else {
        echo "Categorias de gastos ya existentes ($existen encontradas)<br>";
    }

    // =============================================
    // ITEMS DEL MENU
    // =============================================
    $stmt = $pdo->query("SELECT COUNT(*) FROM menu_items WHERE ruta = 'gastos'");
    $existeMenu = (int)$stmt->fetchColumn();

    if ($existeMenu == 0) {
        $pdo->exec("INSERT IGNORE INTO `menu_items` (`titulo`, `icono`, `ruta`, `orden`, `visible`, `es_seccion`) VALUES
            ('GASTOS', NULL, NULL, 105, 1, 1),
            ('Gastos', 'fas fa-file-invoice-dollar', 'gastos', 106, 1, 0),
            ('Rpte. Gastos vs Ganancias', 'fas fa-chart-pie', 'gastos.reporte', 107, 1, 0)");
        echo "Items del menu insertados<br>";
    } else {
        echo "Items del menu ya existen<br>";
    }

    echo "<br><br>=== MIGRACION COMPLETADA EXITOSAMENTE ===";
    echo "<br><br><a href='index.php?page=gastos'>IR AL MODULO DE GASTOS</a>";

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
