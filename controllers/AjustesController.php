<?php
require_once __DIR__ . '/../config/database.php';

class AjustesController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $configuracion = $this->pdo->query("SELECT * FROM configuracion ORDER BY id")->fetchAll();
        $configMap = [];
        foreach ($configuracion as $c) $configMap[$c['clave']] = $c['valor'];

        $correlativos = [];
        $tipos = [
            'Ticket'  => ['serie_key' => 'ticket_serie',  'corr_key' => 'ticket_correlativo'],
            'Boleta'  => ['serie_key' => 'boleta_serie',  'corr_key' => 'boleta_correlativo'],
            'Factura' => ['serie_key' => 'factura_serie', 'corr_key' => 'factura_correlativo'],
        ];
        foreach ($tipos as $tipo => $keys) {
            $serie = $configMap[$keys['serie_key']] ?? '001';
            $corr  = (int)($configMap[$keys['corr_key']] ?? 1);
            $ult   = $serie . '-' . str_pad(max($corr - 1, 0), 8, '0', STR_PAD_LEFT);
            $correlativos[$tipo] = $ult;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $this->pdo->prepare("INSERT INTO configuracion (clave, valor, descripcion) VALUES (?, ?, '') ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
            foreach ($_POST as $clave => $valor) {
                if ($clave !== 'guardar') {
                    $stmt->execute([$clave, $valor]);
                }
            }
            header("Location: index.php?page=ajustes&msg=guardado");
            exit();
        }

        require_once __DIR__ . '/../views/ajustes/index.php';
    }

    public function correlativosAjax() {
        $configuracion = $this->pdo->query("SELECT * FROM configuracion ORDER BY id")->fetchAll();
        $configMap = [];
        foreach ($configuracion as $c) $configMap[$c['clave']] = $c['valor'];

        $correlativos = [];
        $tipos = [
            'Ticket'  => ['serie_key' => 'ticket_serie',  'corr_key' => 'ticket_correlativo'],
            'Boleta'  => ['serie_key' => 'boleta_serie',  'corr_key' => 'boleta_correlativo'],
            'Factura' => ['serie_key' => 'factura_serie', 'corr_key' => 'factura_correlativo'],
        ];
        foreach ($tipos as $tipo => $keys) {
            $serie = $configMap[$keys['serie_key']] ?? '001';
            $corr  = (int)($configMap[$keys['corr_key']] ?? 1);
            $ult   = $serie . '-' . str_pad(max($corr - 1, 0), 8, '0', STR_PAD_LEFT);
            $correlativos[$tipo] = ['ultimo' => $ult, 'siguiente' => $serie . '-' . str_pad($corr, 8, '0', STR_PAD_LEFT)];
        }
        header('Content-Type: application/json');
        echo json_encode($correlativos);
        exit();
    }
}
