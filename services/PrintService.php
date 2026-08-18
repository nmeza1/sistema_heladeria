<?php
/**
 * Servicio de Impresion Termica 80mm
 * Soporta: IP/TCP (LAN/WiFi) y Bluetooth (RawBT/app puente)
 */
class PrintService {
    private $config;

    // Comandos ESC/POS
    const ESC = "\x1b";
    const GS = "\x1d";
    const LF = "\x0a";

    public function __construct($config = []) {
        $this->config = array_merge([
            'ip'             => $config['impresora_ip'] ?? '192.168.1.100',
            'port'           => $config['impresora_puerto'] ?? 9100,
            'method'         => $config['impresora_metodo'] ?? 'ip', // ip | bluetooth | preview
            'paper_width'    => 80, // mm
            'char_per_line'  => 48, // caracteres por linea en 80mm
            'empresa_nombre' => $config['empresa_nombre'] ?? 'Heladeria & Crackies',
            'empresa_ruc'    => $config['empresa_ruc'] ?? '',
            'empresa_dir'    => $config['empresa_direccion'] ?? '',
            'empresa_tel'    => $config['empresa_telefono'] ?? '',
            'moneda'         => $config['moneda_simbolo'] ?? 'S/',
            'cut_paper'      => true,
            'open_drawer'    => false,
        ], $config);
    }

    /**
     * Imprimir ticket de venta
     */
    public function imprimirVenta($venta, $detalles, $options = []) {
        $buffer = '';

        // Header
        $buffer .= $this->center($this->config['empresa_nombre']);
        $buffer .= $this->center('RUC: ' . $this->config['empresa_ruc']) . self::LF;
        $buffer .= $this->center($this->config['empresa_dir']) . self::LF;
        $buffer .= $this->center('Tel: ' . $this->config['empresa_tel']) . self::LF;
        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;

        // Tipo de comprobante
        $tipo = $options['tipo_comprobante'] ?? 'TICKET';
        $buffer .= $this->center($tipo) . self::LF;
        $buffer .= $this->center('Nro: ' . ($options['numero'] ?? $venta['ID_Venta'])) . self::LF;
        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;

        // Fecha y hora
        $buffer .= 'Fecha: ' . date('d/m/Y', strtotime($venta['FechaHora'])) . self::LF;
        $buffer .= 'Hora:  ' . date('H:i:s', strtotime($venta['FechaHora'])) . self::LF;
        $buffer .= 'Cajero: ' . ($venta['UsuarioVendedor'] ?? '') . self::LF;
        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;

        // Detalle - encabezado
        $buffer .= $this->left('CANT') . $this->right('PRECIO') . self::LF;
        $buffer .= $this->left('PRODUCTO', 30) . self::LF;
        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;

        // Detalle - items
        $subtotal = 0;
        foreach ($detalles as $d) {
            $cant = $d['Cantidad'];
            $precio = (float)$d['PrecioVendido'];
            $nombre = $d['producto_nombre'] ?? $d['Nombre'] ?? 'Producto';
            $lineTotal = $cant * $precio;
            $subtotal += $lineTotal;

            // Linea 1: producto
            $buffer .= $this->left($nombre, 30) . self::LF;
            // Linea 2: cantidad x precio = total
            $buffer .= $this->left('  ' . $cant . ' x ' . $this->config['moneda'] . number_format($precio, 2))
                     . $this->right($this->config['moneda'] . number_format($lineTotal, 2)) . self::LF;
        }

        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;

        // Subtotales
        $buffer .= $this->left('SUBTOTAL') . $this->right($this->config['moneda'] . number_format($subtotal, 2)) . self::LF;

        // IGV si aplica
        $igvPct = (float)($options['igv'] ?? 18);
        $igv = $subtotal * $igvPct / (100 + $igvPct);
        $base = $subtotal - $igv;
        if (($options['con_igv'] ?? false)) {
            $buffer .= $this->left('Base Imponible') . $this->right($this->config['moneda'] . number_format($base, 2)) . self::LF;
            $buffer .= $this->left('IGV (' . $igvPct . '%)') . $this->right($this->config['moneda'] . number_format($igv, 2)) . self::LF;
            $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;
        }

        // TOTAL
        $buffer .= $this->bold(true);
        $buffer .= $this->left('TOTAL') . $this->right($this->config['moneda'] . number_format($subtotal, 2)) . self::LF;
        $buffer .= $this->bold(false);

        // Metodo de pago
        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;
        $buffer .= 'Pago: ' . ($venta['MetodoPago'] ?? 'Efectivo') . self::LF;

        // Socio(s)
        if (!empty($options['socios'])) {
            $buffer .= 'Negocio: ' . $options['socios'] . self::LF;
        }

        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;
        $buffer .= $this->center('** Gracias por su compra **') . self::LF;
        $buffer .= $this->center('www.heladeria.com') . self::LF;
        $buffer .= self::LF . self::LF;

        // Corte de papel
        if ($this->config['cut_paper']) {
            $buffer .= self::GS . 'V' . (self::config['open_drawer'] ? '99' : '0') . "\x00";
        }

        return $this->send($buffer);
    }

