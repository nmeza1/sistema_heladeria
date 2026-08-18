# 📦 MIGRACION DE BASE DE DATOS - Módulo Gastos

## 📋 Resumen de cambios

| # | Cambio | Tipo |
|---|--------|------|
| 1 | Nueva tabla `gastos_categorias` | CREATE TABLE |
| 2 | Nueva tabla `gastos` | CREATE TABLE |
| 3 | 13 categorías de gastos predefinidas | INSERT |
| 4 | 3 items nuevos en el menú lateral | INSERT |
| 5 | Permisos de menú habilitados para todos los roles | UPDATE |

---

## 🗄️ Script SQL completo

Ejecutar en **phpMyAdmin** o en la **consola MySQL**.

```sql
-- =============================================
-- MIGRACION COMPLETA - MODULO GASTOS
-- =============================================

-- 1. TABLA: gastos_categorias
CREATE TABLE IF NOT EXISTS `gastos_categorias` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `color` VARCHAR(7) DEFAULT '#6b7280',
    `icono` VARCHAR(50) DEFAULT 'fas fa-receipt',
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. TABLA: gastos (registro de gastos)
CREATE TABLE IF NOT EXISTS `gastos` (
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
    FOREIGN KEY (`usuario_id`) REFERENCES `Usuarios`(`id`) ON DELETE RESTRICT,
    INDEX `idx_gastos_fecha` (`fecha`),
    INDEX `idx_gastos_categoria` (`categoria_id`),
    INDEX `idx_gastos_usuario` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. CATEGORIAS DE GASTOS (13 categorias predefinidas)
INSERT IGNORE INTO `gastos_categorias` (`id`, `nombre`, `descripcion`, `color`, `icono`) VALUES
(1, 'Luz', 'Pago de servicio de electricidad', '#f59e0b', 'fas fa-bolt'),
(2, 'Agua', 'Pago de servicio de agua potable', '#3b82f6', 'fas fa-tint'),
(3, 'Internet', 'Pago de servicio de internet', '#14b8a6', 'fas fa-wifi'),
(4, 'Telefono', 'Pago de servicio telefonico', '#8b5cf6', 'fas fa-phone'),
(5, 'Alquiler', 'Pago de alquiler del local', '#7c3aed', 'fas fa-building'),
(6, 'Insumos', 'Compra de insumos y materia prima', '#10b981', 'fas fa-boxes'),
(7, 'Mantenimiento', 'Gastos de mantenimiento y reparaciones', '#6366f1', 'fas fa-tools'),
(8, 'Publicidad', 'Gastos de publicidad y marketing', '#ec4899', 'fas fa-ad'),
(9, 'Transporte', 'Gastos de transporte y delivery', '#f97316', 'fas fa-truck'),
(10, 'Utiles', 'Utiles de oficina y limpieza', '#6b7280', 'fas fa-eraser'),
(11, 'Impuestos', 'Pago de impuestos y tributos', '#ef4444', 'fas fa-file-invoice'),
(12, 'Sueldos', 'Pago de sueldos y planilla', '#06b6d4', 'fas fa-users'),
(13, 'Otros', 'Otros gastos no categorizados', '#6b7280', 'fas fa-ellipsis-h');

-- 4. ITEMS DEL MENU (seccion GASTOS + enlaces)
INSERT IGNORE INTO `menu_items` (`id`, `titulo`, `icono`, `ruta`, `orden`, `visible`, `es_seccion`, `roles_permitidos`) VALUES
(21, 'GASTOS', NULL, NULL, 9, 1, 1, NULL),
(22, 'Gastos', 'fas fa-file-invoice-dollar', 'gastos', 10, 1, 0, NULL),
(23, 'Rpte. Gastos vs Ganancias', 'fas fa-chart-pie', 'gastos.reporte', 11, 1, 0, NULL)
ON DUPLICATE KEY UPDATE
    titulo = VALUES(titulo),
    icono = VALUES(icono),
    ruta = VALUES(ruta),
    orden = VALUES(orden),
    visible = VALUES(visible),
    es_seccion = VALUES(es_seccion),
    roles_permitidos = VALUES(roles_permitidos);

-- 5. HABILITAR TODOS LOS MODULOS PARA TODOS LOS ROLES
UPDATE `menu_items` SET `roles_permitidos` = NULL WHERE `es_seccion` = 0;
```

---

## 📁 Archivos nuevos que debes copiar

Además del script SQL, copia estos archivos a la PC del cliente:

```
controllers/
  └── GastosController.php          ← Controlador del modulo Gastos

views/gastos/
  ├── index.php                      ← Listado + registro de gastos
  └── reporte.php                    ← Reporte gastos vs ganancias

database/
  ├── migration_gastos.sql           ← Script SQL (respaldo)
  └── menu_items.sql                 ← Items del menu (actualizado)

migrar_gastos.php                    ← Script PHP de migracion (alternativo)
diagnostico.php                      ← Script de diagnostico de rendimiento
```

## 📝 Archivos modificados (ya en tu proyecto)

```
index.php                            ← Se agrego ob_start() y display_errors condicional
views/productos/index.php            ← Se agrego compresion de imagen desde el celular
```

---

## ▶️ Instrucciones de instalacion

### Paso 1: Ejecutar el script SQL
- Abre **phpMyAdmin**: `http://localhost/phpmyadmin`
- Selecciona la base de datos: `heladeria_db`
- Ve a la pestaña **SQL**
- Pega todo el contenido del script de arriba
- Haz clic en **Continuar**

### Paso 2: Copiar los archivos
- Copia todos los archivos de la carpeta `controllers/`, `views/gastos/`, etc.
- Reemplaza los archivos existentes (`index.php`, `views/productos/index.php`)

### Paso 3: Verificar
- Abre el sistema: `http://localhost/sistema-heladeria/`
- Deberias ver **GASTOS** en el menu lateral (entre Caja y Reportes)
- Haz clic en **Gastos** para registrar un gasto de prueba

---

## ❓ Troubleshooting

| Problema | Solucion |
|----------|----------|
| No aparece GASTOS en el menu | Ve a Roles → Menu → selecciona Administrador → marca Gastos y guarda |
| Error de base de datos | Verifica que las tablas se crearon: `SHOW TABLES LIKE 'gastos%'` |
| El sistema se laguea al registrar | Ejecuta `diagnostico.php?token=diag2024` para identificar el problema |

---

*Documento generado para migracion del sistema Heladeria & Crackies*
