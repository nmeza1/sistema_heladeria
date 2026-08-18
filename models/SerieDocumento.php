<?php
class SerieDocumento {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query("SELECT * FROM series_documentos ORDER BY tipo_documento, serie")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM series_documentos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getSiguienteNumero($tipoDocumento, $serie = null) {
        if (!$serie) {
            $serie = $this->getDefaultSerie($tipoDocumento);
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "SELECT correlativo_actual FROM series_documentos WHERE tipo_documento = ? AND serie = ? FOR UPDATE"
            );
            $stmt->execute([$tipoDocumento, $serie]);
            $row = $stmt->fetch();

            if (!$row) {
                $this->pdo->exec("INSERT INTO series_documentos (tipo_documento, serie, correlativo_actual, activo) VALUES ('$tipoDocumento', '$serie', 0, 1)");
                $correlativo = 1;
            } else {
                $correlativo = $row['correlativo_actual'] + 1;
                $this->pdo->prepare("UPDATE series_documentos SET correlativo_actual = ? WHERE tipo_documento = ? AND serie = ?")
                    ->execute([$correlativo, $tipoDocumento, $serie]);
            }

            $this->pdo->commit();

            $numero = str_pad($correlativo, 8, '0', STR_PAD_LEFT);
            return [
                'serie' => $serie,
                'numero' => $numero,
                'completo' => $serie . '-' . $numero,
            ];
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getDefaultSerie($tipoDocumento) {
        $map = [
            '01' => 'F001',
            '03' => 'B001',
            '07' => 'FC01',
            '08' => 'FD01',
            '09' => 'T001',
        ];
        return $map[$tipoDocumento] ?? 'F001';
    }

    public function create($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO series_documentos (tipo_documento, serie, descripcion, correlativo_actual, activo) VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([
            $data['tipo_documento'], $data['serie'], $data['descripcion'] ?? null,
            $data['correlativo_actual'] ?? 0, $data['activo'] ?? 1
        ]);
    }

    public function update($id, $data) {
        $stmt = $this->pdo->prepare(
            "UPDATE series_documentos SET tipo_documento = ?, serie = ?, descripcion = ?, correlativo_actual = ?, activo = ? WHERE id = ?"
        );
        return $stmt->execute([
            $data['tipo_documento'], $data['serie'], $data['descripcion'] ?? null,
            $data['correlativo_actual'] ?? 0, $data['activo'] ?? 1, $id
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM series_documentos WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
