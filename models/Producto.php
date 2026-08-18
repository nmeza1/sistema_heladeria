<?php
class Producto {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query(
            "SELECT p.*, c.NombreCategoria as categoria_nombre, s.NombreSocio as socio_nombre
             FROM Productos p
             LEFT JOIN Categorias c ON p.ID_Categoria = c.ID_Categoria
             LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
             WHERE p.Activo = 1 ORDER BY s.NombreSocio, p.Nombre"
        )->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.NombreCategoria as categoria_nombre, s.NombreSocio as socio_nombre
             FROM Productos p
             LEFT JOIN Categorias c ON p.ID_Categoria = c.ID_Categoria
             LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
             WHERE p.ID_Producto = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO Productos (Nombre, Precio, PrecioCosto, ID_Categoria, ID_Socio, ControlaStock, StockActual, Imagen, Activo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['nombre'],
            $data['precio'],
            $data['precio_costo'] ?? 0,
            $data['id_categoria'] ?? null,
            $data['id_socio'] ?? 1,
            $data['controla_stock'] ?? 0,
            $data['stock_actual'] ?? 0,
            $data['imagen'] ?? null,
        ]);
        return $this->pdo->lastInsertId();
    }

    public function update($id, $data) {
        $sql = "UPDATE Productos SET Nombre=?, Precio=?, PrecioCosto=?, ID_Categoria=?, ID_Socio=?,
                ControlaStock=?, StockActual=?, Imagen=?, Activo=? WHERE ID_Producto=?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['nombre'],
            $data['precio'],
            $data['precio_costo'] ?? 0,
            $data['id_categoria'] ?? null,
            $data['id_socio'] ?? 1,
            $data['controla_stock'] ?? 0,
            $data['stock_actual'] ?? 0,
            $data['imagen'] ?? null,
            $data['activo'] ?? 1,
            $id
        ]);
    }

    public function delete($id) {
        $this->pdo->prepare("UPDATE Productos SET Activo = 0 WHERE ID_Producto = ?")->execute([$id]);
    }

    public function updateStock($id, $cantidad) {
        $this->pdo->prepare("UPDATE Productos SET StockActual = StockActual + ? WHERE ID_Producto = ?")
            ->execute([$cantidad, $id]);
    }

    public function getLowStock() {
        return $this->pdo->query(
            "SELECT p.*, c.NombreCategoria as categoria_nombre, s.NombreSocio as socio_nombre
             FROM Productos p
             LEFT JOIN Categorias c ON p.ID_Categoria = c.ID_Categoria
             LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
             WHERE p.ControlaStock = 1 AND p.StockActual <= 10 AND p.Activo = 1
             ORDER BY p.StockActual ASC"
        )->fetchAll();
    }

    public function search($term) {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.NombreCategoria as categoria_nombre, s.NombreSocio as socio_nombre
             FROM Productos p
             LEFT JOIN Categorias c ON p.ID_Categoria = c.ID_Categoria
             LEFT JOIN Socios s ON p.ID_Socio = s.ID_Socio
             WHERE (p.Nombre LIKE ?) AND p.Activo = 1
             ORDER BY p.Nombre LIMIT 50"
        );
        $stmt->execute(["%$term%"]);
        return $stmt->fetchAll();
    }

    public static function uploadImage($file) {
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) return null;

        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($file['type'], $allowed)) return null;

        $maxSize = 5 * 1024 * 1024;
        if ($file['size'] > $maxSize) return null;

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $name = 'prod_' . time() . '_' . mt_rand(1000, 9999) . '.' . strtolower($ext);
        $dir = __DIR__ . '/../uploads/productos';

        if (!is_dir($dir)) mkdir($dir, 0755, true);

        if (move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            return 'uploads/productos/' . $name;
        }
        return null;
    }

    public static function deleteImage($path) {
        if (!$path) return;
        $full = __DIR__ . '/../' . $path;
        if (file_exists($full)) @unlink($full);
    }
}
