<?php
require_once __DIR__ . '/../config/database.php';

class ExamenesController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $desde = $_GET['desde'] ?? null;
        $hasta = $_GET['hasta'] ?? null;

        $sql = "SELECT e.*, p.nombre AS paciente_nombre, o.nombre AS optometrista_nombre
                FROM examenes e
                LEFT JOIN pacientes p ON e.paciente_id = p.id
                LEFT JOIN optometristas o ON e.optometrista_id = o.id";
        $params = [];
        if ($desde && $hasta) {
            $sql .= " WHERE DATE(e.fecha_examen) BETWEEN ? AND ?";
            $params = [$desde, $hasta];
        } elseif ($desde) {
            $sql .= " WHERE DATE(e.fecha_examen) >= ?";
            $params = [$desde];
        } elseif ($hasta) {
            $sql .= " WHERE DATE(e.fecha_examen) <= ?";
            $params = [$hasta];
        }
        $sql .= " ORDER BY e.fecha_examen DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $examenes = $stmt->fetchAll();

        $optometristas = $this->pdo->query("SELECT id, nombre FROM optometristas WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $pacientes = $this->pdo->query("SELECT id, nombre FROM pacientes WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/examenes/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=examenes");
            exit();
        }
        $precio = (float) ($_POST['precio'] ?? 0);
        $descuento = (float) ($_POST['descuento'] ?? 0);
        $total = $precio - $descuento;
        $monto_recibido = (float) ($_POST['monto_recibido'] ?? 0);
        if ($monto_recibido > 0 && $monto_recibido < $total) {
            header("Location: index.php?page=examenes&error=" . urlencode("El monto recibido no puede ser menor al total"));
            exit();
        }

        $caja = $this->pdo->query("SELECT * FROM caja WHERE estado = 'Abierta' ORDER BY id DESC LIMIT 1")->fetch();

        try {
            $this->pdo->beginTransaction();

            $numero_comprobante = $this->generarComprobante();

            $stmt = $this->pdo->prepare(
                "INSERT INTO examenes (numero_comprobante, paciente_id, optometrista_id, fecha_examen, motivo, diagnostico,
                 od_esfera, od_cilindro, od_eje, od_adicion, od_av_sc, od_av_cc,
                 oi_esfera, oi_cilindro, oi_eje, oi_adicion, oi_av_sc, oi_av_cc,
                 dp_mm, armazon_recomendado, tratamiento_recomendado, observaciones, receta,
                 precio, descuento, total, tipo_pago, monto_recibido, vuelto, caja_id, estado, usuario_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $numero_comprobante,
                $_POST['paciente_id'] ?: null,
                $_POST['optometrista_id'] ?: null,
                $_POST['fecha_examen'] ?? date('Y-m-d H:i:s'),
                $_POST['motivo'] ?? null,
                $_POST['diagnostico'] ?? null,
                $_POST['od_esfera'] ?? null,
                $_POST['od_cilindro'] ?? null,
                $_POST['od_eje'] ?? null,
                $_POST['od_adicion'] ?? null,
                $_POST['od_av_sc'] ?? null,
                $_POST['od_av_cc'] ?? null,
                $_POST['oi_esfera'] ?? null,
                $_POST['oi_cilindro'] ?? null,
                $_POST['oi_eje'] ?? null,
                $_POST['oi_adicion'] ?? null,
                $_POST['oi_av_sc'] ?? null,
                $_POST['oi_av_cc'] ?? null,
                $_POST['dp_mm'] ?? null,
                $_POST['armazon_recomendado'] ?? null,
                $_POST['tratamiento_recomendado'] ?? null,
                $_POST['observaciones'] ?? null,
                $_POST['receta'] ?? null,
                $precio,
                $descuento,
                $total,
                $_POST['tipo_pago'] ?? 'Efectivo',
                $monto_recibido,
                $monto_recibido - $total,
                $caja['id'] ?? null,
                'Completada',
                $_SESSION['usuario_id'],
            ]);

            $id = $this->pdo->lastInsertId();

            if ($caja) {
                $this->pdo->prepare(
                    "UPDATE caja SET total_examenes = total_examenes + ?, updated_at = NOW() WHERE id = ?"
                )->execute([$total, $caja['id']]);
            }

            $this->pdo->commit();
            header("Location: index.php?page=examenes&msg=creada");
            exit();
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            header("Location: index.php?page=examenes&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=examenes");
            exit();
        }
        $id = $_POST['id'] ?? null;
        if (!$id) { header("Location: index.php?page=examenes"); exit(); }
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE examenes SET paciente_id=?, optometrista_id=?, fecha_examen=?, motivo=?, diagnostico=?,
                 od_esfera=?, od_cilindro=?, od_eje=?, od_adicion=?, od_av_sc=?, od_av_cc=?,
                 oi_esfera=?, oi_cilindro=?, oi_eje=?, oi_adicion=?, oi_av_sc=?, oi_av_cc=?,
                 dp_mm=?, armazon_recomendado=?, tratamiento_recomendado=?, observaciones=?, receta=? WHERE id=?"
            );
            $stmt->execute([
                $_POST['paciente_id'] ?: null,
                $_POST['optometrista_id'] ?: null,
                $_POST['fecha_examen'] ?? date('Y-m-d H:i:s'),
                $_POST['motivo'] ?? null,
                $_POST['diagnostico'] ?? null,
                $_POST['od_esfera'] ?? null,
                $_POST['od_cilindro'] ?? null,
                $_POST['od_eje'] ?? null,
                $_POST['od_adicion'] ?? null,
                $_POST['od_av_sc'] ?? null,
                $_POST['od_av_cc'] ?? null,
                $_POST['oi_esfera'] ?? null,
                $_POST['oi_cilindro'] ?? null,
                $_POST['oi_eje'] ?? null,
                $_POST['oi_adicion'] ?? null,
                $_POST['oi_av_sc'] ?? null,
                $_POST['oi_av_cc'] ?? null,
                $_POST['dp_mm'] ?? null,
                $_POST['armazon_recomendado'] ?? null,
                $_POST['tratamiento_recomendado'] ?? null,
                $_POST['observaciones'] ?? null,
                $_POST['receta'] ?? null,
                $id,
            ]);
            header("Location: index.php?page=examenes&msg=actualizada");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=examenes&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function detalle() {
        if (isset($_GET['ajax']) && isset($_GET['id'])) {
            $stmt = $this->pdo->prepare(
                "SELECT e.*, p.nombre AS paciente_nombre, o.nombre AS optometrista_nombre
                 FROM examenes e
                 LEFT JOIN pacientes p ON e.paciente_id = p.id
                 LEFT JOIN optometristas o ON e.optometrista_id = o.id
                 WHERE e.id = ?"
            );
            $stmt->execute([(int) $_GET['id']]);
            $examen = $stmt->fetch();
            header('Content-Type: application/json');
            echo json_encode($examen);
            exit();
        }
        header("Location: index.php?page=examenes");
        exit();
    }

    public function anular() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            try {
                $this->pdo->beginTransaction();
                $stmt = $this->pdo->prepare("SELECT * FROM examenes WHERE id = ? AND estado = 'Completada'");
                $stmt->execute([$id]);
                $examen = $stmt->fetch();
                if (!$examen) throw new \Exception('Examen no encontrado o ya anulado');

                $this->pdo->prepare("UPDATE examenes SET estado = 'Anulada' WHERE id = ?")->execute([$id]);

                $caja = $this->pdo->query("SELECT * FROM caja WHERE estado = 'Abierta' ORDER BY id DESC LIMIT 1")->fetch();
                if ($caja && $examen['caja_id']) {
                    $this->pdo->prepare(
                        "UPDATE caja SET total_examenes = GREATEST(total_examenes - ?, 0), updated_at = NOW() WHERE id = ?"
                    )->execute([$examen['total'], $caja['id']]);
                }

                $this->pdo->commit();
                header("Location: index.php?page=examenes&msg=anulada");
                exit();
            } catch (\Exception $e) {
                $this->pdo->rollBack();
                header("Location: index.php?page=examenes&error=" . urlencode($e->getMessage()));
                exit();
            }
        }
        header("Location: index.php?page=examenes");
        exit();
    }

    public function imprimir() {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) { header("Location: index.php?page=examenes"); exit(); }
        $stmt = $this->pdo->prepare(
            "SELECT e.*, p.nombre AS paciente_nombre, p.direccion AS paciente_direccion, p.telefono AS paciente_telefono,
                    o.nombre AS optometrista_nombre, o.numero_colegiatura
             FROM examenes e
             LEFT JOIN pacientes p ON e.paciente_id = p.id
             LEFT JOIN optometristas o ON e.optometrista_id = o.id
             WHERE e.id = ?"
        );
        $stmt->execute([$id]);
        $examen = $stmt->fetch();
        if (!$examen) { header("Location: index.php?page=examenes"); exit(); }
        $config = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        require_once __DIR__ . '/../views/examenes/imprimir.php';
    }

    private function generarComprobante() {
        $series = $this->pdo->query(
            "SELECT clave, valor FROM configuracion WHERE clave IN ('serie_examen', 'numero_correlativo')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $prefijo = $series['serie_examen'] ?? 'EXM';
        $cfgNum = (int) ($series['numero_correlativo'] ?? 1);
        $stmt = $this->pdo->prepare(
            "SELECT numero_comprobante FROM examenes WHERE numero_comprobante LIKE ? ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(["{$prefijo}-%"]);
        $ultimo = $stmt->fetch();
        if ($ultimo) {
            $parts = explode('-', $ultimo['numero_comprobante']);
            $num = max($cfgNum, (int) end($parts) + 1);
        } else {
            $num = $cfgNum;
        }
        return $prefijo . "-" . str_pad($num, 8, "0", STR_PAD_LEFT);
    }
}
