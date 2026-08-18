<?php
require_once __DIR__ . '/../models/Consulta.php';

class ConsultasController {
    private $model;
    private $pdo;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Consulta($pdo);
    }

    public function index() {
        $desde = $_GET['desde'] ?? null;
        $hasta = $_GET['hasta'] ?? null;
        $examenes = $this->model->getAll($desde, $hasta);
        $optometristas = $this->pdo->query("SELECT id, nombre FROM optometristas WHERE activo = 1 ORDER BY nombre")->fetchAll();
        $pacientes = $this->pdo->query("SELECT id, nombre FROM pacientes WHERE activo = 1 ORDER BY nombre")->fetchAll();
        require_once __DIR__ . '/../views/consultas/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=examenes");
            exit();
        }

        $precio = (float) ($_POST['precio'] ?? 0);
        $descuento = (float) ($_POST['descuento'] ?? 0);
        $total = max(0, $precio - $descuento);
        $montoRecibido = (float) ($_POST['monto_recibido'] ?? 0);

        if ($montoRecibido > 0 && $montoRecibido < $total) {
            header("Location: index.php?page=examenes&error=" . urlencode("El monto recibido no puede ser menor al total"));
            exit();
        }

        $caja = $this->model->getCajaAbierta();

        try {
            $this->model->crear([
                'numero_comprobante' => $this->model->getUltimoComprobante(),
                'paciente_id'        => $_POST['paciente_id'] ?: null,
                'optometrista_id'    => $_POST['optometrista_id'] ?: null,
                'fecha_examen'       => $_POST['fecha_examen'] ?? date('Y-m-d H:i:s'),
                'motivo'             => $_POST['motivo'] ?? null,
                'resultado'          => $_POST['resultado'] ?? null,
                'receta_optica'      => $_POST['receta_optica'] ?? null,
                'precio'             => $precio,
                'descuento'          => $descuento,
                'total'              => $total,
                'tipo_pago'          => $_POST['tipo_pago'] ?? 'Efectivo',
                'monto_recibido'     => $montoRecibido,
                'vuelto'             => max(0, $montoRecibido - $total),
                'caja_id'            => $caja['id'] ?? null,
                'usuario_id'         => $_SESSION['usuario_id'],
            ]);
            header("Location: index.php?page=examenes&msg=creada");
            exit();
        } catch (\Exception $e) {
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
        if (!$id) {
            header("Location: index.php?page=examenes");
            exit();
        }

        try {
            $this->model->update($id, [
                'optometrista_id' => $_POST['optometrista_id'] ?: null,
                'fecha_examen'    => $_POST['fecha_examen'] ?? date('Y-m-d H:i:s'),
                'motivo'          => $_POST['motivo'] ?? null,
                'resultado'       => $_POST['resultado'] ?? null,
                'receta_optica'   => $_POST['receta_optica'] ?? null,
            ]);
            header("Location: index.php?page=examenes&msg=actualizada");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=examenes&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function detalle() {
        if (isset($_GET['ajax'], $_GET['id'])) {
            $examen = $this->model->getById((int) $_GET['id']);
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
                $this->model->anular($id);
                header("Location: index.php?page=examenes&msg=anulada");
                exit();
            } catch (\Exception $e) {
                header("Location: index.php?page=examenes&error=" . urlencode($e->getMessage()));
                exit();
            }
        }
        header("Location: index.php?page=examenes");
        exit();
    }

    public function imprimir() {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) {
            header("Location: index.php?page=examenes");
            exit();
        }

        $examen = $this->model->getById($id);
        if (!$examen) {
            header("Location: index.php?page=examenes");
            exit();
        }

        $config = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $paciente = null;
        if ($examen['paciente_id']) {
            $stmt = $this->pdo->prepare("SELECT * FROM pacientes WHERE id = ?");
            $stmt->execute([$examen['paciente_id']]);
            $paciente = $stmt->fetch();
        }

        $optometrista = null;
        if ($examen['optometrista_id']) {
            $stmt = $this->pdo->prepare("SELECT * FROM optometristas WHERE id = ?");
            $stmt->execute([$examen['optometrista_id']]);
            $optometrista = $stmt->fetch();
        }

        require_once __DIR__ . '/../views/consultas/imprimir.php';
    }
}
