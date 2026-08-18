<?php
class Garantia {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($desde = null, $hasta = null) {
        $sql = "SELECT g.*, p.nombre AS paciente_nombre, pr.nombre AS producto_nombre,
                       lc.nombre AS lente_contacto_nombre, ot.numero_orden
                FROM garantias g
                LEFT JOIN pacientes p ON g.paciente_id = p.id
                LEFT JOIN productos pr ON g.producto_id = pr.id
                LEFT JOIN lentes_contacto lc ON g.lente_contacto_id = lc.id
                LEFT JOIN ordenes_trabajo ot ON g.orden_trabajo_id = ot.id";
        $params = [];
        $where = [];
        if ($desde && $hasta) {
            $where[] = "DATE(g.fecha_inicio) BETWEEN ? AND ?";
            $params = [$desde, $hasta];
        } elseif ($desde) {
            $where[] = "DATE(g.fecha_inicio) >= ?";
            $params = [$desde];
        } elseif ($hasta) {
            $where[] = "DATE(g.fecha_inicio) <= ?";
            $params = [$hasta];
        }
        if ($where) $sql .= " WHERE " . implode(" AND ", $where);
        $sql .= " ORDER BY g.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM garantias WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getProximoNumero() {
        $cfg = $this->pdo->query(
            "SELECT clave, valor FROM configuracion WHERE clave IN ('serie_garantia', 'numero_correlativo')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $prefijo = $cfg['serie_garantia'] ?? 'GNT';
        $cfgNum = (int)($cfg['numero_correlativo'] ?? 1);
        $stmt = $this->pdo->prepare(
            "SELECT numero_garantia FROM garantias WHERE numero_garantia LIKE ? ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(["{$prefijo}-%"]);
        $ultimo = $stmt->fetch();
        if ($ultimo) {
            $parts = explode('-', $ultimo['numero_garantia']);
            $num = max($cfgNum, (int)end($parts) + 1);
        } else {
            $num = $cfgNum;
        }
        return $prefijo . "-" . str_pad($num, 8, "0", STR_PAD_LEFT);
    }

    public function create($data) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO garantias (numero_garantia, orden_trabajo_id, producto_id, lente_contacto_id, cinta_id,
                 paciente_id, usuario_id, fecha_inicio, fecha_fin, tipo, descripcion, estado, activo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Activa', 1)"
            );
            $stmt->execute([
                $data['numero_garantia'] ?? $this->getProximoNumero(),
                $data['orden_trabajo_id'] ?? null,
                $data['producto_id'] ?? null,
                $data['lente_contacto_id'] ?? null,
                $data['cinta_id'] ?? null,
                $data['paciente_id'],
                $data['usuario_id'],
                $data['fecha_inicio'],
                $data['fecha_fin'],
                $data['tipo'],
                $data['descripcion'] ?? null,
            ]);
            $id = $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $id;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update($data) {
        $stmt = $this->pdo->prepare(
            "UPDATE garantias SET orden_trabajo_id=?, producto_id=?, lente_contacto_id=?, cinta_id=?,
             fecha_inicio=?, fecha_fin=?, tipo=?, descripcion=?, estado=? WHERE id=?"
        );
        return $stmt->execute([
            $data['orden_trabajo_id'] ?? null,
            $data['producto_id'] ?? null,
            $data['lente_contacto_id'] ?? null,
            $data['cinta_id'] ?? null,
            $data['fecha_inicio'],
            $data['fecha_fin'],
            $data['tipo'],
            $data['descripcion'] ?? null,
            $data['estado'] ?? 'Activa',
            $data['id'],
        ]);
    }

    public function delete($id) {
        return $this->pdo->prepare("UPDATE garantias SET activo = 0 WHERE id = ?")->execute([$id]);
    }

    public function getByPaciente($paciente_id) {
        $stmt = $this->pdo->prepare(
            "SELECT g.*, pr.nombre AS producto_nombre, lc.nombre AS lente_contacto_nombre
             FROM garantias g
             LEFT JOIN productos pr ON g.producto_id = pr.id
             LEFT JOIN lentes_contacto lc ON g.lente_contacto_id = lc.id
             WHERE g.paciente_id = ? ORDER BY g.fecha_inicio DESC"
        );
        $stmt->execute([$paciente_id]);
        return $stmt->fetchAll();
    }
}
