<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Paciente.php';
require_once __DIR__ . '/../helpers/Pagination.php';

class PacientesController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Paciente($this->pdo);
    }

    public function index() {
        $where = "p.activo = 1";
        $params = [];

        $buscar = $_GET['buscar'] ?? '';
        if ($buscar !== '') {
            $where .= " AND (p.nombre LIKE ? OR p.apellidos LIKE ? OR p.numero_documento LIKE ? OR p.telefono LIKE ?)";
            $like = "%$buscar%";
            $params = array_merge($params, [$like, $like, $like, $like]);
        }

        $desde = $_GET['desde'] ?? '';
        $hasta = $_GET['hasta'] ?? '';
        if ($desde !== '') {
            $where .= " AND DATE(p.created_at) >= ?";
            $params[] = $desde;
        }
        if ($hasta !== '') {
            $where .= " AND DATE(p.created_at) <= ?";
            $params[] = $hasta;
        }

        // Total de registros
        $countSql = "SELECT COUNT(*) FROM pacientes p WHERE $where";
        $stmt = $this->pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        list($page, $perPage, $offset) = Pagination::getParams(25);

        $sql = "SELECT p.* FROM pacientes p WHERE $where ORDER BY p.nombre ASC LIMIT $perPage OFFSET $offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $pacientes = $stmt->fetchAll();

        $totalPages = (int)ceil($total / $perPage);
        $baseUrl = 'index.php?page=pacientes' . ($buscar !== '' ? '&buscar=' . urlencode($buscar) : '') . ($desde !== '' ? '&desde=' . urlencode($desde) : '') . ($hasta !== '' ? '&hasta=' . urlencode($hasta) : '');
        $pagination = Pagination::render($page, $totalPages, $baseUrl);

        require_once __DIR__ . '/../views/pacientes/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'nombre'             => $_POST['nombre'] ?? '',
                'apellidos'          => $_POST['apellidos'] ?? '',
                'tipo_documento'     => $_POST['tipo_documento'] ?? 'DNI',
                'numero_documento'   => $_POST['numero_documento'] ?? '',
                'fecha_nacimiento'   => $_POST['fecha_nacimiento'] ?? null,
                'sexo'               => $_POST['sexo'] ?? null,
                'telefono'           => $_POST['telefono'] ?? null,
                'email'              => $_POST['email'] ?? null,
                'direccion'          => $_POST['direccion'] ?? null,
                'alergias'           => $_POST['alergias'] ?? null,
                'observaciones_medicas' => $_POST['observaciones_medicas'] ?? null,
            ];
            $paciente_id = $this->model->create($data);

            if (!empty($_POST['od_esfera'])) {
                $medida = [
                    'paciente_id'              => $paciente_id,
                    'fecha_medicion'           => $_POST['fecha_medicion'] ?? date('Y-m-d'),
                    'tipo'                     => $_POST['tipo_medida'] ?? 'Lejos',
                    'od_esfera'                => $_POST['od_esfera'] ?: null,
                    'od_cilindro'              => $_POST['od_cilindro'] ?: null,
                    'od_eje'                   => $_POST['od_eje'] ?: null,
                    'od_adicion'               => $_POST['od_adicion'] ?: null,
                    'oi_esfera'                => $_POST['oi_esfera'] ?: null,
                    'oi_cilindro'              => $_POST['oi_cilindro'] ?: null,
                    'oi_eje'                   => $_POST['oi_eje'] ?: null,
                    'oi_adicion'               => $_POST['oi_adicion'] ?: null,
                    'distancia_interpupilar'   => $_POST['distancia_interpupilar'] ?: null,
                    'altura'                   => $_POST['altura'] ?: null,
                    'usuario_id'               => $_SESSION['usuario_id'],
                    'notas'                    => $_POST['medida_notas'] ?? null,
                ];
                $this->model->guardarMedida($medida);
            }

            header("Location: index.php?page=pacientes&msg=creado");
            exit();
        }
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'id'                 => $_POST['id'],
                'nombre'             => $_POST['nombre'] ?? '',
                'apellidos'          => $_POST['apellidos'] ?? '',
                'tipo_documento'     => $_POST['tipo_documento'] ?? 'DNI',
                'numero_documento'   => $_POST['numero_documento'] ?? '',
                'fecha_nacimiento'   => $_POST['fecha_nacimiento'] ?? null,
                'sexo'               => $_POST['sexo'] ?? null,
                'telefono'           => $_POST['telefono'] ?? null,
                'email'              => $_POST['email'] ?? null,
                'direccion'          => $_POST['direccion'] ?? null,
                'alergias'           => $_POST['alergias'] ?? null,
                'observaciones_medicas' => $_POST['observaciones_medicas'] ?? null,
            ];
            $this->model->update($data);

            // Guardar medidas si se enviaron
            if (!empty($_POST['medida_id']) || !empty($_POST['od_esfera'])) {
                $medida = [
                    'id' => $_POST['medida_id'] ?? null,
                    'paciente_id' => $_POST['id'],
                    'fecha_medicion' => $_POST['fecha_medicion'] ?? date('Y-m-d'),
                    'tipo' => $_POST['tipo_medida'] ?? 'Lejos',
                    'od_esfera' => $_POST['od_esfera'] ?: null,
                    'od_cilindro' => $_POST['od_cilindro'] ?: null,
                    'od_eje' => $_POST['od_eje'] ?: null,
                    'od_adicion' => $_POST['od_adicion'] ?: null,
                    'oi_esfera' => $_POST['oi_esfera'] ?: null,
                    'oi_cilindro' => $_POST['oi_cilindro'] ?: null,
                    'oi_eje' => $_POST['oi_eje'] ?: null,
                    'oi_adicion' => $_POST['oi_adicion'] ?: null,
                    'distancia_interpupilar' => $_POST['distancia_interpupilar'] ?: null,
                    'altura' => $_POST['altura'] ?: null,
                    'usuario_id' => $_SESSION['usuario_id'],
                    'notas' => $_POST['medida_notas'] ?? null,
                ];
                $this->model->guardarMedida($medida);
            }

            header("Location: index.php?page=pacientes&msg=actualizado");
            exit();
        }
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=pacientes&msg=eliminado");
        exit();
    }

    public function detalle() {
        $id = (int) ($_GET['id'] ?? 0);
        $paciente = $this->model->getById($id);
        if (!$paciente) { header("Location: index.php?page=pacientes"); exit(); }
        $medidas = $this->model->medidasByPaciente($id);
        $productos = $this->model->productosComprados($id);
        $ventas = $this->model->ventasProductos($id);
        require_once __DIR__ . '/../views/pacientes/detalle.php';
    }

    public function medida_ajax() {
        $id = (int) ($_GET['id'] ?? 0);
        $med = $this->model->ultimaMedida($id);
        header('Content-Type: application/json');
        echo json_encode($med ?: []);
    }
}
