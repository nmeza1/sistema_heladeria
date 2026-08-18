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

    $pdo->exec("USE heladeria_db");

    echo "=== MIGRANDO BASE DE DATOS ===<br><br>";

    // =============================================
    // TABLA: roles
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(50) NOT NULL UNIQUE,
        descripcion VARCHAR(200),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "Tabla roles creada/verificada<br>";

    // =============================================
    // TABLA: configuracion
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS configuracion (
        id INT AUTO_INCREMENT PRIMARY KEY,
        clave VARCHAR(100) NOT NULL UNIQUE,
        valor TEXT,
        descripcion VARCHAR(255),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "Tabla configuracion creada/verificada<br>";

    // =============================================
    // TABLA: proveedores
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS proveedores (
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa VARCHAR(200) NOT NULL,
        ruc VARCHAR(20),
        contacto VARCHAR(100),
        telefono VARCHAR(20),
        email VARCHAR(150),
        direccion VARCHAR(255),
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "Tabla proveedores creada/verificada<br>";

    // =============================================
    // TABLA: sucursales
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS sucursales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        direccion VARCHAR(255),
        telefono VARCHAR(20),
        ciudad VARCHAR(100),
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "Tabla sucursales creada/verificada<br>";

    // =============================================
    // TABLA: caja
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS caja (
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
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
        FOREIGN KEY (sucursal_id) REFERENCES sucursales(id)
    ) ENGINE=InnoDB");
    echo "Tabla caja creada/verificada<br>";

    // =============================================
    // TABLA: caja_egresos
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS caja_egresos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        caja_id INT NOT NULL,
        usuario_id INT NOT NULL,
        concepto VARCHAR(255) NOT NULL,
        monto DECIMAL(10,2) NOT NULL,
        tipo ENUM('Egreso','Ingreso') DEFAULT 'Egreso',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (caja_id) REFERENCES caja(id),
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ) ENGINE=InnoDB");
    echo "Tabla caja_egresos creada/verificada<br>";

    // =============================================
    // TABLA: usuario_permisos
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuario_permisos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        pagina VARCHAR(100) NOT NULL,
        UNIQUE KEY uk_usuario_pagina (usuario_id, pagina),
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "Tabla usuario_permisos creada/verificada<br>";

    // =============================================
    // TABLA: listas_precio
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS listas_precio (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        tipo ENUM('General','Porcentual') DEFAULT 'General',
        valor_porcentaje DECIMAL(5,2) DEFAULT 0.00,
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "Tabla listas_precio creada/verificada<br>";

    // =============================================
    // TABLA: precios_producto
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS precios_producto (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lista_id INT NOT NULL,
        producto_id INT NOT NULL,
        precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (lista_id) REFERENCES listas_precio(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES Productos(ID_Producto) ON DELETE CASCADE,
        UNIQUE KEY unique_precio (lista_id, producto_id)
    ) ENGINE=InnoDB");
    echo "Tabla precios_producto creada/verificada<br>";

    // =============================================
    // TABLA: historial_precios
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS historial_precios (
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
        FOREIGN KEY (lista_id) REFERENCES listas_precio(id) ON DELETE SET NULL,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");
    echo "Tabla historial_precios creada/verificada<br>";

    // =============================================
    // TABLA: compras
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS compras (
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
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (proveedor_id) REFERENCES proveedores(id),
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
        FOREIGN KEY (sucursal_id) REFERENCES sucursales(id)
    ) ENGINE=InnoDB");
    echo "Tabla compras creada/verificada<br>";

    // =============================================
    // TABLA: detalle_compras
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS detalle_compras (
        id INT AUTO_INCREMENT PRIMARY KEY,
        compra_id INT NOT NULL,
        producto_id INT NULL,
        cantidad INT NOT NULL,
        precio_unitario DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (compra_id) REFERENCES compras(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES Productos(ID_Producto)
    ) ENGINE=InnoDB");
    echo "Tabla detalle_compras creada/verificada<br>";

    // =============================================
    // TABLA: presupuestos
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS presupuestos (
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
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
        FOREIGN KEY (sucursal_id) REFERENCES sucursales(id),
        FOREIGN KEY (venta_id) REFERENCES Ventas(ID_Venta) ON DELETE SET NULL
    ) ENGINE=InnoDB");
    echo "Tabla presupuestos creada/verificada<br>";

    // =============================================
    // TABLA: detalle_presupuestos
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS detalle_presupuestos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        presupuesto_id INT NOT NULL,
        producto_id INT,
        descripcion VARCHAR(255),
        cantidad INT DEFAULT 1,
        precio_unitario DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES Productos(ID_Producto) ON DELETE SET NULL
    ) ENGINE=InnoDB");
    echo "Tabla detalle_presupuestos creada/verificada<br>";

    // =============================================
    // TABLA: notificaciones
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS notificaciones (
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
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");
    echo "Tabla notificaciones creada/verificada<br>";

    // =============================================
    // TABLA: plantillas_notificacion
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS plantillas_notificacion (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        tipo ENUM('WhatsApp','SMS','Email') DEFAULT 'WhatsApp',
        asunto VARCHAR(255),
        cuerpo TEXT NOT NULL,
        variables VARCHAR(255),
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "Tabla plantillas_notificacion creada/verificada<br>";

    // =============================================
    // TABLA: config_notificaciones
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS config_notificaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        clave VARCHAR(50) UNIQUE NOT NULL,
        valor TEXT,
        descripcion VARCHAR(255)
    ) ENGINE=InnoDB");
    echo "Tabla config_notificaciones creada/verificada<br>";

    // =============================================
    // TABLA: medidas_cliente (adaptado de medidas_paciente)
    // =============================================
    $pdo->exec("CREATE TABLE IF NOT EXISTS medidas_cliente (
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
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ) ENGINE=InnoDB");
    echo "Tabla medidas_cliente creada/verificada<br>";

    // =============================================
    // SEED: roles
    // =============================================
    $pdo->exec("INSERT IGNORE INTO roles (id, nombre, descripcion) VALUES
        (1, 'Administrador', 'Acceso total al sistema'),
        (2, 'Vendedor', 'POS y ventas'),
        (3, 'Cajero', 'Caja y reportes')
    ");
    echo "Roles insertados<br>";

    // =============================================
    // SEED: configuracion
    // =============================================
    $pdo->exec("INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES
        ('empresa_nombre', 'Heladeria & Crackies Cafe', 'Nombre del negocio'),
        ('empresa_ruc', '20512345678', 'RUC de la empresa'),
        ('empresa_direccion', 'Av. Principal 123', 'Direccion'),
        ('empresa_telefono', '999888777', 'Telefono'),
        ('empresa_email', 'info@heladeria.com', 'Correo'),
        ('empresa_logo', '', 'Ruta del logo de la empresa'),
        ('moneda_simbolo', 'S/', 'Simbolo monetario'),
        ('moneda_nombre', 'Soles', 'Nombre de la moneda'),
        ('igv_porcentaje', '18', 'Porcentaje de IGV'),
        ('serie_boleta', 'B001-00000001', 'Serie para boletas'),
        ('serie_factura', 'F001-00000001', 'Serie para facturas'),
        ('serie_ticket', 'T001-00000001', 'Serie para tickets'),
        ('numero_correlativo', '1', 'Correlativo inicial'),
        ('tipo_impresion', 'ticket', 'ticket o a4'),
        ('pos_vista_modo', 'grid', 'Vista del POS: grid o list'),
        ('pos_permitir_venta_sin_stock', '0', 'Permitir venta sin stock')
    ");
    echo "Configuracion insertada<br>";

    // =============================================
    // SEED: sucursales
    // =============================================
    $pdo->exec("INSERT IGNORE INTO sucursales (id, nombre, direccion, telefono, ciudad, activo) VALUES
        (1, 'Principal', 'Av. Principal 123', '999888777', 'Ciudad', 1)
    ");
    echo "Sucursal insertada<br>";

    // =============================================
    // SEED: listas_precio
    // =============================================
    $pdo->exec("INSERT IGNORE INTO listas_precio (id, nombre, tipo, valor_porcentaje, activo) VALUES
        (1, 'Precio Base', 'General', 0.00, 1),
        (2, 'Precio Mayorista', 'Porcentual', -10.00, 1),
        (3, 'Precio VIP', 'Porcentual', 15.00, 1)
    ");
    echo "Listas de precio insertadas<br>";

    // =============================================
    // SEED: plantillas_notificacion
    // =============================================
    $pdo->exec("INSERT IGNORE INTO plantillas_notificacion (nombre, tipo, asunto, cuerpo, variables) VALUES
        ('Pedido Listo WhatsApp', 'WhatsApp', '', 'Hola {cliente}, su pedido #{numero} esta listo para recoger. Total: S/ {total}. Gracias!', '{cliente},{numero},{total}'),
        ('Recordatorio WhatsApp', 'WhatsApp', '', 'Hola {cliente}, le recordamos que tiene un pedido pendiente. Lo esperamos!', '{cliente}'),
        ('Pedido Listo Email', 'Email', 'Pedido Listo - Heladeria', 'Estimado(a) {cliente},\n\nSu pedido #{numero} por S/ {total} esta listo.\n\nGracias por su preferencia.\nHeladeria & Crackies', '{cliente},{numero},{total}')
    ");
    echo "Plantillas de notificacion insertadas<br>";

    // =============================================
    // SEED: config_notificaciones
    // =============================================
    $pdo->exec("INSERT IGNORE INTO config_notificaciones (clave, valor, descripcion) VALUES
        ('whatsapp_token', '', 'Token API WhatsApp'),
        ('whatsapp_phone_id', '', 'ID de telefono WhatsApp Business'),
        ('whatsapp_api_url', 'https://graph.facebook.com/v18.0', 'URL Base API WhatsApp'),
        ('smtp_host', '', 'Servidor SMTP'),
        ('smtp_port', '587', 'Puerto SMTP'),
        ('smtp_user', '', 'Usuario SMTP'),
        ('smtp_pass', '', 'Password SMTP'),
        ('smtp_from', 'notificaciones@heladeria.com', 'Correo remitente')
    ");
    echo "Config notificaciones insertada<br>";

    // =============================================
    // ACTUALIZAR menu_items (agregar nuevos modulos)
    // =============================================
    $existe = $pdo->query("SELECT COUNT(*) FROM menu_items WHERE ruta = 'proveedores'")->fetchColumn();
    if ($existe == 0) {
        $pdo->exec("INSERT INTO menu_items (titulo, ruta, icono, orden, visible, es_seccion, roles_permitidos) VALUES
            ('--', NULL, NULL, 8, 0, 1, NULL),
            ('Proveedores', 'proveedores', 'fas fa-truck', 9, 1, 0, NULL),
            ('Compras', 'compras', 'fas fa-shopping-bag', 10, 1, 0, NULL),
            ('Presupuestos', 'presupuestos', 'fas fa-file-invoice-dollar', 13, 1, 0, NULL),
            ('Clientes', 'clientes', 'fas fa-user-friends', 14, 1, 0, NULL)
        ");
        echo "Nuevos menu_items insertados<br>";
    } else {
        echo "Menu_items ya actualizados<br>";
    }

    // =============================================
    // ACTUALIZAR usuarios existentes con rol_id correcto
    // =============================================
    $pdo->exec("UPDATE usuarios SET rol_id = 1 WHERE username = 'admin'");
    $pdo->exec("UPDATE usuarios SET rol_id = 2 WHERE username = 'vendedora'");
    echo "Usuarios actualizados con roles<br>";

    // =============================================
    // AGREGAR COLUMNA caja_id a Ventas (si no existe)
    // =============================================
    $cols = $pdo->query("SHOW COLUMNS FROM Ventas LIKE 'CajaId'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE Ventas ADD COLUMN CajaId INT NULL AFTER Estado");
        $pdo->exec("ALTER TABLE Ventas ADD FOREIGN KEY (CajaId) REFERENCES caja(id) ON DELETE SET NULL");
        echo "Columna CajaId agregada a Ventas<br>";
    } else {
        echo "Columna CajaId ya existe en Ventas<br>";
    }

    // =============================================
    // AGREGAR COLUMNA sucursal_id a Ventas (si no existe)
    // =============================================
    $cols = $pdo->query("SHOW COLUMNS FROM Ventas LIKE 'SucursalId'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE Ventas ADD COLUMN SucursalId INT DEFAULT 1 AFTER CajaId");
        echo "Columna SucursalId agregada a Ventas<br>";
    } else {
        echo "Columna SucursalId ya existe en Ventas<br>";
    }

    echo "<br><br>=== MIGRACION COMPLETADA EXITOSAMENTE ===";
    echo "<br><br><b>Total de tablas nuevas agregadas:</b> 16";
    echo "<br><b>Tablas en el sistema:</b> Socios, Categorias, Productos, Usuarios, Ventas, DetalleVenta, InventarioMovimientos, audit_logs, menu_items + roles, configuracion, proveedores, sucursales, caja, caja_egresos, usuario_permisos, listas_precio, precios_producto, historial_precios, compras, detalle_compras, presupuestos, detalle_presupuestos, notificaciones, plantillas_notificacion, config_notificaciones, medidas_cliente";
    echo "<br><br><a href='../index.php'>IR AL SISTEMA</a>";

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