    /**
     * Imprimir ticket de caja
     */
    public function imprimirCaja($caja, $options = []) {
        $buffer = '';

        $buffer .= $this->center($this->config['empresa_nombre']) . self::LF;
        $buffer .= str_repeat('*', $this->config['char_per_line']) . self::LF;
        $buffer .= $this->center('ARQUEO DE CAJA') . self::LF;
        $buffer .= str_repeat('*', $this->config['char_per_line']) . self::LF;

        $buffer .= 'Fecha Apertura: ' . date('d/m/Y H:i', strtotime($caja['fecha_apertura'])) . self::LF;
        $buffer .= 'Cajero: ' . ($caja['usuario_nombre'] ?? '') . self::LF;
        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;

        $buffer .= $this->left('Monto Inicial:') . $this->right($this->config['moneda'] . number_format((float)$caja['monto_inicial'], 2)) . self::LF;
        $buffer .= $this->left('Total Efectivo:') . $this->right($this->config['moneda'] . number_format((float)$caja['monto_efectivo'], 2)) . self::LF;

        // Otros medios de pago
        foreach (['yape', 'plin', 'tarjeta'] as $medio) {
            $monto = (float)($caja["monto_$medio"] ?? 0);
            if ($monto > 0) {
                $buffer .= $this->left(ucfirst($medio) . ':') . $this->right($this->config['moneda'] . number_format($monto, 2)) . self::LF;
            }
        }

        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;
        $buffer .= $this->bold(true);
        $buffer .= $this->left('TOTAL CAJA:') . $this->right($this->config['moneda'] . number_format((float)($caja['monto_final'] ?? 0), 2)) . self::LF;
        $buffer .= $this->bold(false);

        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;
        $buffer .= $this->left('Total Ventas:') . $this->right($this->config['moneda'] . number_format((float)$caja['total_ventas'], 2)) . self::LF;
        $buffer .= $this->left('Total Egresos:') . $this->right($this->config['moneda'] . number_format((float)$caja['total_egresos'], 2)) . self::LF;
        $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;

        if (!empty($options['observaciones'])) {
            $buffer .= 'Nota: ' . $options['observaciones'] . self::LF;
            $buffer .= str_repeat('-', $this->config['char_per_line']) . self::LF;
        }

        $buffer .= $this->center('** Cierre de Caja **') . self::LF;
        $buffer .= self::LF . self::LF;

        if ($this->config['cut_paper']) {
            $buffer .= self::GS . 'V' . "\x00" . "\x00";
        }

        return $this->send($buffer);
    }

