# Sistema POS Heladería - Base de datos `heladeria_bd`

## Descripción General

Base de datos **SQL Server** especializada para un **Sistema POS multi-socio** que atiende dos negocios independientes en un mismo local:
- **Socio 1**: Heladería
- **Socio 2**: Crackies Café

Características principales:
- ✅ Una única caja física y una vendedora compartida
- ✅ Ingresos estrictamente separados por socio
- ✅ Control de stock opcional por producto
- ✅ Sabores, tamaños y presentaciones especializadas
- ✅ Control de ingredientes y recetas
- ✅ Auditoría de temperatura de equipos
- ✅ Reportes diarios por socio

---

## Archivos SQL Incluidos

### 1. **01_estructura_tablas.sql**
- Crea la base de datos `heladeria_bd`
- Tablas base: `Socios`, `Categorias`, `Productos`, `Ventas`, `DetalleVenta`
- Índices y constraints de integridad

**Ejecutar primero:**
```powershell
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\01_estructura_tablas.sql"
```

---

### 2. **02_procedimientos_ventas.sql**
- `sp_RegistrarVenta`: Registra cabecera de venta unificada
- `sp_RegistrarDetalleVenta`: Inserta detalles con control automático de stock

**Ejecutar segundo:**
```powershell
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\02_procedimientos_ventas.sql"
```

---

### 3. **03_reportes_cierre.sql**
- `sp_ReporteVentasPorSocio`: Reportes filtrados por rango de fechas y socio
- `sp_CierreCajaPorSocio`: Agrupación por método de pago para separar efectivo

**Ejecutar tercero:**
```powershell
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\03_reportes_cierre.sql"
```

---

### 4. **04_datos_iniciales.sql**
- Seed data: 2 socios, categorías base y 4 productos de prueba

**Ejecutar cuarto:**
```powershell
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\04_datos_iniciales.sql"
```

---

### 5. **heladeria_db_estructura.sql** *(opcional, pero completo)*
- Incluye todas las tablas del paso 1 + usuarios, cajas, pagos, auditoría
- Mejor para empezar desde cero en un entorno limpio

**Alternativa a 01 si es primera vez:**
```powershell
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\heladeria_db_estructura.sql"
```

---

### 6. **heladeria_bd_especializado.sql** *(especialización para heladería)*
Agrega tablas específicas de negocio:
- **Sabores** (Vainilla, Fresa, Chocolate, etc.)
- **Tamaños** (Chica, Media, Grande, Extra)
- **Presentaciones** (Vaso, Cono, Paleta, Copa)
- **HeladadoVariantes** (combinación de sabor + tamaño + presentación = SKU)
- **Ingredientes** (materia prima con control de stock y vencimiento)
- **RecetaHelado** (composición de cada sabor)
- **AditivosDiarios** (toppings: virutas, frutos secos)
- **Promociones** (descuentos, combos)
- **ControlTemperatura** (auditoría de freezers)
- **ReporteDiario** (KPIs por socio)

**Ejecutar después del paso 4:**
```powershell
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\heladeria_bd_especializado.sql"
```

---

### 7. **heladeria_bd_procedimientos_especializados.sql** *(lógica de negocio)*
Procedimientos almacenados:
- `sp_CrearVarianteHelado`: Crear nuevas combinaciones sabor+tamaño+presentación
- `sp_RegistrarVentaHeladeria`: Venta con detalles JSON
- `sp_ConsultarSaborMasVendido`: Top 5 sabores por período
- `sp_ControlInventarioHelado`: Validar disponibilidad de ingredientes
- `sp_AuditarTemperatura`: Registro de control de freezers
- `sp_ReporteDiarioHeladeria`: KPIs consolidados diarios

**Ejecutar después del paso 6:**
```powershell
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\heladeria_bd_procedimientos_especializados.sql"
```

---

## Orden de Ejecución Recomendado

### **Opción A: Implementación Completa (Recomendada)**
```powershell
# 1. Estructura base
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\01_estructura_tablas.sql"

# 2. Procedimientos de ventas
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\02_procedimientos_ventas.sql"

# 3. Reportes y cierre
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\03_reportes_cierre.sql"

# 4. Datos iniciales básicos
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\04_datos_iniciales.sql"

# 5. Extensión para heladería
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\heladeria_bd_especializado.sql"

# 6. Procedimientos especializados
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\heladeria_bd_procedimientos_especializados.sql"
```

### **Opción B: Estructura Unificada (Primera vez)**
Si prefieres un único script:
```powershell
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\heladeria_db_estructura.sql"

# Luego agregar especialización:
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\heladeria_bd_especializado.sql"
sqlcmd -S <servidor> -E -i "c:\xampp\htdocs\sistema-heladeria\heladeria_bd_procedimientos_especializados.sql"
```

---

## Estructura de Datos Clave

