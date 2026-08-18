<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ComprobanteElectronico.php';
require_once __DIR__ . '/../models/SerieDocumento.php';
require_once __DIR__ . '/../services/SunatService.php';

class FacturacionController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $filtros = [
            'tipo' => $_GET['tipo'] ?? null,
            'estado' => $_GET['estado'] ?? null,
            'buscar' => $_GET['buscar'] ?? null,
            'fecha_desde' => $_GET['fecha_desde'] ?? null,
            'fecha_hasta' => $_GET['fecha_hasta'] ?? null,
        ];
        $filtros = array_filter($filtros);

        $model = new ComprobanteElectronico($this->pdo);
        $comprobantes = $model->getAll($filtros);
        $stats = $model->getStats();

        require_once __DIR__ . '/../views/facturacion/index.php';
    }

    public function show() {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { header("Location: index.php?page=facturacion"); exit(); }

        $model = new ComprobanteElectronico($this->pdo);
        $comprobante = $model->getById($id);
        if (!$comprobante) { header("Location: index.php?page=facturacion"); exit(); }

        require_once __DIR__ . '/../views/facturacion/show.php';
    }

    public function emitir() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=facturacion");
            exit();
        }

        $ventaId = (int)($_POST['venta_id'] ?? 0);
        $tipoDocumento = $_POST['tipo_documento'] ?? '03';

        try {
            $service = new SunatService($this->pdo);
            $comprobante = $service->emitirComprobante($ventaId, $tipoDocumento);
            header("Location: index.php?page=facturacion.show&id=" . $comprobante['id'] . "&msg=emitido");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=facturacion&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function enviar() {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { header("Location: index.php?page=facturacion"); exit(); }

        try {
            $service = new SunatService($this->pdo);
            $result = $service->enviarASunat($id);
            $msg = $result['success'] ? 'enviado' : 'error_envio';
            header("Location: index.php?page=facturacion.show&id=$id&msg=$msg");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=facturacion.show&id=$id&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function anular() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=facturacion");
            exit();
        }

        $id = (int)($_POST['comprobante_id'] ?? 0);
        $motivo = $_POST['motivo'] ?? '';

        try {
            $model = new ComprobanteElectronico($this->pdo);
            $comprobante = $model->getById($id);
            if (!$comprobante) throw new \Exception("Comprobante no encontrado");

            $service = new SunatService($this->pdo);
            $nc = $service->emitirNotaCredito($comprobante['venta_id'], $motivo, '01');
            header("Location: index.php?page=facturacion.show&id=" . $nc['id'] . "&msg=nc_generada");
            exit();
        } catch (\Exception $e) {
            header("Location: index.php?page=facturacion.show&id=$id&error=" . urlencode($e->getMessage()));
            exit();
        }
    }

    public function notaDebito() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=facturacion");
            exit();
        }
        header("Location: index.php?page=facturacion");
        exit();
    }

    public function descargarXml() {
        $id = (int)($_GET['id'] ?? 0);
        $model = new ComprobanteElectronico($this->pdo);
        $c = $model->getById($id);
        if (!$c || !$c['xml_path']) {
            header("Location: index.php?page=facturacion.show&id=$id&error=XML+no+disponible");
            exit();
        }
        $path = BASE_PATH . '/' . $c['xml_path'];
        if (file_exists($path)) {
            header('Content-Type: application/xml');
            header('Content-Disposition: attachment; filename="' . $c['numero_completo'] . '.xml"');
            readfile($path);
            exit();
        }
        header("Location: index.php?page=facturacion.show&id=$id&error=XML+no+encontrado");
        exit();
    }

    public function descargarCdr() {
        $id = (int)($_GET['id'] ?? 0);
        $model = new ComprobanteElectronico($this->pdo);
        $c = $model->getById($id);
        if (!$c || !$c['cdr_path']) {
            header("Location: index.php?page=facturacion.show&id=$id&error=CDR+no+disponible");
            exit();
        }
        $path = BASE_PATH . '/' . $c['cdr_path'];
        if (file_exists($path)) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="R-' . $c['numero_completo'] . '.zip"');
            readfile($path);
            exit();
        }
        header("Location: index.php?page=facturacion.show&id=$id&error=CDR+no+encontrado");
        exit();
    }

    public function pdf() {
        $id = (int)($_GET['id'] ?? 0);
        $model = new ComprobanteElectronico($this->pdo);
        $comprobante = $model->getById($id);
        if (!$comprobante) { header("Location: index.php?page=facturacion"); exit(); }

        $config = [];
        $configRows = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $config = $configRows;

        require_once __DIR__ . '/../views/facturacion/pdf.php';
    }

    public function ticket() {
        $id = (int)($_GET['id'] ?? 0);
        $model = new ComprobanteElectronico($this->pdo);
        $comprobante = $model->getById($id);
        if (!$comprobante) { header("Location: index.php?page=facturacion"); exit(); }

        $config = [];
        $configRows = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $config = $configRows;

        require_once __DIR__ . '/../views/facturacion/ticket.php';
    }

    public function configuracion() {
        $config = [];
        $configRows = $this->pdo->query("SELECT clave, valor, descripcion FROM configuracion")->fetchAll();
        foreach ($configRows as $row) {
            $config[$row['clave']] = $row;
        }

        $seriesModel = new SerieDocumento($this->pdo);
        $series = $seriesModel->getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $this->pdo->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?");
            $campos = ['sunat_modo', 'sunat_usuario_sol', 'sunat_clave_sol', 'sunat_certificado_password',
                        'ubigeo', 'departamento', 'provincia', 'distrito', 'facturacion_electronica_activa',
                        'razon_social', 'ruc_empresa', 'nombre_comercial', 'cierre_automatico_status'];
            foreach ($campos as $campo) {
                if (isset($_POST[$campo])) {
                    $stmt->execute([$_POST[$campo], $campo]);
                }
            }
            header("Location: index.php?page=facturacion.configuracion&msg=guardado");
            exit();
        }

        require_once __DIR__ . '/../views/facturacion/configuracion.php';
    }

    public function guardarConfiguracion() {
        $this->configuracion();
    }

    public function crearSerie() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=facturacion.configuracion");
            exit();
        }

        $seriesModel = new SerieDocumento($this->pdo);
        $seriesModel->create([
            'tipo_documento' => $_POST['tipo_documento'] ?? '01',
            'serie' => $_POST['serie'] ?? '',
            'descripcion' => $_POST['descripcion'] ?? null,
        ]);
        header("Location: index.php?page=facturacion.configuracion&msg=serie_creada");
        exit();
    }

    public function resumenes() {
        require_once __DIR__ . '/../views/facturacion/resumenes.php';
    }

    public function generarResumen() {
        header("Location: index.php?page=facturacion.resumenes");
        exit();
    }
}
