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
        $rawInput = file_get_contents('php://input');
        if (!empty($rawInput) && empty($_POST)) {
            $jsonData = json_decode($rawInput, true);
            if (is_array($jsonData)) {
                $_POST = $jsonData;
            }
        }

        $esAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
            || (isset($_POST['ajax']) && (string)$_POST['ajax'] === '1');

        if (Seguridad::metodoSolicitud() === 'POST' && isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'gerente') {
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

                if ($esAjax) {
                    http_response_code(422);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'status' => 'error',
                        'message' => $error
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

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
                if ($esAjax) {
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Tarea creada exitosamente.',
                        'tarea_id' => $tarea_id,
                        'redirect' => 'index.php?controlador=Tarea&accion=panelGerente&success=' . urlencode('Tarea creada correctamente.')
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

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
                if ($e instanceof PDOException) {
                    $error = "Error en la base de datos al guardar la tarea: " . $e->getMessage();
                } elseif ($e instanceof RuntimeException) {
                    $error = "Error al procesar la tarea o sus archivos: " . $e->getMessage();
                } else {
                    $error = "Error al crear la tarea: " . $e->getMessage();
                }
                if ($esAjax) {
                    http_response_code(500);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'status' => 'error',
                        'message' => $error
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                $usuarios = $this->usuarioModel->obtenerAsignables();
                $areas = $this->areaModel->obtenerTodas();
                require __DIR__ . '/../views/gerente/crear_tarea.php';
                exit;
            }
        } else {
            if ($esAjax) {
                http_response_code(401);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Sesión expirada o no autorizada. Por favor inicia sesión nuevamente.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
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
        $esAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
            || (isset($_POST['ajax']) && (string)$_POST['ajax'] === '1');

        if (Seguridad::metodoSolicitud() !== 'POST' || empty($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'gerente') {
            if ($esAjax) {
                http_response_code(401);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'Sesión expirada o no autorizada.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }

        Seguridad::validarCSRF();

        $inputData = $_POST;
        if (empty($inputData) && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
            $jsonData = json_decode(file_get_contents('php://input'), true);
            if (is_array($jsonData)) {
                $inputData = $jsonData;
            }
        }

        $id = $inputData['id'] ?? null;
        if (!Seguridad::enteroPositivo($id)) {
            if ($esAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'ID de tarea no proporcionado o inválido.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=" . urlencode("ID de tarea no proporcionado."));
            exit;
        }

        $tareaActual = $this->tareaModel->obtenerPorId($id);
        if (!$tareaActual) {
            if ($esAjax) {
                http_response_code(404);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'Tarea no encontrada o eliminada.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=" . urlencode("Tarea no encontrada."));
            exit;
        }

        $titulo = trim((string) ($inputData['titulo'] ?? ''));
        $descripcion = trim((string) ($inputData['descripcion'] ?? ''));
        $fecha_entrega = trim((string) ($inputData['fecha_entrega'] ?? ''));
        $hora_entrega = trim((string) ($inputData['hora_entrega'] ?? ''));
        if (preg_match('/^\d{2}:\d{2}$/', $hora_entrega) === 1) {
            $hora_entrega .= ':00';
        }
        $usuario_id = $inputData['usuario_id'] ?? null;
        $area_id = !empty($inputData['area_id']) ? $inputData['area_id'] : null;
        $requisitosRaw = $inputData['requisitos_archivos'] ?? '';
        $requisitos = TareaRequisito::normalizarLista((string) $requisitosRaw);

        $usuarioValido = Seguridad::enteroPositivo($usuario_id) ? $this->usuarioModel->obtenerAsignablePorId($usuario_id) : null;
        $areaValida = Seguridad::enteroPositivo($area_id) ? $this->areaModel->obtenerPorId($area_id) : null;

        $fechaHoraEntrega = $fecha_entrega . ' ' . $hora_entrega;
        $fechaValida = Seguridad::fechaISO($fecha_entrega) && Seguridad::horaISO($hora_entrega);

        // Si la fecha y hora no cambiaron respecto a la original de la tarea, se permite sin revalidar >= ahora.
        // Si cambiaron, debe ser una fecha y hora válida posterior o igual al momento actual.
        $fechaModificada = ($fechaHoraEntrega !== $tareaActual['fecha_entrega']);
        $fechaHoraCumple = $fechaValida && (!$fechaModificada || Seguridad::fechaHoraEntregaValida($fecha_entrega, $hora_entrega));

        $error = null;
        if (!$titulo || !$descripcion || !$fecha_entrega || !$hora_entrega || !$usuario_id || !$area_id) {
            $error = "Todos los campos son obligatorios.";
        } elseif (strlen($titulo) > 150) {
            $error = "El título de la tarea no puede superar los 150 caracteres.";
        } elseif (!$fechaValida) {
            $error = "El formato de fecha u hora de entrega no es válido.";
        } elseif (!$fechaHoraCumple) {
            $error = "La fecha y hora de entrega no pueden ser anteriores al momento actual.";
        } elseif (!$areaValida) {
            $error = "El área seleccionada no es válida.";
        } elseif (!$usuarioValido) {
            $error = "El usuario seleccionado no es válido o no está activo.";
        } elseif ((int) $usuarioValido['area_id'] !== (int) $area_id) {
            $error = "El empleado seleccionado no pertenece al área asignada.";
        }

        if ($error !== null) {
            if ($esAjax) {
                http_response_code(422);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => $error], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $tarea = array_merge($tareaActual, $inputData);
            $usuarios = $this->usuarioModel->obtenerAsignables();
            $areas = $this->areaModel->obtenerTodas();
            $requisitosActuales = $this->tareaRequisitoModel->obtenerPorTarea((int) $id);
            $archivosActuales = $this->archivoModel->obtenerPorTarea((int) $id);
            require __DIR__ . '/../views/gerente/editar_tarea.php';
            exit;
        }

        $estado = $tareaActual['estado'];
        $progreso = $tareaActual['progreso'];

        try {
            $this->conexion->iniciarTransaccion();
            $actualizado = $this->tareaModel->actualizar($id, $titulo, $descripcion, $estado, $progreso, $fechaHoraEntrega, $usuario_id, $area_id);
            if (!$actualizado) {
                throw new RuntimeException('No se pudo actualizar la tarea en la base de datos.');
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
                "Tarea modificada por el gerente. Requisitos: " . count($requisitos) . ". Progreso recalculado: {$estadoCalculado['progreso']}%. Estado: {$estadoCalculado['estado']}."
            );

            $this->conexion->confirmarTransaccion();

            $mensajeExito = "Tarea actualizada correctamente.";
            if ($esAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'status' => 'success',
                    'message' => $mensajeExito,
                    'redirect' => 'index.php?controlador=Tarea&accion=panelGerente&success=' . urlencode($mensajeExito),
                    'tarea_id' => (int) $id,
                    'progreso' => $estadoCalculado['progreso'],
                    'estado' => $estadoCalculado['estado']
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            header("Location: index.php?controlador=Tarea&accion=panelGerente&success=" . urlencode($mensajeExito));
            exit;
        } catch (Throwable $e) {
            $this->cancelarTransaccion();
            error_log('Error al editar tarea e historial: ' . $e->getMessage());
            if ($e instanceof PDOException) {
                $error = "Error en la base de datos al actualizar la tarea: " . $e->getMessage();
            } elseif ($e instanceof RuntimeException) {
                $error = "Error al procesar la tarea o sus archivos: " . $e->getMessage();
            } else {
                $error = "Error al actualizar la tarea: " . $e->getMessage();
            }

            if ($esAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => $error], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $tarea = array_merge($tareaActual, $inputData);
            $usuarios = $this->usuarioModel->obtenerAsignables();
            $areas = $this->areaModel->obtenerTodas();
            $requisitosActuales = $this->tareaRequisitoModel->obtenerPorTarea((int) $id);
            $archivosActuales = $this->archivoModel->obtenerPorTarea((int) $id);
            require __DIR__ . '/../views/gerente/editar_tarea.php';
            exit;
        }
    }

    public function eliminarTarea() {
        $esAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
            || (isset($_POST['ajax']) && (string)$_POST['ajax'] === '1');

        if ($_SESSION['usuario_rol'] !== 'gerente') {
            if ($esAjax) {
                http_response_code(401);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'Sesión expirada o no autorizada.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }

        if (Seguridad::metodoSolicitud() !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            if ($esAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            exit('Método no permitido.');
        }
        Seguridad::validarCSRF();

        $id = $_POST['id'] ?? null;
        $opcionArchivos = $_POST['eliminar_archivos'] ?? 'eliminar';
        if (!Seguridad::enteroPositivo($id)) {
            if ($esAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'ID de tarea no proporcionado o inválido.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=" . urlencode("ID de tarea no proporcionado."));
            exit;
        }

        $tarea = $this->tareaModel->obtenerPorId($id);
        if (!$tarea) {
            if ($esAjax) {
                http_response_code(404);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'Tarea no encontrada.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=" . urlencode("Tarea no encontrada."));
            exit;
        }

        try {
            $this->conexion->iniciarTransaccion();
            $snapshotId = $this->guardarTareaEliminada($tarea, $_SESSION['usuario_id']);
            $archivos = $this->archivoModel->obtenerPorTarea($id);
            foreach ($archivos as $archivo) {
                $rutaArchivo = $archivo['ruta'];
                if ($opcionArchivos === 'conservar') {
                    $this->guardarArchivoEliminado($snapshotId, $archivo);
                } else {
                    // Opción 'eliminar' (por defecto): desvincular y eliminar físicamente del servidor con unlink()
                    $this->archivoModel->eliminarPorId((int) $archivo['id']);
                    if (is_file($rutaArchivo)) {
                        @unlink($rutaArchivo);
                    }
                }
            }
            $this->historialModel->registrar($id, $_SESSION['usuario_id'], 'tarea_eliminada', "Tarea eliminada. Opción de archivos: $opcionArchivos.");
            if (!$this->tareaModel->eliminar($id)) {
                throw new RuntimeException('No se pudo eliminar la tarea en la base de datos.');
            }
            $this->conexion->confirmarTransaccion();

            $mensajeExito = "Tarea eliminada correctamente.";
            if ($esAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'status' => 'success',
                    'message' => $mensajeExito,
                    'redirect' => 'index.php?controlador=Tarea&accion=panelGerente&success=' . urlencode($mensajeExito)
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header("Location: index.php?controlador=Tarea&accion=panelGerente&success=" . urlencode($mensajeExito));
            exit;
        } catch (Throwable $e) {
            $this->cancelarTransaccion();
            error_log('Error al eliminar tarea e historial: ' . $e->getMessage());
            $errorMsg = "No se pudo eliminar la tarea: " . $e->getMessage();
            if ($esAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => $errorMsg], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header("Location: index.php?controlador=Tarea&accion=panelGerente&error=" . urlencode($errorMsg));
            exit;
        }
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