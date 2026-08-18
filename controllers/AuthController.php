<?php
require_once __DIR__ . '/../config/database.php';

class AuthController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function login() {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($username && $password) {
                $stmt = $this->pdo->prepare(
                    "SELECT id, nombre, username, password_hash, rol_id 
                     FROM usuarios 
                     WHERE (username = ? OR email = ?) AND activo = 1"
                );
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    $_SESSION['usuario_id'] = $user['id'];
                    $_SESSION['nombre']     = $user['nombre'];
                    $_SESSION['rol_id']     = $user['rol_id'];

                    // Auditoria
                    $log = $this->pdo->prepare(
                        "INSERT INTO audit_logs (usuario_id, accion, tabla_afectada, registro_id, ip) 
                         VALUES (?, 'LOGIN', 'usuarios', ?, ?)"
                    );
                    $log->execute([$user['id'], $user['id'], $_SERVER['REMOTE_ADDR']]);

                    require_once __DIR__ . '/../models/MenuItem.php';
                    $menuModel = new MenuItem($this->pdo);
                    $itemsVisibles = $menuModel->getVisible($user['rol_id']);
                    $destino = 'dashboard';
                    foreach ($itemsVisibles as $item) {
                        if (!$item['es_seccion'] && $item['ruta']) { $destino = $item['ruta']; break; }
                    }
                    header("Location: index.php?page=" . $destino);
                    exit();
                } else {
                    $error = "Usuario o contrasena incorrectos";
                }
            } else {
                $error = "Complete todos los campos";
            }
        }

        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function logout() {
        session_destroy();
        header("Location: index.php?page=login");
        exit();
    }
}
