<?php

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Seguridad.php';

class AuthController {

    public function login() {
        Seguridad::iniciarSesion();

        $error = '';

        if (Seguridad::metodoSolicitud() === 'POST') {
            Seguridad::validarCSRF();
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($email === '' || $password === '') {
                $error = "Credenciales incorrectas.";
                require __DIR__ . '/../views/auth/login.php';
                return;
            }

            $usuarioModel = new Usuario();
            $usuario = $usuarioModel->obtenerPorEmail($email);

            if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
                $error = 'Credenciales inválidas.';
                require __DIR__ . '/../views/auth/login.php';
                return;
            }

            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_rol'] = $usuario['rol'];
            $_SESSION['usuario_area_id'] = $usuario['area_id'];
            
            if ($usuario['rol'] === 'gerente') {
                header("Location: index.php?controlador=Tarea&accion=panelGerente");
            } else {
                header("Location: index.php?controlador=Tarea&accion=panelEmpleado");
            }
            exit;
        }

        require __DIR__ . '/../views/auth/login.php';
    }

    public function logout() {
        Seguridad::iniciarSesion();

        if (Seguridad::metodoSolicitud() !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Método no permitido.');
        }

        Seguridad::validarCSRF();

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]);
        }

        session_destroy();

        header('Location: index.php?controlador=Auth&accion=login');
    }
}

?>