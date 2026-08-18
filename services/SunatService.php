<?php
require_once __DIR__ . '/../helpers/NumeroALetras.php';

class SunatService {
    private $pdo;
    private $config = [];

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->loadConfig();
    }

    private function loadConfig() {
        $rows = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
        $this->config = $rows;
    }

    public function getConfig($key, $default = '') {
        return $this->config[$key] ?? $default;
    }

    public function isActiva() {
        return $this->getConfig('facturacion_electronica_activa', '0') === '1';
    }

    public function isBeta() {
        return $this->getConfig('sunat_modo', 'beta') === 'beta';
    }

    /**
     * Genera comprobante electronico a partir de una venta
     */
    public function emitirComprobante($ventaId, $tipoDocumento = '03') {
        $venta = $this->getVenta($ventaId);
        if (!$venta) throw new \Exception("Venta no encontrada");

        if ($venta['comprobante_electronico_id']) {
            throw new \Exception("Esta venta ya tiene un comprobante electronico asociado");
        }

        $serieDoc = new SerieDocumento($this->pdo);
        $numeracion = $serieDoc->getSiguienteNumero($tipoDocumento);

        $emisorRuc = $this->getConfig('ruc_empresa', '');
        $emisorRazon = $this->getConfig('razon_social', 'Heladeria & Crackies');

        $receptorTipoDoc = '0';
        $receptorNumDoc = '00000000';
        $receptorRazon = 'CLIENTE GENERICO';
        if ($tipoDocumento === '01') {
            $receptorTipoDoc = '6';
            $receptorNumDoc = $emisorRuc;
            $receptorRazon = $emisorRazon;
        }

        $totalGravadas = round((float)$venta['TotalGeneral'] / 1.18, 2);
        $totalIgv = round((float)$venta['TotalGeneral'] - $totalGravadas, 2);

        $comprobante = new ComprobanteElectronico($this->pdo);
        $id = $comprobante->create([
            'venta_id' => $ventaId,
            'tipo_documento' => $tipoDocumento,
            'serie' => $numeracion['serie'],
            'numero' => $numeracion['numero'],
            'numero_completo' => $numeracion['completo'],
            'emisor_ruc' => $emisorRuc,
            'emisor_razon_social' => $emisorRazon,
            'receptor_tipo_doc' => $receptorTipoDoc,
            'receptor_numero_doc' => $receptorNumDoc,
            'receptor_razon_social' => $receptorRazon,
            'fecha_emision' => date('Y-m-d'),
            'hora_emision' => date('H:i:s'),
            'moneda' => 'PEN',
            'total_gravadas' => $totalGravadas,
            'total_igv' => $totalIgv,
            'importe_total' => (float)$venta['TotalGeneral'],
            'importe_letras' => NumeroALetras::convertir((float)$venta['TotalGeneral']) . ' SOLES',
            'estado_sunat' => 'pendiente',
            'user_id' => $_SESSION['usuario_id'] ?? null,
        ]);

        $this->pdo->prepare("UPDATE Ventas SET comprobante_electronico_id = ? WHERE ID_Venta = ?")
            ->execute([$id, $ventaId]);

        return $comprobante->getById($id);
    }

    /**
     * Envia comprobante a SUNAT (placeholder - requiere Greenter)
     */
    public function enviarASunat($comprobanteId) {
        $c = (new ComprobanteElectronico($this->pdo))->getById($comprobanteId);
        if (!$c) throw new \Exception("Comprobante no encontrado");

        (new ComprobanteElectronico($this->pdo))->update($comprobanteId, [
            'estado_sunat' => 'enviado',
            'fecha_envio_sunat' => date('Y-m-d H:i:s'),
            'intentos_envio' => $c['intentos_envio'] + 1,
        ]);

        return [
            'success' => true,
            'codigo' => '0',
            'mensaje' => 'Comprobante registrado. Pendiente de envio a SUNAT (configure credenciales SOL y certificado)',
        ];
    }

    /**
     * Genera Nota de Credito
     */
    public function emitirNotaCredito($ventaId, $motivo, $codigoMotivo = '01') {
        $venta = $this->getVenta($ventaId);
        if (!$venta || !$venta['comprobante_electronico_id']) {
            throw new \Exception("La venta no tiene comprobante electronico para anular");
        }

        $comprobanteOrigen = (new ComprobanteElectronico($this->pdo))->getById($venta['comprobante_electronico_id']);
        $tipoNota = '07';
        $serieDefault = $comprobanteOrigen['tipo_documento'] === '01' ? 'FC01' : 'BC01';

        $serieDoc = new SerieDocumento($this->pdo);
        $numeracion = $serieDoc->getSiguienteNumero($tipoNota, $serieDefault);

        $comprobante = new ComprobanteElectronico($this->pdo);
        $id = $comprobante->create([
            'venta_id' => $ventaId,
            'tipo_documento' => $tipoNota,
            'serie' => $numeracion['serie'],
            'numero' => $numeracion['numero'],
            'numero_completo' => $numeracion['completo'],
            'emisor_ruc' => $comprobanteOrigen['emisor_ruc'],
            'emisor_razon_social' => $comprobanteOrigen['emisor_razon_social'],
            'receptor_tipo_doc' => $comprobanteOrigen['receptor_tipo_doc'],
            'receptor_numero_doc' => $comprobanteOrigen['receptor_numero_doc'],
            'receptor_razon_social' => $comprobanteOrigen['receptor_razon_social'],
            'fecha_emision' => date('Y-m-d'),
            'hora_emision' => date('H:i:s'),
            'moneda' => $comprobanteOrigen['moneda'],
            'total_gravadas' => $comprobanteOrigen['total_gravadas'],
            'total_igv' => $comprobanteOrigen['total_igv'],
            'importe_total' => $comprobanteOrigen['importe_total'],
            'importe_letras' => $comprobanteOrigen['importe_letras'],
            'doc_referencia_tipo' => $comprobanteOrigen['tipo_documento'],
            'doc_referencia_serie_numero' => $comprobanteOrigen['numero_completo'],
            'codigo_motivo_nc' => $codigoMotivo,
            'motivo_referencia' => $motivo,
            'estado_sunat' => 'pendiente',
            'user_id' => $_SESSION['usuario_id'] ?? null,
        ]);

        return $comprobante->getById($id);
    }

    private function getVenta($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM Ventas WHERE ID_Venta = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Convierte numero a letras
     */
    public function numeroALetras($numero) {
        return NumeroALetras::convertir($numero);
    }
}
