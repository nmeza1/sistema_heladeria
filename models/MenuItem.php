<?php
class MenuItem {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query("SELECT * FROM menu_items ORDER BY orden ASC")->fetchAll();
    }

    public function getVisible($rol_id = null) {
        $items = $this->pdo->query("SELECT * FROM menu_items WHERE visible = 1 ORDER BY orden ASC")->fetchAll();
        if (!$rol_id) return $items;
        return array_filter($items, function ($item) use ($rol_id) {
            if ($item['es_seccion']) return true;
            if ($item['roles_permitidos'] === null || $item['roles_permitidos'] === '') return true;
            $roles = json_decode($item['roles_permitidos'], true);
            return is_array($roles) && count($roles) > 0 && in_array((string)$rol_id, $roles, true);
        });
    }

    public function updateVisibility($id, $visible) {
        $stmt = $this->pdo->prepare("UPDATE menu_items SET visible = ? WHERE id = ?");
        return $stmt->execute([$visible, $id]);
    }

    public function setRolesPermitidos($menu_item_id, $roles_ids) {
        $json = json_encode(array_values($roles_ids));
        $stmt = $this->pdo->prepare("UPDATE menu_items SET roles_permitidos = ? WHERE id = ?");
        return $stmt->execute([$json, $menu_item_id]);
    }

    public function getAllowedRoleIds($menu_item_id) {
        $stmt = $this->pdo->prepare("SELECT roles_permitidos FROM menu_items WHERE id = ?");
        $stmt->execute([$menu_item_id]);
        $row = $stmt->fetch();
        if (!$row || empty($row['roles_permitidos'])) return [];
        return json_decode($row['roles_permitidos'], true) ?: [];
    }
}
