<?php
require_once __DIR__ . '/../models/HistorialClinico.php';

class HistorialController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new HistorialClinico($pdo);
    }

    public function index() {
        $buscar = $_GET['buscar'] ?? '';
        $solo_reporte = !empty($_GET['paciente_id']);
        $pacientes = $this->model->buscarPacientesJSON($buscar);

        $paciente = null;
        $citas = $examenes = $ordenes = $ventas = $garantias = [];
        $productos_comprados = $medidas_opticas = $historial_cronologico = [];
        $paciente_id = $_GET['paciente_id'] ?? null;

        if ($paciente_id) {
            $paciente = $this->model->getResumenPaciente($paciente_id);
            if ($paciente) {
                $citas     = $this->model->getCitas($paciente_id);
                $examenes  = $this->model->getExamenes($paciente_id);
                $ordenes   = $this->model->getOrdenesTrabajo($paciente_id);
                $ventas    = $this->model->getVentas($paciente_id);
                $garantias = $this->model->getGarantias($paciente_id);
                $productos_comprados = $this->model->getProductosComprados($paciente_id);
                $medidas_opticas = $this->model->getMedidasOpticas($paciente_id);
                $historial_cronologico = $this->model->getHistorialCronologico($paciente_id);
            }
        }

        require_once __DIR__ . '/../views/historial/index.php';
    }

    public function ajaxBuscar() {
        @ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        try {
            $buscar = $_GET['buscar'] ?? '';
            $pacientes = $this->model->buscarPacientesJSON($buscar);
            echo json_encode(['data' => $pacientes], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }

    public function ajaxHistorial() {
        @ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        try {
            $paciente_id = (int) ($_GET['paciente_id'] ?? 0);
            if (!$paciente_id) {
                echo json_encode(['error' => 'Paciente no especificado']);
                exit();
            }
            $paciente = $this->model->getResumenPaciente($paciente_id);
            if (!$paciente) {
                echo json_encode(['error' => 'Paciente no encontrado']);
                exit();
            }

            $citas    = $this->model->getCitas($paciente_id);
            $examenes = $this->model->getExamenes($paciente_id);
            $ordenes  = $this->model->getOrdenesTrabajo($paciente_id);
            $ventas   = $this->model->getVentas($paciente_id);
            $garantias = $this->model->getGarantias($paciente_id);
            $productos_comprados = $this->model->getProductosComprados($paciente_id);
            $medidas_opticas     = $this->model->getMedidasOpticas($paciente_id);
            $historial_cronologico = $this->model->getHistorialCronologico($paciente_id);

            $data = [
                'paciente' => $paciente,
                'citas'    => $citas,
                'examenes' => $examenes,
                'ordenes'  => $ordenes,
                'ventas'   => $ventas,
                'garantias'=> $garantias,
                'productos_comprados' => $productos_comprados,
                'medidas_opticas'     => $medidas_opticas,
                'historial_cronologico' => $historial_cronologico,
                '_debug' => [
                    'paciente_id' => $paciente_id,
                    'count_ventas' => count($ventas),
                    'count_citas' => count($citas),
                    'count_examenes' => count($examenes),
                    'count_ordenes' => count($ordenes),
                    'count_historial_cronologico' => count($historial_cronologico),
                    'count_productos' => count($productos_comprados),
                ],
            ];
            echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }

    public function detalle() {
        if (isset($_GET['ajax']) && isset($_GET['id']) && isset($_GET['tipo'])) {
            @ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            try {
                if ($_GET['tipo'] === 'examen') {
                    $data = $this->model->getDetalleExamen((int) $_GET['id']);
                }
                echo json_encode($data ?? [], JSON_UNESCAPED_UNICODE);
            } catch (Exception $e) {
                echo json_encode(['error' => $e->getMessage()]);
            }
            exit();
        }
        header("Location: index.php?page=historial");
        exit();
    }
}