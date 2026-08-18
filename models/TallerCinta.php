<?php
class TallerCinta {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($etapa = null) {
        $sql = "SELECT t.*, p.nombre AS paciente_nombre, u.nombre AS tecnico_nombre,
                       ot.numero_orden, ot.estado AS orden_estado
                FROM taller_cintas t
                LEFT JOIN pacientes p ON t.paciente_id = p.id
                LEFT JOIN usuarios u ON t.tecnico_id = u.id
                LEFT JOIN ordenes_trabajo ot ON t.orden_trabajo_id = ot.id";
        $params = [];
        if ($etapa && in_array($etapa, ['Recepcion','Trazado','Corte','Montaje','Pulido','Control_Calidad','Listo','Entregado'])) {
            $sql .= " WHERE t.etapa = ?";
            $params = [$etapa];
        }
        $sql .= " ORDER BY t.prioridad ASC, t.fecha_ingreso DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare(
            "SELECT t.*, p.nombre AS paciente_nombre, p.telefono AS paciente_telefono,
                    u.nombre AS tecnico_nombre, ot.numero_orden,
                    ot.tipo, ot.material, ot.indice, ot.tratamientos, ot.color,
                    ot.od_esfera, ot.od_cilindro, ot.od_eje, ot.od_adicion,
                    ot.oi_esfera, ot.oi_cilindro, ot.oi_eje, ot.oi_adicion, ot.dp_mm
             FROM taller_cintas t
             LEFT JOIN pacientes p ON t.paciente_id = p.id
             LEFT JOIN usuarios u ON t.tecnico_id = u.id
             LEFT JOIN ordenes_trabajo ot ON t.orden_trabajo_id = ot.id
             WHERE t.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getHistorial($cinta_id) {
        $stmt = $this->pdo->prepare(
            "SELECT h.*, u.nombre AS tecnico_nombre
             FROM taller_historial_etapas h
             LEFT JOIN usuarios u ON h.tecnico_id = u.id
             WHERE h.cinta_id = ?
             ORDER BY h.created_at ASC"
        );
        $stmt->execute([$cinta_id]);
        return $stmt->fetchAll();
    }

    public function getProximoCodigo() {
        $cfg = $this->pdo->query(
            "SELECT clave, valor FROM configuracion WHERE clave = 'numero_correlativo'"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $cfgNum = (int)($cfg['numero_correlativo'] ?? 1);
        $stmt = $this->pdo->query("SELECT codigo_cinta FROM taller_cintas ORDER BY id DESC LIMIT 1");
        $ultimo = $stmt->fetch();
        if ($ultimo) {
            $parts = explode('-', $ultimo['codigo_cinta']);
            $num = max($cfgNum, (int)end($parts) + 1);
        } else {
            $num = $cfgNum;
        }
        return "CT-" . str_pad($num, 6, "0", STR_PAD_LEFT);
    }

    public function create($data) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO taller_cintas (codigo_cinta, orden_trabajo_id, paciente_id, etapa,
                 tecnico_id, prioridad, fecha_prometida, observaciones)
                 VALUES (?, ?, ?, 'Recepcion', ?, ?, ?, ?)"
            );
            $stmt->execute([
                $data['codigo_cinta'] ?? $this->getProximoCodigo(),
                $data['orden_trabajo_id'] ?? null,
                $data['paciente_id'],
                $data['tecnico_id'] ?? null,
                $data['prioridad'] ?? 'Normal',
                $data['fecha_prometida'] ?? null,
                $data['observaciones'] ?? null,
            ]);
            $id = $this->pdo->lastInsertId();

            $this->pdo->prepare(
                "INSERT INTO taller_historial_etapas (cinta_id, etapa, tecnico_id, observaciones)
                 VALUES (?, 'Recepcion', ?, ?)"
            )->execute([$id, $data['tecnico_id'] ?? null, 'Cinta creada - Ingreso al taller']);

            if (!empty($data['orden_trabajo_id'])) {
                $this->pdo->prepare(
                    "UPDATE ordenes_trabajo SET estado = 'En_Proceso' WHERE id = ? AND estado = 'Pendiente'"
                )->execute([$data['orden_trabajo_id']]);
            }

            $this->pdo->commit();
            return $id;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function avanzarEtapa($id, $etapa, $tecnico_id, $observaciones = null) {
        $this->pdo->beginTransaction();
        try {
            if ($etapa === 'Entregado') {
                $this->pdo->prepare(
                    "UPDATE taller_cintas SET etapa = ?, fecha_fin = NOW(), tecnico_id = ? WHERE id = ?"
                )->execute([$etapa, $tecnico_id, $id]);

                $cinta = $this->getById($id);
                if ($cinta && $cinta['orden_trabajo_id']) {
                    $this->pdo->prepare(
                        "UPDATE ordenes_trabajo SET estado = 'Entregado', fecha_entregado = NOW() WHERE id = ?"
                    )->execute([$cinta['orden_trabajo_id']]);
                }
            } else {
                $this->pdo->prepare(
                    "UPDATE taller_cintas SET etapa = ?, tecnico_id = ? WHERE id = ?"
                )->execute([$etapa, $tecnico_id, $id]);
            }

            $this->pdo->prepare(
                "INSERT INTO taller_historial_etapas (cinta_id, etapa, tecnico_id, observaciones)
                 VALUES (?, ?, ?, ?)"
            )->execute([$id, $etapa, $tecnico_id, $observaciones ?? "Avance a: $etapa"]);

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getResumenTaller() {
        return $this->pdo->query(
            "SELECT etapa, COUNT(*) as total FROM taller_cintas WHERE etapa != 'Entregado' GROUP BY etapa ORDER BY FIELD(etapa,'Recepcion','Trazado','Corte','Montaje','Pulido','Control_Calidad','Listo')"
        )->fetchAll();
    }
}