    /**
     * Generar ticket como texto plano (para Bluetooth/RawBT)
     */
    public function generarTicketTexto($venta, $detalles, $options = []) {
        $buffer = '';
        $charLine = $this->config['char_per_line'];

        $buffer .= $this->center($this->config['empresa_nombre']) . "\n";
        $buffer .= $this->center('RUC: ' . $this->config['empresa_ruc']) . "\n";
        $buffer .= $this->center($this->config['empresa_dir']) . "\n";
        $buffer .= str_repeat('-', $charLine) . "\n";
        $buffer .= $this->center($options['tipo_comprobante'] ?? 'TICKET') . "\n";
        $buffer .= $this->center('Nro: ' . ($options['numero'] ?? $venta['ID_Venta'])) . "\n";
        $buffer .= str_repeat('-', $charLine) . "\n";
        $buffer .= 'Fecha: ' . date('d/m/Y H:i', strtotime($venta['FechaHora'])) . "\n";
        $buffer .= 'Cajero: ' . ($venta['UsuarioVendedor'] ?? '') . "\n";
        $buffer .= str_repeat('-', $charLine) . "\n";
        $buffer .= str_pad('CANT', 6) . str_pad('PRECIO', 12, ' ', STR_PAD_LEFT) . "\n";
        $buffer .= 'PRODUCTO' . "\n";
        $buffer .= str_repeat('-', $charLine) . "\n";

        $total = 0;
        foreach ($detalles as $d) {
            $cant = $d['Cantidad'];
            $precio = (float)$d['PrecioVendido'];
            $nombre = $d['producto_nombre'] ?? $d['Nombre'] ?? 'Item';
            $lineTotal = $cant * $precio;
            $total += $lineTotal;
            $buffer .= $nombre . "\n";
            $buffer .= '  ' . $cant . ' x S/ ' . number_format($precio, 2) . str_pad('S/ ' . number_format($lineTotal, 2), 20, ' ', STR_PAD_LEFT) . "\n";
        }

        $buffer .= str_repeat('-', $charLine) . "\n";
        $buffer .= str_pad('TOTAL:', $charLine - 10, ' ') . 'S/ ' . number_format($total, 2) . "\n";
        $buffer .= str_repeat('-', $charLine) . "\n";
        $buffer .= 'Pago: ' . ($venta['MetodoPago'] ?? 'Efectivo') . "\n";
        $buffer .= str_repeat('-', $charLine) . "\n";
        $buffer .= str_repeat(' ', ($charLine - 24) / 2) . "** Gracias por su compra **" . "\n";
        $buffer .= "\n\n";

        return $buffer;
    }

    /**
     * Obtener datos para app de Bluetooth (RawBT compatible)
     */
    public function getBluetoothData($venta, $detalles, $options = []) {
        $texto = $this->generarTicketTexto($venta, $detalles, $options);
        $textoBase64 = base64_encode($texto);

        // URL scheme para RawBT
        return [
            'texto' => $texto,
            'texto_base64' => $textoBase64,
            'rawbt_url' => "rawbt:base64,{$textoBase64}",
            'rawbt_intent' => "intent:#Intent;S.text={$textoBase64};component=com.dantelabs.rawbt/.printer.WifiActivity;end",
            'share_text' => $texto,
        ];
    }

    /**
     * Enviar buffer por TCP socket (impresora por IP)
     */
    private function send($buffer) {
        $method = $this->config['method'];

        switch ($method) {
            case 'ip':
                return $this->sendByIp($buffer);
            case 'preview':
                return ['success' => true, 'method' => 'preview', 'buffer' => $buffer];
            default:
                return ['success' => false, 'error' => "Metodo no soportado: $method"];
        }
    }

    /**
     * Enviar por TCP socket a la impresora
     */
    private function sendByIp($buffer) {
        $ip = $this->config['ip'];
        $port = $this->config['port'];
        $timeout = 5;

        $errno = 0;
        $errstr = '';

        $fp = @fsockopen($ip, $port, $errno, $errstr, $timeout);

        if (!$fp) {
            return [
                'success' => false,
                'error' => "No se pudo conectar a la impresora en {$ip}:{$port}",
                'detail' => $errstr,
                'code' => $errno,
            ];
        }

        // Enviar datos
        $written = fwrite($fp, $buffer);
        fclose($fp);

        if ($written === false) {
            return [
                'success' => false,
                'error' => 'Error al enviar datos a la impresora',
            ];
        }

        return [
            'success' => true,
            'method' => 'ip',
            'ip' => $ip,
            'port' => $port,
            'bytes' => $written,
        ];
    }

    // ==================== Helpers de formato ====================

    private function center($text, $width = null) {
        $width = $width ?? $this->config['char_per_line'];
        $len = mb_strlen($text);
        $pad = max(0, ($width - $len) / 2);
        return str_repeat(' ', (int)$pad) . $text;
    }

    private function left($text, $maxLen = null) {
        $maxLen = $maxLen ?? $this->config['char_per_line'];
        return mb_substr($text, 0, $maxLen);
    }

    private function right($text) {
        $len = mb_strlen($text);
        $pad = max(0, $this->config['char_per_line'] - $len);
        return str_repeat(' ', $pad) . $text;
    }

    private function bold($on = true) {
        return self::ESC . 'E' . ($on ? "\x01" : "\x00");
    }

    private function doubleHeight($on = true) {
        return self::GS . '!' . ($on ? "\x10" : "\x00");
    }

    private function underline($style = 1) {
        return self::ESC . '-' . chr($style);
    }

    private function feed($lines = 3) {
        return self::ESC . 'd' . chr($lines);
    }
}
