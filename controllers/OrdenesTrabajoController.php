<?php
require_once __DIR__ . '/../config/database.php';

class OrdenesTrabajoController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $estado = $_GET['estado'] ?? null;
        $sql = "SELECT o.*, p.nombre AS paciente_nombre, opt.nombre AS optometrista_nombre, pr.nombre AS producto_nombre
                FROM ordenes_trabajo o
                LEFT JOIN pacientes p ON o.paciente_id = p.id
                LEFT JOIN optometristas opt ON o.optometrista_id = opt.id
                LEFT JOIN productos pr ON o.montura_producto_id = pr.id";
        $params = [];
        if ($estado && in_array($estado, ['Pendiente', 'En_Proceso', 'Listo', 'Entregado', 'Cancelado'])) {
            $sql .= " WHERE o.estado = ?";
            $params = [$estado];
        }
        $sql .= " ORDER BY o.fecha_creacion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $ordenes = $stmt->fetchAll();

        $optometristas = $this->pdo->query("SELECT id, nombre FROM optometristas WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $productos = $this->pdo->query(
            "SELECT id, CONCAT(codigo, ' - ', nombre) AS nombre FROM productos WHERE activo = 1 ORDER BY nombre"
        )->fetchAll();
        require_once __DIR__ . '/../views/ordenes_trabajo/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=ordenes");
            exit();
        }

        $numero_orden = $this->generarNumeroOrden();

        $paciente_id = $_POST['paciente_id'] ?? null;
        $optometrista_id = $_POST['optometrista_id'] ?? null;
        $od_esfera = $_POST['od_esfera'] ?? null;
        $od_cilindro = $_POST['od_cilindro'] ?? null;
        $od_eje = $_POST['od_eje'] ?? null;
        $od_adicion = $_POST['od_adicion'] ?? null;
        $oi_esfera = $_POST['oi_esfera'] ?? null;
        $oi_cilindro = $_POST['oi_cilindro'] ?? null;
        $oi_eje = $_POST['oi_eje'] ?? null;
        $oi_adicion = $_POST['oi_adicion'] ?? null;
        $dp_mm = $_POST['dp_mm'] ?? null;

        // If venta_id is provided, copy patient from venta
        if (empty($paciente_id) && !empty($_POST['venta_id'])) {
            $stmt = $this->pdo->prepare("SELECT paciente_id FROM ventas WHERE id = ?");
            $stmt->execute([$_POST['venta_id']]);
            $venta = $stmt->fetch();
            if ($venta) $paciente_id = $venta['paciente_id'];
        }

        // If examen_id is provided, copy graduation and optometrista from examen
        if (!empty($_POST['examen_id'])) {
            $stmt = $this->pdo->prepare("SELECT * FROM examenes WHERE id = ?");
            $stmt->execute([$_POST['examen_id']]);
            $examen = $stmt->fetch();
            if ($examen) {
                if (empty($paciente_id)) $paciente_id = $examen['paciente_id'];
                if (empty($optometrista_id)) $optometrista_id = $examen['optometrista_id'];
                if (empty($od_esfera)) $od_esfera = $examen['od_esfera'];
                if (empty($od_cilindro)) $od_cilindro = $examen['od_cilindro'];
                if (empty($od_eje)) $od_eje = $examen['od_eje'];
                if (empty($od_adicion)) $od_adicion = $examen['od_adicion'];
                if (empty($oi_esfera)) $oi_esfera = $examen['oi_esfera'];
                if (empty($oi_cilindro)) $oi_cilindro = $examen['oi_cilindro'];
                if (empty($oi_eje)) $oi_eje = $examen['oi_eje'];
                if (empty($oi_adicion)) $oi_adicion = $examen['oi_adicion'];
                if (empty($dp_mm)) $dp_mm = $examen['dp_mm'];
            }
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO ordenes_trabajo (numero_orden, venta_id, examen_id, paciente_id, optometrista_id, fecha_creacion, fecha_entrega,
             tipo, material, indice, tratamientos, color,
             od_esfera, od_cilindro, od_eje, od_adicion, oi_esfera, oi_cilindro, oi_eje, oi_adicion, dp_mm,
             montura_producto_id, montura_codigo, montura_descripcion, estado, observaciones, usuario_id)
             VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pendiente', ?, ?)"
        );
        $stmt->execute([
            $numero_orden,
            $_POST['venta_id'] ?? null,
            $_POST['examen_id'] ?? null,
            $paciente_id,
            $optometrista_id,
            $_POST['fecha_entrega'] ?? null,
            $_POST['tipo'] ?? null,
            $_POST['material'] ?? null,
            $_POST['indice'] ?? null,
            $_POST['tratamientos'] ?? null,
            $_POST['color'] ?? null,
            $od_esfera, $od_cilindro, $od_eje, $od_adicion,
            $oi_esfera, $oi_cilindro, $oi_eje, $oi_adicion,
            $dp_mm,
            $_POST['montura_producto_id'] ?? null,
            $_POST['montura_codigo'] ?? null,
            $_POST['montura_descripcion'] ?? null,
            $_POST['observaciones'] ?? null,
            $_SESSION['usuario_id'],
        ]);
        header("Location: index.php?page=ordenes&msg=creada");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=ordenes");
            exit();
        }
        $id = $_POST['id'] ?? null;
        if (!$id) { header("Location: index.php?page=ordenes"); exit(); }
        $stmt = $this->pdo->prepare(
            "UPDATE ordenes_trabajo SET paciente_id=?, optometrista_id=?, fecha_entrega=?, tipo=?, material=?, indice=?,
             tratamientos=?, color=?, od_esfera=?, od_cilindro=?, od_eje=?, od_adicion=?,
             oi_esfera=?, oi_cilindro=?, oi_eje=?, oi_adicion=?, dp_mm=?,
             montura_producto_id=?, montura_codigo=?, montura_descripcion=?, observaciones=? WHERE id=?"
        );
        $stmt->execute([
            $_POST['paciente_id'] ?: null,
            $_POST['optometrista_id'] ?: null,
            $_POST['fecha_entrega'] ?? null,
            $_POST['tipo'] ?? null,
            $_POST['material'] ?? null,
            $_POST['indice'] ?? null,
            $_POST['tratamientos'] ?? null,
            $_POST['color'] ?? null,
            $_POST['od_esfera'] ?? null,
            $_POST['od_cilindro'] ?? null,
            $_POST['od_eje'] ?? null,
            $_POST['od_adicion'] ?? null,
            $_POST['oi_esfera'] ?? null,
            $_POST['oi_cilindro'] ?? null,
            $_POST['oi_eje'] ?? null,
            $_POST['oi_adicion'] ?? null,
            $_POST['dp_mm'] ?? null,
            $_POST['montura_producto_id'] ?? null,
            $_POST['montura_codigo'] ?? null,
            $_POST['montura_descripcion'] ?? null,
            $_POST['observaciones'] ?? null,
            $id,
        ]);
        header("Location: index.php?page=ordenes&msg=actualizada");
        exit();
    }

    public function estado() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=ordenes");
            exit();
        }
        $id = $_POST['id'] ?? null;
        $estado = $_POST['estado'] ?? null;
        if ($id && $estado && in_array($estado, ['Pendiente', 'En_Proceso', 'Listo', 'Entregado', 'Cancelado'])) {
            $extra = '';
            $params = [$estado];
            if ($estado === 'Entregado') {
                $extra = ', fecha_entregado = NOW()';
            }
            $stmt = $this->pdo->prepare("UPDATE ordenes_trabajo SET estado = ?{$extra} WHERE id = ?");
            $params[] = $id;
            $stmt->execute($params);
            header("Location: index.php?page=ordenes&msg=estado_actualizado");
            exit();
        }
        header("Location: index.php?page=ordenes");
        exit();
    }

    public function detalle() {
        if (isset($_GET['ajax']) && isset($_GET['id'])) {
            $stmt = $this->pdo->prepare(
                "SELECT o.*, p.nombre AS paciente_nombre, p.direccion AS paciente_direccion, p.telefono AS paciente_telefono,
                        opt.nombre AS optometrista_nombre, pr.nombre AS producto_nombre
                 FROM ordenes_trabajo o
                 LEFT JOIN pacientes p ON o.paciente_id = p.id
                 LEFT JOIN optometristas opt ON o.optometrista_id = opt.id
                 LEFT JOIN productos pr ON o.montura_producto_id = pr.id
                 WHERE o.id = ?"
            );
            $stmt->execute([(int) $_GET['id']]);
            $orden = $stmt->fetch();
            header('Content-Type: application/json');
            echo json_encode($orden);
            exit();
        }
        header("Location: index.php?page=ordenes");
        exit();
    }

    public function imprimir() {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) { header("Location: index.php?page=ordenes"); exit(); }
        $stmt = $this->pdo->prepare(
            "SELECT o.*, p.nombre AS paciente_nombre, p.direccion AS paciente_direccion, p.telefono AS paciente_telefono,
                    p.documento AS paciente_documento, opt.nombre AS optometrista_nombre,
                    pr.nombre AS producto_nombre, pr.codigo AS producto_codigo
             FROM ordenes_trabajo o
             LEFT JOIN pacientes p ON o.paciente_id = p.id
             LEFT JOIN optometristas opt ON o.optometrista_id = opt.id
             LEFT JOIN productos pr ON o.montura_producto_id = pr.id
             WHERE o.id = ?"
        );
        $stmt->execute([$id]);
        $orden = $stmt->fetch();
        if (!$orden) { header("Location: index.php?page=ordenes"); exit(); }
        $config = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        require_once __DIR__ . '/../views/ordenes_trabajo/imprimir.php';
    }

    private function generarNumeroOrden() {
        $series = $this->pdo->query(
            "SELECT clave, valor FROM configuracion WHERE clave IN ('serie_orden', 'numero_correlativo_orden')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $prefijo = $series['serie_orden'] ?? 'OT';
        $cfgNum = (int) ($series['numero_correlativo_orden'] ?? 1);
        $stmt = $this->pdo->prepare(
            "SELECT numero_orden FROM ordenes_trabajo WHERE numero_orden LIKE ? ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(["{$prefijo}-%"]);
        $ultimo = $stmt->fetch();
        if ($ultimo) {
            $parts = explode('-', $ultimo['numero_orden']);
            $num = max($cfgNum, (int) end($parts) + 1);
        } else {
            $num = $cfgNum;
        }
        return $prefijo . "-" . str_pad($num, 8, "0", STR_PAD_LEFT);
    }
}
