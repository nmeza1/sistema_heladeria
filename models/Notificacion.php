<?php
require_once __DIR__ . '/../config/database.php';

class Notificacion {
    private $pdo;

    public function __construct($pdo) { $this->pdo = $pdo; }

    // Plantillas
    public function plantillas($tipo = null) {
        $sql = "SELECT * FROM plantillas_notificacion WHERE activo = 1";
        $params = [];
        if ($tipo) { $sql .= " AND tipo = ?"; $params[] = $tipo; }
        $sql .= " ORDER BY nombre";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function plantillaPorId($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM plantillas_notificacion WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function guardarPlantilla($data) {
        if (!empty($data['id'])) {
            $stmt = $this->pdo->prepare("UPDATE plantillas_notificacion SET nombre=?, tipo=?, asunto=?, cuerpo=?, variables=?, activo=? WHERE id=?");
            $stmt->execute([$data['nombre'], $data['tipo'], $data['asunto'], $data['cuerpo'], $data['variables'], $data['activo'] ?? 1, $data['id']]);
        } else {
            $stmt = $this->pdo->prepare("INSERT INTO plantillas_notificacion (nombre, tipo, asunto, cuerpo, variables) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$data['nombre'], $data['tipo'], $data['asunto'], $data['cuerpo'], $data['variables']]);
            return $this->pdo->lastInsertId();
        }
    }

    // Notificaciones
    public function listar($desde = null, $hasta = null, $tipo = null, $estado = null) {
        $sql = "SELECT n.*, p.nombre AS paciente_nombre, u.nombre AS usuario_nombre
                FROM notificaciones n
                LEFT JOIN pacientes p ON n.paciente_id = p.id
                LEFT JOIN usuarios u ON n.usuario_id = u.id
                WHERE 1=1";
        $params = [];
        if ($desde) { $sql .= " AND DATE(n.created_at) >= ?"; $params[] = $desde; }
        if ($hasta) { $sql .= " AND DATE(n.created_at) <= ?"; $params[] = $hasta; }
        if ($tipo) { $sql .= " AND n.tipo = ?"; $params[] = $tipo; }
        if ($estado) { $sql .= " AND n.estado = ?"; $params[] = $estado; }
        $sql .= " ORDER BY n.created_at DESC LIMIT 200";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function registrar($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO notificaciones (tipo, destino, asunto, cuerpo, referencia_tipo, referencia_id, paciente_id, estado, usuario_id, programada_para)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'Pendiente', ?, ?)"
        );
        $stmt->execute([
            $data['tipo'], $data['destino'], $data['asunto'] ?? null, $data['cuerpo'],
            $data['referencia_tipo'] ?? null, $data['referencia_id'] ?? null,
            $data['paciente_id'] ?? null, $data['usuario_id'] ?? null, $data['programada_para'] ?? null
        ]);
        return $this->pdo->lastInsertId();
    }

    public function marcarEnviado($id, $respuesta = null) {
        $this->pdo->prepare("UPDATE notificaciones SET estado = 'Enviado', enviada_en = NOW(), respuesta = ? WHERE id = ?")
            ->execute([$respuesta, $id]);
    }

    public function marcarError($id, $error) {
        $this->pdo->prepare("UPDATE notificaciones SET estado = 'Error', respuesta = ? WHERE id = ?")
            ->execute([$error, $id]);
    }

    public function enviar($id) {
        $notif = $this->pdo->prepare("SELECT * FROM notificaciones WHERE id = ? AND estado = 'Pendiente'");
        $notif->execute([$id]);
        $n = $notif->fetch();
        if (!$n) return false;

        try {
            if ($n['tipo'] === 'WhatsApp') {
                $config = $this->pdo->query("SELECT clave, valor FROM config_notificaciones")->fetchAll(\PDO::FETCH_KEY_PAIR);
                $token = $config['whatsapp_token'] ?? '';
                $phoneId = $config['whatsapp_phone_id'] ?? '';
                $apiUrl = rtrim($config['whatsapp_api_url'] ?? 'https://graph.facebook.com/v18.0', '/');

                if ($token && $phoneId) {
                    $telefono = preg_replace('/[^0-9]/', '', $n['destino']);
                    if (strlen($telefono) === 9) $telefono = '51' . $telefono;

                    $body = json_encode([
                        'messaging_product' => 'whatsapp',
                        'to' => $telefono,
                        'type' => 'text',
                        'text' => ['body' => $n['cuerpo']]
                    ]);

                    $ch = curl_init("{$apiUrl}/{$phoneId}/messages");
                    curl_setopt_array($ch, [
                        CURLOPT_POST => true,
                        CURLOPT_HTTPHEADER => [
                            "Authorization: Bearer {$token}",
                            "Content-Type: application/json"
                        ],
                        CURLOPT_POSTFIELDS => $body,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT => 30,
                    ]);
                    $resp = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $curlErr = curl_error($ch);
                    curl_close($ch);

                    if ($httpCode >= 200 && $httpCode < 300) {
                        $this->marcarEnviado($id, $resp);
                        return true;
                    } else {
                        throw new \Exception("HTTP {$httpCode}: " . ($curlErr ?: $resp));
                    }
                } else {
                    $this->marcarEnviado($id, 'Sin credenciales API - registro simulado');
                    return true;
                }
            } else {
                $this->marcarEnviado($id, 'Envio simulado - OK');
                return true;
            }
        } catch (Exception $e) {
            $this->marcarError($id, $e->getMessage());
            return false;
        }
    }

    // Procesar recordatorios automaticos de citas
    public function procesarRecordatorios() {
        $config = $this->pdo->query("SELECT clave, valor FROM config_notificaciones")->fetchAll(\PDO::FETCH_KEY_PAIR);
        if (($config['notif_auto_recordatorio'] ?? '0') !== '1') return 0;

        $horas = (int) ($config['notif_recordatorio_horas'] ?? 24);
        $fecha_limite = date('Y-m-d H:i:s', strtotime("+{$horas} hours"));

        $citas = $this->pdo->prepare(
            "SELECT c.*, p.nombre AS paciente_nombre, p.telefono AS paciente_telefono,
                    p.email AS paciente_email, u.nombre AS usuario_nombre
             FROM citas c
             JOIN pacientes p ON c.paciente_id = p.id
             LEFT JOIN usuarios u ON c.usuario_id = u.id
             WHERE c.estado = 'Programada'
             AND CONCAT(c.fecha_cita, ' ', c.hora_cita) BETWEEN NOW() AND ?
             AND c.id NOT IN (SELECT referencia_id FROM notificaciones WHERE referencia_tipo = 'Cita' AND estado = 'Enviado')"
        );
        $citas->execute([$fecha_limite]);
        $enviadas = 0;

        foreach ($citas as $cita) {
            $plantilla = $this->pdo->prepare(
                "SELECT * FROM plantillas_notificacion WHERE tipo = 'WhatsApp' AND nombre LIKE '%Cita%' AND activo = 1 LIMIT 1"
            );
            $plantilla->execute();
            $plant = $plantilla->fetch();
            if (!$plant) continue;

            $vars = ['{paciente}', '{fecha}', '{hora}'];
            $vals = [$cita['paciente_nombre'], $cita['fecha_cita'], substr($cita['hora_cita'] ?? '', 0, 5)];
            $cuerpo = str_replace($vars, $vals, $plant['cuerpo']);

            $this->registrar([
                'tipo' => 'WhatsApp',
                'destino' => $cita['paciente_telefono'] ?? '',
                'asunto' => null,
                'cuerpo' => $cuerpo,
                'referencia_tipo' => 'Cita',
                'referencia_id' => $cita['id'],
                'paciente_id' => $cita['paciente_id'],
                'usuario_id' => $cita['usuario_id']
            ]);
            $enviadas++;
        }
        return $enviadas;
    }

    // Configuracion
    public function getConfig() {
        return $this->pdo->query("SELECT * FROM config_notificaciones ORDER BY clave")->fetchAll();
    }

    public function guardarConfig($data) {
        $stmt = $this->pdo->prepare("INSERT INTO config_notificaciones (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
        foreach ($data as $clave => $valor) {
            $stmt->execute([$clave, $valor]);
        }
    }
}
