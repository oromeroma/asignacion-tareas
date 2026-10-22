<?php

require_once __DIR__ . '/../models/Tarea.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Area.php';
require_once __DIR__ . '/../models/Historial.php';
require_once __DIR__ . '/../models/Seguridad.php';
require_once __DIR__ . '/../models/Archivo.php';
require_once __DIR__ . '/../models/TareaRequisito.php';
require_once __DIR__ . '/../models/TareaEliminada.php';

class TareaController {
    private $tareaModel;
    private $usuarioModel;
    private $areaModel;
    private $historialModel;
    private $archivoModel;
    private $tareaRequisitoModel;
    private $tareaEliminadaModel;
    private $conexion;

    public function __construct() {
        $this->tareaModel = new Tarea();
        $this->usuarioModel = new Usuario();
        $this->areaModel = new Area();
        $this->historialModel = new Historial();
        $this->archivoModel = new Archivo();
        $this->tareaRequisitoModel = new TareaRequisito();
        $this->tareaEliminadaModel = new TareaEliminada();
        $this->conexion = Conexion::getInstancia();
        Seguridad::iniciarSesion();
        $this->validarSesion();
    }

    private function validarSesion() {
        if (!isset($_SESSION['usuario_id'])) {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
    }

    private function guardarArchivosAdjuntos(int $tareaId, array $archivos): void {
        if (empty($archivos['name'])) {
            return;
        }

        $items = [];
        if (!is_array($archivos['name'])) {
            $items[] = [
                'name' => (string) $archivos['name'],
                'tmp_name' => (string) ($archivos['tmp_name'] ?? ''),
                'error' => (int) ($archivos['error'] ?? UPLOAD_ERR_NO_FILE),
            ];
        } else {
            foreach ($archivos['name'] as $indice => $nombre) {
                if ((string) $nombre === '') {
                    continue;
                }
                $items[] = [
                    'name' => (string) $nombre,
                    'tmp_name' => (string) ($archivos['tmp_name'][$indice] ?? ''),
                    'error' => (int) ($archivos['error'][$indice] ?? UPLOAD_ERR_NO_FILE),
                ];
            }
        }

        if ($items === []) {
            return;
        }

        foreach ($items as $archivo) {
            $nombreOriginal = trim((string) $archivo['name']);
            $tmpName = (string) $archivo['tmp_name'];
            $error = (int) $archivo['error'];

            if ($nombreOriginal === '' || $error !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Se produjo un error al cargar el archivo: ' . $nombreOriginal);
            }

            $almacenado = Archivo::almacenarArchivoFisico($tmpName, $nombreOriginal);

            $archivoId = $this->archivoModel->crear(
                $tareaId,
                $_SESSION['usuario_id'],
                $nombreOriginal,
                $almacenado['nombre_guardado'],
                $almacenado['ruta'],
                $almacenado['extension'],
                $almacenado['mime_type'],
                $almacenado['tamano'],
                null
            );
            if (!$archivoId) {
                throw new RuntimeException('No se pudo registrar el archivo: ' . $nombreOriginal);
            }

            $this->historialModel->registrar(
                $tareaId,
                $_SESSION['usuario_id'],
                'archivo_subido',
                'Archivo adjuntado: ' . $nombreOriginal,
                (int) $archivoId,
                $nombreOriginal
            );
        }
    }

    public function panelGerente() {
        if ($_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
        $tareas = $this->tareaModel->obtenerTareas();
        $usuarios = $this->usuarioModel->obtenerAsignables();
        $areas = $this->areaModel->obtenerTodas();
        require __DIR__ . '/../views/gerente/dashboard.php';
    }

    public function panelEmpleado() {
        if ($_SESSION['usuario_rol'] !== 'empleado') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
        $usuario_id = $_SESSION['usuario_id'];
        $tareas = $this->tareaModel->obtenerTareas($usuario_id);
        require __DIR__ . '/../views/empleado/dashboard.php';
    }

    public function empleadosPorArea() {
        if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'gerente') {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['error' => 'No autorizado']);
            exit;
        }

        $areaParam = $_GET['area_id'] ?? $_GET['id_area'] ?? $_GET['nombre_area'] ?? $_GET['area'] ?? null;
        if ($areaParam === null || trim((string) $areaParam) === '' || $areaParam === '0') {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([]);
            exit;
        }

        $empleados = $this->usuarioModel->obtenerAsignablesPorArea($areaParam);
        $resultado = [];
        foreach ($empleados as $emp) {
            $resultado[] = [
                'id' => (int) $emp['id'],
                'nombre' => $emp['nombre'],
                'rol' => $emp['rol'],
                'area_id' => (int) $emp['area_id'],
                'area' => $emp['area'] ?? ''
            ];
        }

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function crearTarea() {
        if ($_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
        $usuarios = $this->usuarioModel->obtenerAsignables();
        $areas = $this->areaModel->obtenerTodas();
        require __DIR__ . '/../views/gerente/crear_tarea.php';
    }

    public function guardarTarea() {
        if (Seguridad::metodoSolicitud() === 'POST' && $_SESSION['usuario_rol'] === 'gerente') {
            Seguridad::validarCSRF();
            $titulo = trim((string) ($_POST['titulo'] ?? ''));
            $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
            $estado = 'pendiente';
            $progreso = 0;
            $fecha_entrega = $_POST['fecha_entrega'] ?? '';
            $hora_entrega = trim((string) ($_POST['hora_entrega'] ?? ''));
            if (preg_match('/^\d{2}:\d{2}$/', $hora_entrega) === 1) {
                $hora_entrega .= ':00';
            }
            $usuario_id = $_POST['usuario_id'] ?? null;
            $area_id = !empty($_POST['area_id']) ? $_POST['area_id'] : null;
            $creador_id = $_SESSION['usuario_id'];
            $requisitos = TareaRequisito::normalizarLista((string) ($_POST['requisitos_archivos'] ?? ''));

            $usuarioValido = Seguridad::enteroPositivo($usuario_id) ? $this->usuarioModel->obtenerAsignablePorId($usuario_id) : null;

            if (!$titulo || !$descripcion || !$fecha_entrega || !$hora_entrega || !$usuario_id || !$area_id
                || strlen($titulo) > 150 || !Seguridad::enteroPositivo($usuario_id)
                || !Seguridad::enteroPositivo($area_id) || !Seguridad::fechaHoraEntregaValida($fecha_entrega, $hora_entrega)
                || !$usuarioValido
                || (int) $usuarioValido['area_id'] !== (int) $area_id
                || !$this->areaModel->obtenerPorId($area_id)) {
                $error = !Seguridad::fechaHoraEntregaValida($fecha_entrega, $hora_entrega)
                    ? "La fecha y hora de entrega no pueden ser anteriores al momento actual."
                    : ($usuarioValido && (int) $usuarioValido['area_id'] !== (int) $area_id
                        ? "El empleado seleccionado no pertenece al área asignada."
                        : "Todos los campos son obligatorios.");
                $usuarios = $this->usuarioModel->obtenerAsignables();
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/crear_tarea.php';
                exit;
            }

            $fechaHoraEntrega = $fecha_entrega . ' ' . $hora_entrega;

            try {
                $this->conexion->iniciarTransaccion();
                $creado = $this->tareaModel->crear($titulo, $descripcion, $estado, $progreso, $fechaHoraEntrega, $usuario_id, $area_id);
                if (!$creado) {
                    throw new RuntimeException('No se pudo crear la tarea.');
                }
                $tarea_id = (int) $this->tareaModel->getLastInsertId();
                $this->tareaRequisitoModel->reemplazarPorTarea($tarea_id, $requisitos);
                $archivosSubidos = $_FILES['archivos'] ?? [];
                if (!empty($archivosSubidos['name'])) {
                    $this->guardarArchivosAdjuntos($tarea_id, $archivosSubidos);
                }
                $estadoCalculado = $this->tareaModel->actualizarProgresoYEstado($tarea_id);
                $this->historialModel->registrar(
                    $tarea_id,
                    $creador_id,
                    'tarea_creada',
                    "Tarea creada y asignada al usuario ID $usuario_id. Requisitos: " . ($requisitos ? count($requisitos) : 0) . ". Progreso inicial: {$estadoCalculado['progreso']}%. Estado: {$estadoCalculado['estado']}."
                );
                $this->conexion->confirmarTransaccion();
                header("Location: index.php?controlador=Tarea&accion=panelGerente&success=Tarea creada correctamente");
                exit;
            } catch (Throwable $e) {
                $this->cancelarTransaccion();
                $contextoError = [
                    'tipo' => get_class($e),
                    'codigo' => $e->getCode(),
                    'mensaje' => $e->getMessage(),
                    'archivo' => $e->getFile(),
                    'linea' => $e->getLine(),
                ];
                if ($e instanceof PDOException && isset($e->errorInfo)) {
                    $contextoError['error_sql'] = $e->errorInfo;
                }
                error_log('Error al crear tarea e historial: ' . json_encode($contextoError, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                $error = "Error al crear la tarea.";
                $usuarios = $this->usuarioModel->obtenerAsignables();
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/crear_tarea.php';
                exit;
            }
        } else {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
    }

    public function editarTarea() {
        if ($_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }

        $id = $_GET['id'] ?? null;
        if (!Seguridad::enteroPositivo($id)) {
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=ID de tarea no proporcionado.");
            exit;
        }

        $tarea = $this->tareaModel->obtenerPorId($id);
        if (!$tarea) {
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=Tarea no encontrada.");
            exit;
        }

        $usuarios = $this->usuarioModel->obtenerAsignables();
        $areas = $this->areaModel->obtenerTodas();
        $requisitosActuales = $this->tareaRequisitoModel->obtenerPorTarea((int) $id);
        $archivosActuales = $this->archivoModel->obtenerPorTarea((int) $id);

        require __DIR__ . '/../views/gerente/editar_tarea.php';
    }

    public function guardarEdicionGerente() {
        if (Seguridad::metodoSolicitud() !== 'POST' || $_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }

        Seguridad::validarCSRF();

        $id = $_POST['id'] ?? null;
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $fecha_entrega = $_POST['fecha_entrega'] ?? '';
        $hora_entrega = trim((string) ($_POST['hora_entrega'] ?? ''));
        if (preg_match('/^\d{2}:\d{2}$/', $hora_entrega) === 1) {
            $hora_entrega .= ':00';
        }
        $usuario_id = $_POST['usuario_id'] ?? null;
        $area_id = !empty($_POST['area_id']) ? $_POST['area_id'] : null;
        $requisitos = TareaRequisito::normalizarLista((string) ($_POST['requisitos_archivos'] ?? ''));

        $usuarioValido = Seguridad::enteroPositivo($usuario_id) ? $this->usuarioModel->obtenerAsignablePorId($usuario_id) : null;

        if (!Seguridad::enteroPositivo($id) || !$titulo || !$descripcion || !$fecha_entrega || !$hora_entrega || !$usuario_id || !$area_id
            || strlen($titulo) > 150 || !Seguridad::enteroPositivo($usuario_id)
            || !Seguridad::enteroPositivo($area_id) || !Seguridad::fechaHoraEntregaValida($fecha_entrega, $hora_entrega)
            || !$usuarioValido
            || (int) $usuarioValido['area_id'] !== (int) $area_id
            || !$this->areaModel->obtenerPorId($area_id)) {
            $error = !Seguridad::fechaHoraEntregaValida($fecha_entrega, $hora_entrega)
                ? "La fecha y hora de entrega no pueden ser anteriores al momento actual."
                : ($usuarioValido && (int) $usuarioValido['area_id'] !== (int) $area_id
                    ? "El empleado seleccionado no pertenece al área asignada."
                    : "Todos los campos son obligatorios.");
            $tarea = $this->tareaModel->obtenerPorId($id);
            $usuarios = $this->usuarioModel->obtenerAsignables();
            $areas = $this->areaModel->obtenerTodas();
            $requisitosActuales = $this->tareaRequisitoModel->obtenerPorTarea((int) $id);
            $archivosActuales = $this->archivoModel->obtenerPorTarea((int) $id);
            require __DIR__ . '/../views/gerente/editar_tarea.php';
            exit;
        }

        $fechaHoraEntrega = $fecha_entrega . ' ' . $hora_entrega;

        $tareaActual = $this->tareaModel->obtenerPorId($id);
        if (!$tareaActual) {
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=Tarea no encontrada.");
            exit;
        }
        $estado = $tareaActual['estado'];
        $progreso = $tareaActual['progreso'];

        try {
            $this->conexion->iniciarTransaccion();
            $actualizado = $this->tareaModel->actualizar($id, $titulo, $descripcion, $estado, $progreso, $fechaHoraEntrega, $usuario_id, $area_id);
            if (!$actualizado) {
                throw new RuntimeException('No se pudo actualizar la tarea.');
            }

            $this->tareaRequisitoModel->reemplazarPorTarea((int) $id, $requisitos);
            $archivosSubidos = $_FILES['archivos'] ?? [];
            if (!empty($archivosSubidos['name'])) {
                $this->guardarArchivosAdjuntos((int) $id, $archivosSubidos);
            }
            $estadoCalculado = $this->tareaModel->actualizarProgresoYEstado((int) $id);
            $this->historialModel->registrar(
                $id,
                $_SESSION['usuario_id'],
                'tarea_modificada',
                "Tarea modificada por el gerente. Requisitos: " . ($requisitos ? count($requisitos) : 0) . ". Progreso recalculado: {$estadoCalculado['progreso']}%. Estado: {$estadoCalculado['estado']}."
            );
            $this->conexion->confirmarTransaccion();
            header("Location: index.php?controlador=Tarea&accion=panelGerente&success=Tarea actualizada correctamente.");
        } catch (Throwable $e) {
            $this->cancelarTransaccion();
            error_log('Error al editar tarea e historial: ' . $e->getMessage());
            $error = "Error al actualizar la tarea.";
            $tarea = (array) $_POST;
            $usuarios = $this->usuarioModel->obtenerAsignables();
            $areas = $this->areaModel->obtenerTodas();
            $requisitosActuales = $this->tareaRequisitoModel->obtenerPorTarea((int) $id);
            $archivosActuales = $this->archivoModel->obtenerPorTarea((int) $id);
            require __DIR__ . '/../views/gerente/editar_tarea.php';
        }
        exit;
    }

    public function eliminarTarea() {
        if ($_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }

        if (Seguridad::metodoSolicitud() !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Método no permitido.');
        }
        Seguridad::validarCSRF();

        $id = $_POST['id'] ?? null;
        $opcionArchivos = $_POST['eliminar_archivos'] ?? 'conservar';
        if (!Seguridad::enteroPositivo($id)) {
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=ID de tarea no proporcionado.");
            exit;
        }

        $tarea = $this->tareaModel->obtenerPorId($id);
        if (!$tarea) {
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=Tarea no encontrada.");
            exit;
        }

        try {
            $this->conexion->iniciarTransaccion();
            $snapshotId = $this->guardarTareaEliminada($tarea, $_SESSION['usuario_id']);
            $archivos = $this->archivoModel->obtenerPorTarea($id);
            foreach ($archivos as $archivo) {
                if ($opcionArchivos === 'eliminar') {
                    $this->archivoModel->eliminarPorId((int) $archivo['id']);
                    $rutaArchivo = $archivo['ruta'];
                    if (is_file($rutaArchivo)) {
                        unlink($rutaArchivo);
                    }
                } else {
                    $this->guardarArchivoEliminado($snapshotId, $archivo);
                }
            }
            $this->historialModel->registrar($id, $_SESSION['usuario_id'], 'tarea_eliminada', "Tarea eliminada. Opción de archivos: $opcionArchivos.");
            if (!$this->tareaModel->eliminar($id)) {
                throw new RuntimeException('No se pudo eliminar la tarea.');
            }
            $this->conexion->confirmarTransaccion();
            header("Location: index.php?controlador=Tarea&accion=panelGerente&success=Tarea eliminada correctamente.");
        } catch (Throwable $e) {
            $this->cancelarTransaccion();
            error_log('Error al eliminar tarea e historial: ' . $e->getMessage());
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=No se pudo eliminar la tarea.");
        }
        exit;
    }

    public function tareasEliminadas() {
        if ($_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $porPagina = 15;
        $total = $this->tareaEliminadaModel->contarTodas();
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        if ($pagina > $totalPaginas) {
            $pagina = $totalPaginas;
        }
        $offset = ($pagina - 1) * $porPagina;
        $tareasEliminadas = $this->tareaEliminadaModel->obtenerTodas($porPagina, $offset);
        require __DIR__ . '/../views/gerente/tareas_eliminadas.php';
    }

    public function verTareaEliminada() {
        if ($_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
        $id = $_GET['id'] ?? null;
        if (!Seguridad::enteroPositivo($id)) {
            header("Location: index.php?controlador=Tarea&accion=tareasEliminadas");
            exit;
        }
        $tarea = $this->tareaEliminadaModel->obtenerPorId($id);
        if (!$tarea) {
            header("Location: index.php?controlador=Tarea&accion=tareasEliminadas&error=Tarea eliminada no encontrada.");
            exit;
        }
        $archivos = $this->tareaEliminadaModel->obtenerArchivosPorTareaEliminada($id);
        require __DIR__ . '/../views/gerente/tarea_eliminada.php';
    }

    public function verHistorial() {
        if ($_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
        $historial = $this->historialModel->verHistorial();
        require __DIR__ . '/../views/gerente/historial.php';
    }

    private function guardarTareaEliminada($tarea, $usuario_id) {
        $empleadoAsignado = $this->usuarioModel->obtenerPorId($tarea['usuario_id']);
        $gerenteEliminador = $this->usuarioModel->obtenerPorId($usuario_id);
        $area = $this->areaModel->obtenerPorId($tarea['area_id']);

        return $this->tareaEliminadaModel->crearSnapshot(
            $tarea,
            (int) $usuario_id,
            $empleadoAsignado['nombre'] ?? 'Usuario no encontrado',
            $gerenteEliminador['nombre'] ?? 'Gerente',
            $area['nombre'] ?? 'Sin área'
        );
    }

    private function guardarArchivoEliminado($tareaEliminadaId, $archivo) {
        $usuario = $this->usuarioModel->obtenerPorId($archivo['usuario_id']);
        return $this->tareaEliminadaModel->crearArchivoSnapshot(
            (int) $tareaEliminadaId,
            $archivo,
            $usuario['nombre'] ?? 'Usuario no encontrado'
        );
    }

    private function cancelarTransaccion() {
        $this->conexion->cancelarTransaccion();
    }
}

?>