<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Rol.php';
require_once __DIR__ . '/../models/MenuItem.php';

class RolesController {
    private $pdo;
    private $model;

    public function __construct($pdo) {
        $this->pdo   = $pdo;
        $this->model = new Rol($this->pdo);
    }

    public function index() {
        $roles = $this->model->getAll();
        $menuModel = new MenuItem($this->pdo);
        $menuItems = $menuModel->getAll();
        require_once __DIR__ . '/../views/roles/index.php';
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=roles");
            exit();
        }
        $data = [
            'nombre'      => $_POST['nombre'] ?? '',
            'descripcion' => $_POST['descripcion'] ?? null,
        ];
        $this->model->create($data);
        header("Location: index.php?page=roles&msg=creado");
        exit();
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=roles");
            exit();
        }
        $data = [
            'id'          => $_POST['id'],
            'nombre'      => $_POST['nombre'] ?? '',
            'descripcion' => $_POST['descripcion'] ?? null,
        ];
        $this->model->update($data);

        $rol_id = $_POST['id'];
        $menuModel = new MenuItem($this->pdo);
        $menuItems = $menuModel->getAll();
        foreach ($menuItems as $item) {
            if ($item['es_seccion']) continue;
            $key = 'menu_item_' . $item['id'];
            $checked = isset($_POST[$key]);
            $allowed = $menuModel->getAllowedRoleIds($item['id']);
            if ($checked) {
                if (!in_array((string)$rol_id, $allowed, true)) {
                    $allowed[] = (string)$rol_id;
                }
            } else {
                $allowed = array_values(array_filter($allowed, function($rid) use ($rol_id) {
                    return $rid !== (string)$rol_id;
                }));
            }
            $menuModel->setRolesPermitidos($item['id'], $allowed);
        }

        header("Location: index.php?page=roles&msg=actualizado");
        exit();
    }

    public function menu() {
        $roles = $this->model->getAll();
        $menuModel = new MenuItem($this->pdo);
        $menuItems = $menuModel->getAll();
        $selectedRoleId = $_GET['rol_id'] ?? null;
        $allowedItems = [];
        if ($selectedRoleId) {
            foreach ($menuItems as $mi) {
                if ($mi['es_seccion']) continue;
                if ($mi['roles_permitidos'] === null || $mi['roles_permitidos'] === '') {
                    $allowedItems[] = $mi['id'];
                } else {
                    $rp = json_decode($mi['roles_permitidos'], true);
                    if (is_array($rp) && in_array((string)$selectedRoleId, $rp)) {
                        $allowedItems[] = $mi['id'];
                    }
                }
            }
        }
        $selectedRoleName = '';
        foreach ($roles as $r) {
            if ($r['id'] == $selectedRoleId) {
                $selectedRoleName = $r['nombre'];
                break;
            }
        }
        require_once __DIR__ . '/../views/roles/menu.php';
    }

    public function guardar_menu() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?page=roles.menu");
            exit();
        }
        $rol_id = $_POST['rol_id'] ?? null;
        if (!$rol_id) {
            header("Location: index.php?page=roles.menu");
            exit();
        }
        $menuModel = new MenuItem($this->pdo);
        $menuItems = $menuModel->getAll();
        foreach ($menuItems as $item) {
            if ($item['es_seccion']) continue;
            $key = 'menu_item_' . $item['id'];
            $checked = isset($_POST[$key]);
            $allowed = $menuModel->getAllowedRoleIds($item['id']);
            if ($checked) {
                if (!in_array((string)$rol_id, $allowed, true)) {
                    $allowed[] = (string)$rol_id;
                }
            } else {
                $allowed = array_values(array_filter($allowed, function($rid) use ($rol_id) {
                    return $rid !== (string)$rol_id;
                }));
            }
            $menuModel->setRolesPermitidos($item['id'], $allowed);
        }
        header("Location: index.php?page=roles.menu&rol_id=" . $rol_id . "&msg=guardado");
        exit();
    }

    public function eliminar() {
        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if ($id) {
            $this->model->delete($id);
        }
        header("Location: index.php?page=roles&msg=eliminado");
        exit();
    }
}