### Tablas Principales
| Tabla | Descripción |
|-------|-----------|
| `Socios` | Heladería + Crackies Café |
| `Categorias` | Tipos de productos |
| `Productos` | Catálogo de items |
| `Sabores` | Tipos de helado (Vainilla, Fresa, etc.) |
| `Tamanos` | Porciones (Chica 100g, Media 200g, Grande 300g) |
| `Presentaciones` | Envases (Vaso, Cono, Paleta, Copa) |
| `HeladadoVariantes` | SKU = Sabor + Tamaño + Presentación |
| `Ingredientes` | Materia prima |
| `RecetaHelado` | Composición de sabores |
| `Ventas` | Cabecera de transacción |
| `VentaDetalle` | Líneas de venta con **ID_Socio duplicado** para historial |

### Características de Control
- ✅ **Separación de Ingresos**: Campo `ID_Socio` en `VentaDetalle` congela la asignación
- ✅ **Stock Opcional**: Columna `ControlaStock` (0 = sin stock, 1 = controla)
- ✅ **Auditoría**: `ControlTemperatura`, `InventarioMovimientos`
- ✅ **Reportes**: `ReporteDiario`, `sp_ReporteDiarioHeladeria`

---

## Ejemplos de Uso T-SQL

### 1. Registrar una venta con stock control:
```sql
DECLARE @ID_Venta INT;

EXEC sp_RegistrarVenta
    @TotalGeneral = 380.00,
    @MetodoPago = 'EFECTIVO',
    @UsuarioVendedor = 'vendedora',
    @ID_Venta = @ID_Venta OUTPUT;

EXEC sp_RegistrarDetalleVenta
    @ID_Venta = @ID_Venta,
    @ID_Producto = 1, -- Vaso Helado Vainilla
    @Cantidad = 2,
    @PrecioVendido = 120.00;

-- Al insertar, el trigger verifica stock y reduce automáticamente si ControlaStock=1
```

### 2. Consultar sabor más vendido hoy:
```sql
EXEC sp_ReporteDiarioHeladeria
    @Fecha = CAST(GETDATE() AS DATE);
```

### 3. Cierre de caja por socio:
```sql
EXEC sp_CierreCajaPorSocio
    @Fecha = CAST(GETDATE() AS DATE);

-- Resultado: Venta total por Socio + Método de Pago
-- Permite separar el efectivo en sobres
```

### 4. Verificar stock de ingredientes para producir helado:
```sql
EXEC sp_ControlInventarioHelado
    @ID_Sabor = 1, -- Vainilla
    @CantidadPorciones = 50;

-- Muestra: Ingredientes necesarios y disponibilidad
```

---

## Datos de Prueba Iniciales

### Socios
| ID_Socio | NombreSocio |
|----------|------------|
| 1 | Heladería |
| 2 | Crackies Café |

### Sabores
| Nombre | Tipo | Artesanal |
|--------|------|----------|
| Vainilla | Lácteo | Sí |
| Fresa | Frutal | Sí |
| Chocolate | Chocolatoso | Sí |
| Limón | Frutal | No |
| Pistacho | Especial | Sí |

### Tamaños
| Nombre | Gramos |
|--------|--------|
| Chica | 100 |
| Media | 200 |
| Grande | 300 |
| Extra | 400 |

### Presentaciones
| Nombre | Costo |
|--------|-------|
| Vaso Desechable | $5.00 |
| Cono | $3.00 |
| Paleta | $2.50 |
| Copa de Vidrio | $15.00 |

---

## Validaciones Implementadas

✅ **Trigger en VentaDetalle**: Reduce stock automáticamente si `ControlaStock=1`  
✅ **Stock Negativo**: Previene ventas sin stock suficiente  
✅ **Integridad Referencial**: Foreign Keys en todas las relaciones  
✅ **Unicidad de Variantes**: Evita duplicados (Sabor + Tamaño + Presentación + Socio)  
✅ **Auditoría de Temperatura**: Alerta si freezer está fuera de rango (-20°C a -16°C)  

---

## Conexión desde PHP

### Ejemplo PDO/SQLSRV:
```php
<?php
$serverName = "localhost";
$database = "heladeria_bd";
$uid = "sa";
$pwd = "YourPassword";

$connectionInfo = array(
    "Database" => $database,
    "UID" => $uid,
    "PWD" => $pwd
);

$conn = sqlsrv_connect($serverName, $connectionInfo);

// Ejecutar procedimiento
$tsql = "{CALL sp_ReporteDiarioHeladeria(?)}";
$params = array(
    array(date('Y-m-d'), SQLSRV_PARAM_IN)
);

$stmt = sqlsrv_query($conn, $tsql, $params);
?>
```

---

## Notas Importantes

⚠️ **Antes de ejecutar**, verifica:
1. SQL Server está corriendo
2. Tienes permisos para crear bases de datos
3. Reemplaza `<servidor>` en los comandos por tu instancia (ej: `localhost`, `.\SQLEXPRESS`)

💡 **Buenas prácticas**:
- Realiza backup de `master` antes de crear la BD
- Usa SQL Server Management Studio (SSMS) para verificar ejecución
- Audita los triggers y procedimientos antes de llevar a producción

---

## Próximos Pasos

1. Adaptar los procedimientos a tu aplicación PHP/Node/Java
2. Crear vistas para reportes consolidados
3. Implementar logs de auditoría ampliados
4. Configurar replicación si necesitas backup en tiempo real

¿Necesitas ayuda con alguna consulta específica o personalizaciones?
