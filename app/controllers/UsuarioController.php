<?php

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Area.php';
require_once __DIR__ . '/../models/Historial.php';
require_once __DIR__ . '/../models/Seguridad.php';

class UsuarioController {
    private $usuarioModel;
    private $areaModel;
    private $historialModel;
    private $conexion;

    public function __construct() {
        $this->usuarioModel = new Usuario();
        $this->areaModel = new Area();
        $this->historialModel = new Historial();
        $this->conexion = Conexion::getInstancia();
        Seguridad::iniciarSesion();
        $this->validarSesion();
    }

    // Validar si la sesión está activa
    private function validarSesion() {
        if (!isset($_SESSION['usuario_id'])) {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }

        // Solo el gerente puede gestionar usuarios
        if ($_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
    }

    // Listar todos los usuarios con paginación
    public function listarUsuarios() {
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $porPagina = 15;
        $total = $this->usuarioModel->contarTodos();
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        if ($pagina > $totalPaginas) {
            $pagina = $totalPaginas;
        }
        $offset = ($pagina - 1) * $porPagina;
        $usuarios = $this->usuarioModel->obtenerTodos($porPagina, $offset);
        require __DIR__ . '/../views/gerente/usuarios_listar.php';
    }

    // Mostrar formulario para agregar usuario
    public function crearUsuario() {
        $areas = $this->areaModel->obtenerTodas();
        require __DIR__ . '/../views/gerente/crear_usuario.php';
    }

    // Guardar nuevo usuario
    public function guardarUsuario() {
        if (Seguridad::metodoSolicitud() === 'POST') {
            Seguridad::validarCSRF();
            $nombre = trim($_POST['nombre'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $rol = $_POST['rol'] ?? '';
            $area_id = !empty($_POST['area_id']) ? $_POST['area_id'] : null;

            if (!$nombre || !$email || !$password || !$rol || strlen($nombre) > 100
                || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100
                || strlen($password) < 8 || !in_array($rol, ['gerente', 'empleado'], true)
                || ($area_id !== null && (!Seguridad::enteroPositivo($area_id)
                    || !$this->areaModel->obtenerPorId($area_id)))) {
                $error = "Completar todos los campos";
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/crear_usuario.php';
                exit;
            }

            if ($this->usuarioModel->existeEmail($email)) {
                $error = "Ya existe un usuario registrado con ese correo electrónico.";
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/crear_usuario.php';
                exit;
            }

            try {
                $this->conexion->iniciarTransaccion();
                $exito = $this->usuarioModel->crear($nombre, $email, $password, $rol, $area_id);
                if (!$exito) {
                    throw new RuntimeException('No se pudo crear el usuario.');
                }
                $this->historialModel->registrar(null, $_SESSION['usuario_id'], 'usuario_creado', "Usuario '$nombre' creado con rol '$rol'.");
                $this->conexion->confirmarTransaccion();
                header("Location: index.php?controlador=Usuario&accion=listarUsuarios&success=Usuario creado");
                exit;
            } catch (Throwable $e) {
                $this->cancelarTransaccion();
                error_log('Error al crear usuario e historial: ' . $e->getMessage());
                $error = "No se pudo crear el usuario.";
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/crear_usuario.php';
                exit;
            }
        }
    }

    // Mostrar formulario para editar usuario
    public function editarUsuario() {
        $id = $_GET['id'] ?? null;
        if (!Seguridad::enteroPositivo($id)) {
            header("Location: index.php?controlador=Usuario&accion=listarUsuarios");
            exit;
        }
        $usuario = $this->usuarioModel->obtenerPorId($id);
        if (!$usuario) {
            header("Location: index.php?controlador=Usuario&accion=listarUsuarios");
            exit;
        }
        $areas = $this->areaModel->obtenerTodas();
        require __DIR__ . '/../views/gerente/editar_usuario.php';
    }

    // Guardar cambios de usuario
    public function actualizarUsuario() {
        if (Seguridad::metodoSolicitud() === 'POST') {
            Seguridad::validarCSRF();
            $id = $_POST['id'] ?? null;
            $nombre = trim($_POST['nombre'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? null;
            $rol = $_POST['rol'] ?? '';
            $area_id = !empty($_POST['area_id']) ? $_POST['area_id'] : null;

            $usuarioActual = $this->usuarioModel->obtenerPorId($id);
            if (!$usuarioActual) {
                header("Location: index.php?controlador=Usuario&accion=listarUsuarios&error=Usuario no encontrado.");
                exit;
            }

            if ((int) $usuarioActual['id'] === (int) $_SESSION['usuario_id'] && $rol !== 'gerente') {
                header("Location: index.php?controlador=Usuario&accion=listarUsuarios&error=No puedes cambiar tu propio rol; el gerente debe seguir siendo gerente.");
                exit;
            }

            if (!Seguridad::enteroPositivo($id) || !$nombre || !$email || strlen($nombre) > 100
                || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100
                || ($password !== null && $password !== '' && strlen($password) < 8)
                || !in_array($rol, ['gerente', 'empleado'], true)
                || ($area_id !== null && (!Seguridad::enteroPositivo($area_id)
                    || !$this->areaModel->obtenerPorId($area_id)))) {
                $error = "Los datos proporcionados no son válidos.";
                $usuario = $usuarioActual;
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/editar_usuario.php';
                exit;
            }

            if (strtolower(trim($usuarioActual['email'])) !== strtolower(trim($email))
                && $this->usuarioModel->existeEmail($email)) {
                $error = "Ya existe otro usuario registrado con ese correo electrónico.";
                $usuario = $usuarioActual;
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/editar_usuario.php';
                exit;
            }

            try {
                $this->conexion->iniciarTransaccion();
                $exito = $this->usuarioModel->actualizar($id, $nombre, $email, $password,
                $rol, $area_id);
                if (!$exito) {
                    throw new RuntimeException('No se pudo actualizar el usuario.');
                }
                // Registrar en el historial
                $this->historialModel->registrar(null, $_SESSION['usuario_id'], 'usuario_editado', "Usuario '$nombre' actualizado.");
                $this->conexion->confirmarTransaccion();
                header("Location: index.php?controlador=Usuario&accion=listarUsuarios&success=Usuario actualizado");
                exit;
            } catch (Throwable $e) {
                $this->cancelarTransaccion();
                error_log('Error al actualizar usuario e historial: ' . $e->getMessage());
                $error = "Error al actualizar el usuario";
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/editar_usuario.php';
                exit;
            }
        }
    }

    // Eliminar un usuario
    public function eliminarUsuario() {
        if (Seguridad::metodoSolicitud() !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Método no permitido.');
        }
        Seguridad::validarCSRF();
        $id = $_POST['id'] ?? null;

        if (!Seguridad::enteroPositivo($id)) {
            header("Location: index.php?controlador=Usuario&accion=listarUsuarios");
            exit;
        }

        // Prevenir que un usuario se elimine a sí mismo
        if ($id == $_SESSION['usuario_id']) {
            header("Location: index.php?controlador=Usuario&accion=listarUsuarios&error=No puedes eliminar tu propio usuario.");
            exit;
        }

        // Obtener info del usuario para el historial ANTES de eliminarlo
        $usuario = $this->usuarioModel->obtenerPorId($id);
        if (!$usuario) {
            header("Location: index.php?controlador=Usuario&accion=listarUsuarios&error=Usuario no encontrado.");
            exit;
        }
        $nombreUsuario = $usuario['nombre'];

        try {
            $this->conexion->iniciarTransaccion();
            $this->historialModel->registrar(null, $_SESSION['usuario_id'], 'usuario_eliminado', "Usuario '$nombreUsuario' eliminado.");
            if (!$this->usuarioModel->eliminar($id)) {
                throw new RuntimeException('No se pudo eliminar el usuario.');
            }
            $this->conexion->confirmarTransaccion();
            header("Location: index.php?controlador=Usuario&accion=listarUsuarios&success=Usuario eliminado correctamente.");
        } catch (Throwable $e) {
            $this->cancelarTransaccion();
            error_log('Error al eliminar usuario e historial: ' . $e->getMessage());
            header("Location: index.php?controlador=Usuario&accion=listarUsuarios&error=No se pudo eliminar el usuario. Es posible que tenga tareas asignadas.");
        }
        exit;
    }

    private function cancelarTransaccion() {
        $this->conexion->cancelarTransaccion();
    }
}
?>