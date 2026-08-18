<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS heladeria_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE heladeria_db");

    // DROP en orden inverso de dependencias
    $tables = [
        'taller_historial_etapas', 'taller_cintas', 'detalle_presupuestos', 'presupuestos',
        'historial_precios', 'precios_producto', 'listas_precio',
        'asiento_detalles', 'asientos_contables', 'plan_cuentas',
        'caja_egresos', 'caja',
        'notificaciones', 'plantillas_notificacion', 'config_notificaciones',
        'compras', 'detalle_compras',
        'garantias', 'ordenes_trabajo', 'examenes',
        'medidas_cliente',
        'DetalleVenta', 'Ventas',
        'InventarioMovimientos',
        'Productos', 'Categorias', 'Socios', 'Proveedores', 'Sucursales',
        'usuario_permisos', 'Usuarios', 'Roles',
        'audit_logs', 'menu_items', 'configuracion'
    ];
    foreach ($tables as $t) {
        $pdo->exec("DROP TABLE IF EXISTS `$t`");
    }

    // =============================================
    // TABLAS BASE
    // =============================================

    $pdo->exec("CREATE TABLE Socios (
        ID_Socio INT AUTO_INCREMENT PRIMARY KEY,
        NombreSocio VARCHAR(100) NOT NULL,
        Activo TINYINT(1) DEFAULT 1,
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE Roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(50) NOT NULL UNIQUE,
        descripcion VARCHAR(200),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE Categorias (
        ID_Categoria INT AUTO_INCREMENT PRIMARY KEY,
        NombreCategoria VARCHAR(100) NOT NULL,
        descripcion VARCHAR(255),
        Activo TINYINT(1) DEFAULT 1
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE Sucursales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        direccion VARCHAR(255),
        telefono VARCHAR(20),
        ciudad VARCHAR(100),
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE Proveedores (
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa VARCHAR(200) NOT NULL,
        ruc VARCHAR(20),
        contacto VARCHAR(100),
        telefono VARCHAR(20),
        email VARCHAR(150),
        direccion VARCHAR(255),
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE Productos (
        ID_Producto INT AUTO_INCREMENT PRIMARY KEY,
        Nombre VARCHAR(150) NOT NULL,
        Precio DECIMAL(10,2) NOT NULL DEFAULT 0,
        ID_Categoria INT,
        ID_Socio INT NOT NULL,
        ControlaStock TINYINT(1) DEFAULT 0,
        StockActual INT DEFAULT 0,
        StockMinimo INT DEFAULT 5,
        Codigo VARCHAR(50) UNIQUE,
        Descripcion TEXT,
        ProveedorId INT,
        Imagen VARCHAR(255),
        Activo TINYINT(1) DEFAULT 1,
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ID_Categoria) REFERENCES Categorias(ID_Categoria) ON DELETE SET NULL,
        FOREIGN KEY (ID_Socio) REFERENCES Socios(ID_Socio),
        FOREIGN KEY (ProveedorId) REFERENCES Proveedores(id) ON DELETE SET NULL,
        INDEX idx_socio (ID_Socio),
        INDEX idx_categoria (ID_Categoria),
        INDEX idx_stock (ControlaStock)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE Usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100),
        password_hash VARCHAR(255) NOT NULL,
        rol_id INT DEFAULT 2,
        activo TINYINT(1) DEFAULT 1,
        ultimo_login DATETIME,
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (rol_id) REFERENCES Roles(id)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE usuario_permisos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        pagina VARCHAR(100) NOT NULL,
        UNIQUE KEY uk_usuario_pagina (usuario_id, pagina),
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // =============================================
    // TABLAS DE VENTAS
    // =============================================

    $pdo->exec("CREATE TABLE Caja (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sucursal_id INT DEFAULT 1,
        usuario_id INT NOT NULL,
        monto_inicial DECIMAL(10,2) DEFAULT 0.00,
        monto_efectivo DECIMAL(10,2) DEFAULT 0.00,
        monto_yape DECIMAL(10,2) DEFAULT 0.00,
        monto_plin DECIMAL(10,2) DEFAULT 0.00,
        monto_tarjeta DECIMAL(10,2) DEFAULT 0.00,
        monto_final DECIMAL(10,2),
        total_ventas DECIMAL(10,2) DEFAULT 0.00,
        total_egresos DECIMAL(10,2) DEFAULT 0.00,
        estado ENUM('Abierta','Cerrada') DEFAULT 'Abierta',
        observaciones TEXT,
        fecha_apertura DATETIME DEFAULT CURRENT_TIMESTAMP,
        fecha_cierre DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id),
        FOREIGN KEY (sucursal_id) REFERENCES Sucursales(id)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE CajaEgresos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        caja_id INT NOT NULL,
        usuario_id INT NOT NULL,
        concepto VARCHAR(255) NOT NULL,
        monto DECIMAL(10,2) NOT NULL,
        tipo ENUM('Egreso','Ingreso') DEFAULT 'Egreso',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (caja_id) REFERENCES Caja(id),
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE Ventas (
        ID_Venta INT AUTO_INCREMENT PRIMARY KEY,
        FechaHora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        TotalGeneral DECIMAL(10,2) NOT NULL DEFAULT 0,
        MetodoPago VARCHAR(50) NOT NULL DEFAULT 'Efectivo',
        UsuarioVendedor VARCHAR(100) NOT NULL,
        Estado VARCHAR(20) DEFAULT 'Completada',
        CajaId INT,
        SucursalId INT DEFAULT 1,
        Observaciones TEXT,
        INDEX idx_fecha (FechaHora),
        INDEX idx_estado (Estado),
        FOREIGN KEY (CajaId) REFERENCES Caja(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE DetalleVenta (
        ID_Detalle INT AUTO_INCREMENT PRIMARY KEY,
        ID_Venta INT NOT NULL,
        ID_Producto INT NOT NULL,
        Cantidad INT NOT NULL DEFAULT 1,
        PrecioVendido DECIMAL(10,2) NOT NULL DEFAULT 0,
        ID_Socio INT NOT NULL,
        FOREIGN KEY (ID_Venta) REFERENCES Ventas(ID_Venta) ON DELETE CASCADE,
        FOREIGN KEY (ID_Producto) REFERENCES Productos(ID_Producto),
        FOREIGN KEY (ID_Socio) REFERENCES Socios(ID_Socio),
        INDEX idx_venta (ID_Venta),
        INDEX idx_socio (ID_Socio)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE InventarioMovimientos (
        ID_Mov INT AUTO_INCREMENT PRIMARY KEY,
        ID_Producto INT NOT NULL,
        FechaHora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        Cantidad INT NOT NULL,
        Tipo VARCHAR(20) NOT NULL,
        Nota VARCHAR(255),
        ID_Usuario INT,
        StockAntes INT,
        StockDespues INT,
        FOREIGN KEY (ID_Producto) REFERENCES Productos(ID_Producto),
        FOREIGN KEY (ID_Usuario) REFERENCES Usuarios(id),
        INDEX idx_producto (ID_Producto)
    ) ENGINE=InnoDB");

    // =============================================
    // TABLAS DE COMPRAS
    // =============================================

    $pdo->exec("CREATE TABLE Compras (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sucursal_id INT DEFAULT 1,
        numero_orden VARCHAR(30) UNIQUE,
        proveedor_id INT NOT NULL,
        usuario_id INT NOT NULL,
        subtotal DECIMAL(10,2) DEFAULT 0.00,
        igv DECIMAL(10,2) DEFAULT 0.00,
        total DECIMAL(10,2) DEFAULT 0.00,
        estado ENUM('Pendiente','Recibida','Parcial','Anulada') DEFAULT 'Pendiente',
        tipo_pago VARCHAR(50) DEFAULT 'Efectivo',
        fecha_compra DATE,
        observaciones TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (proveedor_id) REFERENCES Proveedores(id),
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE DetalleCompras (
        id INT AUTO_INCREMENT PRIMARY KEY,
        compra_id INT NOT NULL,
        producto_id INT NULL,
        cantidad INT NOT NULL,
        precio_unitario DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (compra_id) REFERENCES Compras(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES Productos(ID_Producto)
    ) ENGINE=InnoDB");

    // =============================================
    // TABLAS DE PRECIOS
    // =============================================

    $pdo->exec("CREATE TABLE ListasPrecio (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        tipo ENUM('General','Porcentual') DEFAULT 'General',
        valor_porcentaje DECIMAL(5,2) DEFAULT 0.00,
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE PreciosProducto (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lista_id INT NOT NULL,
        producto_id INT NOT NULL,
        precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (lista_id) REFERENCES ListasPrecio(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES Productos(ID_Producto) ON DELETE CASCADE,
        UNIQUE KEY unique_precio (lista_id, producto_id)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE HistorialPrecios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        producto_id INT NOT NULL,
        lista_id INT,
        precio_anterior DECIMAL(10,2) DEFAULT 0.00,
        precio_nuevo DECIMAL(10,2) NOT NULL,
        tipo_cambio ENUM('Manual','Sistema','Lista') DEFAULT 'Manual',
        motivo VARCHAR(255),
        usuario_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (producto_id) REFERENCES Productos(ID_Producto) ON DELETE CASCADE,
        FOREIGN KEY (lista_id) REFERENCES ListasPrecio(id) ON DELETE SET NULL,
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    // =============================================
    // TABLAS DE PRESUPUESTOS
    // =============================================

    $pdo->exec("CREATE TABLE Presupuestos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        numero_presupuesto VARCHAR(30) UNIQUE,
        cliente_nombre VARCHAR(200),
        usuario_id INT NOT NULL,
        sucursal_id INT DEFAULT 1,
        fecha DATE NOT NULL,
        fecha_validez DATE,
        subtotal DECIMAL(10,2) DEFAULT 0.00,
        descuento DECIMAL(10,2) DEFAULT 0.00,
        total DECIMAL(10,2) DEFAULT 0.00,
        notas TEXT,
        estado ENUM('Pendiente','Aprobado','Rechazado','Vencido','Convertido') DEFAULT 'Pendiente',
        venta_id INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id),
        FOREIGN KEY (venta_id) REFERENCES Ventas(ID_Venta) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE DetallePresupuestos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        presupuesto_id INT NOT NULL,
        producto_id INT,
        descripcion VARCHAR(255),
        cantidad INT DEFAULT 1,
        precio_unitario DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (presupuesto_id) REFERENCES Presupuestos(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES Productos(ID_Producto) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    // =============================================
    // TABLAS DE NOTIFICACIONES
    // =============================================

    $pdo->exec("CREATE TABLE PlantillasNotificacion (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        tipo ENUM('WhatsApp','SMS','Email') DEFAULT 'WhatsApp',
        asunto VARCHAR(255),
        cuerpo TEXT NOT NULL,
        variables VARCHAR(255),
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE ConfigNotificaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        clave VARCHAR(50) UNIQUE NOT NULL,
        valor TEXT,
        descripcion VARCHAR(255)
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE Notificaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tipo ENUM('WhatsApp','SMS','Email') NOT NULL,
        destino VARCHAR(200) NOT NULL,
        asunto VARCHAR(255),
        cuerpo TEXT NOT NULL,
        referencia_tipo VARCHAR(50),
        referencia_id INT,
        estado ENUM('Pendiente','Enviado','Error','Leido') DEFAULT 'Pendiente',
        respuesta TEXT,
        usuario_id INT,
        programada_para DATETIME,
        enviada_en DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    // =============================================
    // TABLAS DE CLIENTES/MEDIDAS
    // =============================================

    $pdo->exec("CREATE TABLE MedidasCliente (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cliente_nombre VARCHAR(200) NOT NULL,
        cliente_documento VARCHAR(20),
        cliente_telefono VARCHAR(20),
        fecha_medicion DATE NOT NULL,
        od_esfera DECIMAL(5,2),
        od_cilindro DECIMAL(5,2),
        od_eje INT,
        od_adicion DECIMAL(5,2),
        oi_esfera DECIMAL(5,2),
        oi_cilindro DECIMAL(5,2),
        oi_eje INT,
        oi_adicion DECIMAL(5,2),
        distancia_interpupilar DECIMAL(5,2),
        altura DECIMAL(5,2),
        usuario_id INT,
        notas TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id)
    ) ENGINE=InnoDB");

    // =============================================
    // TABLAS AUDITORIA Y MENU
    // =============================================

    $pdo->exec("CREATE TABLE audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT,
        accion VARCHAR(100) NOT NULL,
        tabla_afectada VARCHAR(100),
        registro_id INT,
        datos_anteriores LONGTEXT,
        datos_nuevos LONGTEXT,
        ip VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES Usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE menu_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        parent_id INT NULL DEFAULT NULL,
        titulo VARCHAR(100) NOT NULL,
        icono VARCHAR(100),
        ruta VARCHAR(100),
        orden INT DEFAULT 0,
        visible TINYINT(1) DEFAULT 1,
        es_seccion TINYINT(1) DEFAULT 0,
        roles_permitidos TEXT,
        INDEX idx_orden (orden),
        FOREIGN KEY (parent_id) REFERENCES menu_items(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE configuracion (
        id INT AUTO_INCREMENT PRIMARY KEY,
        clave VARCHAR(100) NOT NULL UNIQUE,
        valor TEXT,
        descripcion VARCHAR(255),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // =============================================
    // SEED DATA
    // =============================================

    $pdo->exec("INSERT INTO Socios (NombreSocio, Activo) VALUES ('Heladeria', 1), ('Crackies Cafe', 1)");

    $pdo->exec("INSERT INTO Roles (id, nombre, descripcion) VALUES
        (1, 'Administrador', 'Acceso total al sistema'),
        (2, 'Vendedor', 'POS y ventas'),
        (3, 'Cajero', 'Caja y reportes')");

    $pdo->exec("INSERT INTO Categorias (NombreCategoria, Activo) VALUES ('Helados', 1), ('Bebidas', 1), ('Snacks', 1), ('Postres', 1), ('Combos', 1)");

    $pdo->exec("INSERT INTO Sucursales (id, nombre, direccion, telefono, ciudad, activo) VALUES
        (1, 'Principal', 'Av. Principal 123', '999888777', 'Ciudad', 1)");

    $pdo->exec("INSERT INTO ListasPrecio (id, nombre, tipo, valor_porcentaje, activo) VALUES
        (1, 'Precio Base', 'General', 0.00, 1),
        (2, 'Precio Mayorista', 'Porcentual', -10.00, 1),
        (3, 'Precio VIP', 'Porcentual', 15.00, 1)");

    $pdo->exec("INSERT INTO configuracion (clave, valor, descripcion) VALUES
        ('empresa_nombre', 'Heladeria & Crackies Cafe', 'Nombre del negocio'),
        ('empresa_ruc', '20512345678', 'RUC de la empresa'),
        ('empresa_direccion', 'Av. Principal 123', 'Direccion'),
        ('empresa_telefono', '999888777', 'Telefono'),
        ('empresa_email', 'info@heladeria.com', 'Correo'),
        ('empresa_logo', '', 'Ruta del logo de la empresa'),
        ('moneda_simbolo', 'S/', 'Simbolo monetario'),
        ('moneda_nombre', 'Soles', 'Nombre de la moneda'),
        ('igv_porcentaje', '18', 'Porcentaje de IGV'),
        ('tipo_impresion', 'ticket', 'ticket o a4'),
        ('pos_vista_modo', 'grid', 'Vista del POS: grid o list'),
        ('pos_permitir_venta_sin_stock', '0', 'Permitir venta sin stock')");

    $pdo->exec("INSERT INTO ConfigNotificaciones (clave, valor, descripcion) VALUES
        ('whatsapp_token', '', 'Token API WhatsApp'),
        ('whatsapp_phone_id', '', 'ID de telefono WhatsApp Business'),
        ('smtp_host', '', 'Servidor SMTP'),
        ('smtp_port', '587', 'Puerto SMTP'),
        ('smtp_user', '', 'Usuario SMTP'),
        ('smtp_pass', '', 'Password SMTP')");

    $pdo->exec("INSERT INTO PlantillasNotificacion (nombre, tipo, asunto, cuerpo, variables) VALUES
        ('Pedido Listo', 'WhatsApp', '', 'Hola {cliente}, su pedido #{numero} esta listo. Total: S/ {total}.', '{cliente},{numero},{total}'),
        ('Recordatorio', 'WhatsApp', '', 'Hola {cliente}, le recordamos su pedido pendiente.', '{cliente}')");

    // Productos de prueba
    $catHelado = $pdo->query("SELECT ID_Categoria FROM Categorias WHERE NombreCategoria='Helados'")->fetchColumn();
    $catBebida = $pdo->query("SELECT ID_Categoria FROM Categorias WHERE NombreCategoria='Bebidas'")->fetchColumn();
    $catSnack  = $pdo->query("SELECT ID_Categoria FROM Categorias WHERE NombreCategoria='Snacks'")->fetchColumn();
    $catPostre = $pdo->query("SELECT ID_Categoria FROM Categorias WHERE NombreCategoria='Postres'")->fetchColumn();

    $stmt = $pdo->prepare("INSERT INTO Productos (Nombre, Precio, ID_Categoria, ID_Socio, ControlaStock, StockActual, Activo) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $productos = [
        ['Helado Vainilla',       3.50, $catHelado, 1, 1, 50],
        ['Helado Fresa',          3.75, $catHelado, 1, 1, 40],
        ['Helado Chocolate',      4.00, $catHelado, 1, 1, 35],
        ['Helado Pistacho',       4.50, $catHelado, 1, 1, 25],
        ['Malteada Vainilla',     8.00, $catBebida, 1, 1, 30],
        ['Cafe Americano',        5.00, $catBebida, 2, 1, 100],
        ['Cafe Latte',            6.50, $catBebida, 2, 1, 80],
        ['Capuchino',             7.00, $catBebida, 2, 1, 80],
        ['Chocolate Caliente',    6.00, $catBebida, 2, 1, 60],
        ['Galletas Chocolate',    2.50, $catSnack,  2, 0, 0],
        ['Croissant Mantequilla', 3.00, $catSnack,  2, 0, 0],
        ['Pastel Chocolate',      5.00, $catPostre, 1, 0, 0],
        ['Brownie',               4.00, $catPostre, 2, 0, 0],
    ];
    foreach ($productos as $p) { $stmt->execute($p); }

    // Menu items
    $pdo->exec("INSERT INTO menu_items (titulo, ruta, icono, orden, visible, es_seccion, roles_permitidos) VALUES
        ('Dashboard', 'dashboard', 'fas fa-tachometer-alt', 1, 1, 0, NULL),
        ('POS / Ventas', 'ventas.pos', 'fas fa-shopping-cart', 2, 1, 0, NULL),
        ('Historial Ventas', 'ventas', 'fas fa-receipt', 3, 1, 0, NULL),
        ('Productos', 'productos', 'fas fa-box', 4, 1, 0, NULL),
        ('Categorias', 'categorias', 'fas fa-tags', 5, 1, 0, NULL),
        ('Reportes', 'reportes', 'fas fa-chart-bar', 6, 1, 0, NULL),
        ('Caja', 'caja', 'fas fa-cash-register', 7, 1, 0, NULL),
        ('Proveedores', 'proveedores', 'fas fa-truck', 9, 1, 0, NULL),
        ('Compras', 'compras', 'fas fa-shopping-bag', 10, 1, 0, NULL),
        ('Usuarios', 'usuarios', 'fas fa-users', 11, 1, 0, NULL),
        ('Presupuestos', 'presupuestos', 'fas fa-file-invoice-dollar', 13, 1, 0, NULL),
        ('Clientes', 'clientes', 'fas fa-user-friends', 14, 1, 0, NULL)
    ");

    // Usuarios
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO Usuarios (nombre, username, email, password_hash, rol_id, activo) VALUES (?, ?, ?, ?, ?, 1)")
        ->execute(['Administrador', 'admin', 'admin@heladeria.com', $hash, 1]);
    $pdo->prepare("INSERT INTO Usuarios (nombre, username, email, password_hash, rol_id, activo) VALUES (?, ?, ?, ?, ?, 1)")
        ->execute(['Vendedora', 'vendedora', 'vendedora@heladeria.com', $hash, 2]);

    echo "=== INSTALACION COMPLETADA ===<br><br>";
    echo "<b>Tablas creadas (30):</b><br>";
    echo "Socios, Roles, Categorias, Sucursales, Proveedores, Productos, Usuarios, usuario_permisos,<br>";
    echo "Caja, CajaEgresos, Ventas, DetalleVenta, InventarioMovimientos,<br>";
    echo "Compras, DetalleCompras, ListasPrecio, PreciosProducto, HistorialPrecios,<br>";
    echo "Presupuestos, DetallePresupuestos,<br>";
    echo "PlantillasNotificacion, ConfigNotificaciones, Notificaciones,<br>";
    echo "MedidasCliente, audit_logs, menu_items, configuracion<br><br>";
    echo "<b>Socios:</b> Heladeria (1), Crackies Cafe (2)<br>";
    echo "<b>Productos:</b> 13 productos de prueba<br>";
    echo "<b>Usuarios:</b><br>";
    echo "- admin / admin123 (Administrador)<br>";
    echo "- vendedora / admin123 (Vendedor)<br><br>";
    echo "<a href='../index.php'>IR AL SISTEMA</a>";

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
