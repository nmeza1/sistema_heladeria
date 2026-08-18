<?php
class ComprobanteElectronico {
    private $pdo;

    const TIPOS = [
        '01' => 'Factura',
        '03' => 'Boleta',
        '07' => 'Nota de Credito',
        '08' => 'Nota de Debito',
        '09' => 'Guia de Remision',
    ];

    const MOTIVOS_NC = [
        '01' => 'Anulacion de la operacion',
        '02' => 'Anulacion por error en el RUC',
        '03' => 'Correccion de la razon social',
        '04' => 'Correccion de la direccion del receptor',
        '05' => 'Correccion de la descripcion del bien',
        '06' => 'Retiro de mercaderia',
        '07' => 'Descuento global',
        '08' => 'Descuento por item',
        '09' => 'Devolucion total',
        '10' => 'Devolucion por item',
    ];

    const MOTIVOS_ND = [
        '01' => 'Intereses por mora',
        '02' => 'Aumento en el valor',
        '03' => 'Penalidades',
        '04' => 'Otros conceptos',
    ];

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($filtros = []) {
        $where = "1=1";
        $params = [];

        if (!empty($filtros['tipo'])) {
            $where .= " AND ce.tipo_documento = ?";
            $params[] = $filtros['tipo'];
        }
        if (!empty($filtros['estado'])) {
            $where .= " AND ce.estado_sunat = ?";
            $params[] = $filtros['estado'];
        }
        if (!empty($filtros['buscar'])) {
            $b = '%' . $filtros['buscar'] . '%';
            $where .= " AND (ce.numero_completo LIKE ? OR ce.receptor_numero_doc LIKE ? OR ce.receptor_razon_social LIKE ?)";
            $params[] = $b;
            $params[] = $b;
            $params[] = $b;
        }
        if (!empty($filtros['fecha_desde'])) {
            $where .= " AND ce.fecha_emision >= ?";
            $params[] = $filtros['fecha_desde'];
        }
        if (!empty($filtros['fecha_hasta'])) {
            $where .= " AND ce.fecha_emision <= ?";
            $params[] = $filtros['fecha_hasta'];
        }

        $sql = "SELECT ce.*, v.TotalGeneral as venta_total
                FROM comprobantes_electronicos ce
                LEFT JOIN Ventas v ON ce.venta_id = v.ID_Venta
                WHERE $where
                ORDER BY ce.fecha_emision DESC, ce.id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare(
            "SELECT ce.*, v.TotalGeneral as venta_total, v.MetodoPago, v.FechaHora as venta_fecha
             FROM comprobantes_electronicos ce
             LEFT JOIN Ventas v ON ce.venta_id = v.ID_Venta
             WHERE ce.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getByVenta($ventaId) {
        $stmt = $this->pdo->prepare("SELECT * FROM comprobantes_electronicos WHERE venta_id = ? ORDER BY id DESC");
        $stmt->execute([$ventaId]);
        return $stmt->fetch();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO comprobantes_electronicos 
            (venta_id, tipo_documento, serie, numero, numero_completo, emisor_ruc, emisor_razon_social,
             receptor_tipo_doc, receptor_numero_doc, receptor_razon_social, receptor_direccion, receptor_email,
             fecha_emision, hora_emision, moneda, total_gravadas, total_igv, total_descuentos, importe_total,
             importe_letras, estado_sunat, doc_referencia_tipo, doc_referencia_serie_numero,
             codigo_motivo_nc, motivo_referencia, user_id)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $data['venta_id'], $data['tipo_documento'], $data['serie'], $data['numero'],
            $data['numero_completo'], $data['emisor_ruc'], $data['emisor_razon_social'],
            $data['receptor_tipo_doc'] ?? '0', $data['receptor_numero_doc'] ?? '00000000',
            $data['receptor_razon_social'] ?? 'CLIENTE GENERICO', $data['receptor_direccion'] ?? null,
            $data['receptor_email'] ?? null, $data['fecha_emision'], $data['hora_emision'] ?? null,
            $data['moneda'] ?? 'PEN', $data['total_gravadas'] ?? 0, $data['total_igv'] ?? 0,
            $data['total_descuentos'] ?? 0, $data['importe_total'] ?? 0, $data['importe_letras'] ?? '',
            $data['estado_sunat'] ?? 'pendiente', $data['doc_referencia_tipo'] ?? null,
            $data['doc_referencia_serie_numero'] ?? null, $data['codigo_motivo_nc'] ?? null,
            $data['motivo_referencia'] ?? null, $data['user_id'] ?? null
        ]);
        return $this->pdo->lastInsertId();
    }

    public function update($id, $data) {
        $sets = [];
        $params = [];
        foreach ($data as $key => $value) {
            $sets[] = "$key = ?";
            $params[] = $value;
        }
        $params[] = $id;
        $stmt = $this->pdo->prepare("UPDATE comprobantes_electronicos SET " . implode(', ', $sets) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    public function getStats() {
        $row = $this->pdo->query(
            "SELECT 
                COUNT(*) as total,
                SUM(estado_sunat = 'aceptado') as aceptados,
                SUM(estado_sunat IN ('pendiente', 'enviado')) as pendientes,
                SUM(estado_sunat IN ('rechazado', 'excepcion')) as rechazados
             FROM comprobantes_electronicos"
        )->fetch();
        return $row;
    }

    public function count() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM comprobantes_electronicos")->fetchColumn();
    }
}
