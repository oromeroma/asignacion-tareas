<?php

require_once __DIR__ . '/../models/Archivo.php';
require_once __DIR__ . '/../models/Tarea.php';
require_once __DIR__ . '/../models/Historial.php';
require_once __DIR__ . '/../models/Seguridad.php';
require_once __DIR__ . '/../models/TareaRequisito.php';

class ArchivoController {
    private $archivoModel;
    private $tareaModel;
    private $historialModel;
    private $tareaRequisitoModel;
    private $db;
    private $conexion;

    public function __construct() {
        $this->archivoModel = new Archivo();
        $this->tareaModel = new Tarea();
        $this->historialModel = new Historial();
        $this->tareaRequisitoModel = new TareaRequisito();
        $this->conexion = Conexion::getInstancia();
        $this->db = $this->conexion->getConexion();
        Seguridad::iniciarSesion();
        $this->validarSesion();
    }

    private function validarSesion() {
        if (!isset($_SESSION['usuario_id'])) {
            if (isset($_GET['accion']) && $_GET['accion'] === 'previsualizarTemporalDocx') {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Sesión no iniciada o expirada.']);
                exit;
            }
            header('Location: index.php?controlador=Auth&accion=login');
            exit;
        }
    }

    private function usuarioPuedeGestionarTarea($tarea_id) {
        $tarea = $this->tareaModel->obtenerPorId($tarea_id);
        if (!$tarea) {
            return false;
        }

        if ($_SESSION['usuario_rol'] === 'gerente') {
            return true;
        }

        return (int) $tarea['usuario_id'] === (int) $_SESSION['usuario_id'];
    }

    private function usuarioPuedeGestionarArchivo(array $archivo): bool {
        if (!empty($archivo['tarea_id'])) {
            return $this->usuarioPuedeGestionarTarea((int) $archivo['tarea_id']);
        }

        if (!empty($archivo['tarea_eliminada_id'])) {
            if ($_SESSION['usuario_rol'] !== 'gerente') {
                return false;
            }

            $stmt = $this->db->prepare('SELECT COUNT(*) FROM tareas_eliminadas WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => (int) $archivo['tarea_eliminada_id']]);
            return (bool) $stmt->fetchColumn();
        }

        return false;
    }

    private function obtenerArchivoAutorizado($id): array {
        if (!Seguridad::enteroPositivo($id)) {
            http_response_code(400);
            exit('ID de archivo no válido.');
        }

        $archivo = $this->archivoModel->obtenerPorId($id);
        if (!$archivo) {
            $archivo = $this->archivoModel->obtenerEliminadoPorId($id);
        }
        if (!$archivo) {
            http_response_code(404);
            exit('Archivo no encontrado.');
        }
        if (!$this->usuarioPuedeGestionarArchivo($archivo)) {
            http_response_code(403);
            exit('No autorizado.');
        }
        if (!is_file($archivo['ruta'])) {
            http_response_code(404);
            exit('Archivo no encontrado.');
        }

        return $archivo;
    }

    private function mimePorExtension(string $nombreOriginal, string $mime): string {
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        $mapeo = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];

        if (isset($mapeo[$extension]) && in_array($mime, ['application/octet-stream', 'application/zip', 'application/x-zip-compressed', 'application/x-zip'], true)) {
            return $mapeo[$extension];
        }

        return $mime;
    }

    private function obtenerMimeReal(string $ruta): string {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return 'application/octet-stream';
        }
        $mime = finfo_file($finfo, $ruta);
        finfo_close($finfo);

        $mime = is_string($mime) && preg_match('~^[a-z0-9.+-]+/[a-z0-9.+-]+$~i', $mime)
            ? $mime
            : 'application/octet-stream';

        $nombre = basename($ruta);
        return $this->mimePorExtension($nombre, $mime);
    }

    private function servirArchivo(string $ruta, string $nombre, string $mime, string $disposicion, bool $eliminarDespues = false): void {
        $nombre = basename(str_replace('\\', '/', $nombre));
        $nombre = preg_replace('/[\\x00-\\x1F\\x7F]/', '', $nombre) ?: 'archivo';
        $nombreAscii = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombre) ?: 'archivo';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($ruta));
        header('Content-Disposition: ' . $disposicion . '; filename="' . $nombreAscii . '"; filename*=UTF-8\'\'' . rawurlencode($nombre));
        header('X-Content-Type-Options: nosniff');
        if (readfile($ruta) === false) {
            error_log('No se pudo leer el archivo para enviarlo al cliente: ' . $ruta);
        }
        if ($eliminarDespues) {
            $this->eliminarArchivoTemporal($ruta);
        }
        exit;
    }

    private function eliminarArchivoTemporal(string $ruta): void {
        if (is_file($ruta) && !unlink($ruta)) {
            error_log('No se pudo eliminar el archivo temporal: ' . $ruta);
        }
    }

    private function mostrarVistaPreviaDocx(array $archivo): void {
        $url = 'index.php?controlador=Archivo&accion=descargarArchivo&id=' . (int) $archivo['id'] . '&formato=original';
        header('Content-Type: text/html; charset=UTF-8');
        header("Content-Security-Policy: default-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; img-src 'self' data: blob: https:; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; base-uri 'none'; frame-ancestors 'none'; object-src 'none'; form-action 'none'");
        require __DIR__ . '/../views/shared/previsualizar_docx.php';
        exit;
    }
    private function mostrarDescargaAlternativa(array $archivo): void {
        $url = 'index.php?controlador=Archivo&accion=descargarArchivo&id=' . (int) $archivo['id'] . '&formato=original';
        $nombre = htmlspecialchars($archivo['nombre_original'], ENT_QUOTES, 'UTF-8');
        $urlSeguro = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        header('Content-Type: text/html; charset=UTF-8');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'");
        echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>Vista previa no disponible</title><body><main style="max-width:720px;margin:48px auto;padding:24px;border:1px solid #dee2e6;border-radius:12px;background:#fff;font-family:Arial,sans-serif;color:#1f2937;">';
        echo '<h1 style="font-size:1.4rem;margin-bottom:12px;">Este archivo no puede visualizarse directamente en el navegador.</h1>';
        echo '<p style="margin:0 0 16px;">' . $nombre . '</p>';
        echo '<a href="' . $urlSeguro . '" style="display:inline-block;padding:10px 16px;background:#0d6efd;color:#fff;border-radius:8px;text-decoration:none;">Descargar archivo</a>';
        echo '</main></body></html>';
        exit;
    }

    public function verTareaArchivos() {
        $tarea_id = $_GET['id'] ?? null;
        if (!Seguridad::enteroPositivo($tarea_id) || !$this->usuarioPuedeGestionarTarea($tarea_id)) {
            header('Location: index.php?controlador=Tarea&accion=panel' . ($_SESSION['usuario_rol'] === 'gerente' ? 'Gerente' : 'Empleado'));
            exit;
        }

        $tarea = $this->tareaModel->obtenerPorId($tarea_id);
        $archivos = $this->archivoModel->obtenerPorTarea($tarea_id);
        $requisitos = $this->tareaRequisitoModel->obtenerPorTarea((int) $tarea_id);
        require __DIR__ . '/../views/shared/archivos_tarea.php';
    }

    public function subirArchivos() {
        if (Seguridad::metodoSolicitud() !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Método no permitido.');
        }

        Seguridad::validarCSRF();
        $tarea_id = $_POST['tarea_id'] ?? null;
        if (!Seguridad::enteroPositivo($tarea_id) || !$this->usuarioPuedeGestionarTarea($tarea_id)) {
            header('Location: index.php?controlador=Tarea&accion=panel' . ($_SESSION['usuario_rol'] === 'gerente' ? 'Gerente' : 'Empleado') . '&error=No tienes permiso para subir archivos a esta tarea.');
            exit;
        }

        $tarea = $this->tareaModel->obtenerPorId($tarea_id);
        if (!$tarea) {
            header('Location: index.php?controlador=Tarea&accion=panel' . ($_SESSION['usuario_rol'] === 'gerente' ? 'Gerente' : 'Empleado') . '&error=Tarea no encontrada.');
            exit;
        }

        $requisitos = $this->tareaRequisitoModel->obtenerPorTarea((int) $tarea_id);
        $requisitosValidos = [];
        foreach ($requisitos as $requisito) {
            $requisitosValidos[(int) $requisito['id']] = (int) $requisito['id'];
        }

        $archivosParaGuardar = $this->normalizarArchivosSubidos($_FILES['archivos'] ?? [], $requisitosValidos);
        if (empty($archivosParaGuardar)) {
            header('Location: index.php?controlador=Archivo&accion=verTareaArchivos&id=' . (int) $tarea_id . '&error=Debes seleccionar al menos un archivo válido para subir.');
            exit;
        }

        $rutasCreadas = [];
        $this->conexion->iniciarTransaccion();
        try {
            foreach ($archivosParaGuardar as $archivo) {
                $requisito_id = $archivo['requisito_id'];
                $nombreOriginal = $archivo['nombre_original'];
                $tmpName = $archivo['tmp_name'];
                $error = $archivo['error'];
                if ($error !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Error al cargar el archivo: ' . $nombreOriginal);
                }

                $almacenado = Archivo::almacenarArchivoFisico($tmpName, $nombreOriginal);
                $rutasCreadas[] = $almacenado['ruta'];

                $archivoId = $this->archivoModel->crear(
                    $tarea_id,
                    $_SESSION['usuario_id'],
                    $nombreOriginal,
                    $almacenado['nombre_guardado'],
                    $almacenado['ruta'],
                    $almacenado['extension'],
                    $almacenado['mime_type'],
                    $almacenado['tamano'],
                    $requisito_id
                );

                if (!$archivoId) {
                    throw new RuntimeException('No se pudo registrar el archivo en la base de datos.');
                }

                $this->historialModel->registrar(
                    $tarea_id,
                    $_SESSION['usuario_id'],
                    'archivo_subido',
                    'Archivo subido: ' . $nombreOriginal . ($requisito_id !== null ? ' para el requisito asociado.' : '.'),
                    (int) $archivoId,
                    $nombreOriginal
                );
            }

            if ($_SESSION['usuario_rol'] === 'empleado'
                && (int) $tarea['usuario_id'] === (int) $_SESSION['usuario_id']) {
                $estadoCalculado = $this->tareaModel->actualizarProgresoYEstado((int) $tarea_id);
                $this->historialModel->registrar(
                    $tarea_id,
                    $_SESSION['usuario_id'],
                    'progreso_actualizado',
                    "Progreso actualizado a {$estadoCalculado['progreso']}%. Estado: {$estadoCalculado['estado']}."
                );
                $this->historialModel->registrar(
                    $tarea_id,
                    $_SESSION['usuario_id'],
                    'estado_actualizado',
                    "Estado actualizado a '{$estadoCalculado['estado']}'."
                );
            }

            $this->conexion->confirmarTransaccion();
            header('Location: index.php?controlador=Archivo&accion=verTareaArchivos&id=' . (int) $tarea_id . '&success=Archivos subidos correctamente.');
            exit;
        } catch (Throwable $e) {
            $this->conexion->cancelarTransaccion();
            foreach ($rutasCreadas as $rutaCreada) {
                if (is_file($rutaCreada) && !unlink($rutaCreada)) {
                    error_log('No se pudo limpiar un archivo de una subida fallida: ' . $rutaCreada);
                }
            }
            error_log('Error al subir archivos: ' . $e->getMessage());
            header('Location: index.php?controlador=Archivo&accion=verTareaArchivos&id=' . (int) $tarea_id . '&error=' . urlencode('No se pudieron subir los archivos. Verifica el formato y tamaño permitidos e inténtalo de nuevo.'));
            exit;
        }
    }

    public function verArchivo() {
        $archivo = $this->obtenerArchivoAutorizado($_GET['id'] ?? null);
        $mime = $this->obtenerMimeReal($archivo['ruta']);
        $extension = strtolower(pathinfo($archivo['nombre_original'], PATHINFO_EXTENSION));
        $tiposVisualizables = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];

        if ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' || $extension === 'docx') {
            $pdfConversion = $this->generarConversionArchivo($archivo, 'pdf');
            if ($pdfConversion !== false && file_exists($pdfConversion['ruta'])) {
                $this->servirArchivo($pdfConversion['ruta'], $pdfConversion['nombre'], 'application/pdf', 'inline', $pdfConversion['temporal']);
                return;
            }
            $this->mostrarVistaPreviaDocx($archivo);
            return;
        }

        if (!in_array($mime, $tiposVisualizables, true)) {
            $this->mostrarDescargaAlternativa($archivo);
        }

        $this->servirArchivo($archivo['ruta'], $archivo['nombre_original'], $mime, 'inline');
    }

    public function previsualizarTemporalDocx() {
        if (Seguridad::metodoSolicitud() !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        if (empty($_FILES['archivo_docx']) || $_FILES['archivo_docx']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            exit('No se recibió un archivo válido.');
        }

        $tmpFile = $_FILES['archivo_docx']['tmp_name'];
        $origName = $_FILES['archivo_docx']['name'] ?? 'documento.docx';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if ($ext !== 'docx') {
            http_response_code(400);
            exit('Solo se admiten documentos .docx para previsualización.');
        }

        $falsoArchivo = [
            'ruta' => $tmpFile,
            'nombre_original' => $origName,
            'extension_original' => 'docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        $conversion = $this->generarConversionArchivo($falsoArchivo, 'pdf');
        if ($conversion === false || !file_exists($conversion['ruta'])) {
            http_response_code(503);
            exit('No hay convertidor disponible en el servidor.');
        }

        $this->servirArchivo($conversion['ruta'], $conversion['nombre'], 'application/pdf', 'inline', $conversion['temporal']);
    }

    public function descargarArchivo() {
        $id = $_GET['id'] ?? null;
        $formato = strtolower($_GET['formato'] ?? 'original');
        $archivo = $this->obtenerArchivoAutorizado($id);

        $rutaFinal = $archivo['ruta'];
        $mimeFinal = $archivo['mime_type'];
        $nombreDescarga = $archivo['nombre_original'];
        $eliminarDespues = false;

        if ($formato !== 'original') {
            $resultado = $this->generarConversionArchivo($archivo, $formato);
            if ($resultado === false) {
                http_response_code(500);
                exit('No fue posible convertir el archivo solicitando formato ' . strtoupper($formato) . '.');
            }
            $rutaFinal = $resultado['ruta'];
            $mimeFinal = $resultado['mime'];
            $nombreDescarga = $resultado['nombre'];
            $eliminarDespues = $resultado['temporal'];
        }

        if (!is_file($rutaFinal)) {
            http_response_code(404);
            exit('Archivo no encontrado.');
        }

        if (array_key_exists('tarea_id', $archivo)) {
            $this->historialModel->registrar(
                $archivo['tarea_id'],
                $_SESSION['usuario_id'],
                'archivo_descargado',
                'Descarga del archivo "' . $archivo['nombre_original'] . '" en formato ' . strtoupper($formato === 'original' ? $archivo['extension_original'] : $formato),
                $archivo['id'],
                $archivo['nombre_original']
            );
        }

        $mimeFinal = $formato === 'original' ? $this->obtenerMimeReal($rutaFinal) : $mimeFinal;
        $this->servirArchivo($rutaFinal, $nombreDescarga, $mimeFinal, 'attachment', $eliminarDespues);
    }

    public function convertirArchivo() {
        $id = $_GET['id'] ?? null;
        $formato = strtolower($_GET['formato'] ?? 'pdf');
        if (!Seguridad::enteroPositivo($id)) {
            http_response_code(400);
            exit('ID de archivo no válido.');
        }
        $_GET['formato'] = $formato;
        $this->descargarArchivo();
    }

    public function eliminarArchivo() {
        $esAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
            || (isset($_POST['ajax']) && (string)$_POST['ajax'] === '1');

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
        if (!Seguridad::enteroPositivo($id)) {
            if ($esAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'ID de archivo no válido.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            http_response_code(400);
            exit('ID de archivo no válido.');
        }

        $archivo = $this->archivoModel->obtenerPorId($id);
        if (!$archivo || !$this->usuarioPuedeGestionarTarea($archivo['tarea_id'])) {
            if ($esAjax) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'No autorizado para gestionar este archivo.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            http_response_code(403);
            exit('No autorizado.');
        }

        if ($_SESSION['usuario_rol'] === 'empleado' && (int) $archivo['usuario_id'] !== (int) $_SESSION['usuario_id']) {
            if ($esAjax) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'No tienes permiso para eliminar archivos subidos por otro usuario.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header('Location: index.php?controlador=Archivo&accion=verTareaArchivos&id=' . (int) $archivo['tarea_id'] . '&error=' . urlencode('No tienes permiso para eliminar archivos subidos por otro usuario.'));
            exit;
        }

        $tarea_id = (int) $archivo['tarea_id'];
        $ruta = $archivo['ruta'];

        $this->conexion->iniciarTransaccion();
        try {
            if (!$this->archivoModel->eliminarPorId($id)) {
                throw new RuntimeException('No se pudo eliminar el registro del archivo en la base de datos.');
            }
            if (is_file($ruta)) {
                @unlink($ruta);
            }
            $this->historialModel->registrar($tarea_id, $_SESSION['usuario_id'], 'archivo_eliminado', 'Archivo eliminado: ' . $archivo['nombre_original'], null, $archivo['nombre_original']);

            $estadoCalculado = $this->tareaModel->actualizarProgresoYEstado($tarea_id);
            $this->historialModel->registrar(
                $tarea_id,
                $_SESSION['usuario_id'],
                'progreso_actualizado',
                "Progreso actualizado a {$estadoCalculado['progreso']}%. Estado: {$estadoCalculado['estado']}."
            );
            $this->historialModel->registrar(
                $tarea_id,
                $_SESSION['usuario_id'],
                'estado_actualizado',
                "Estado actualizado a '{$estadoCalculado['estado']}'."
            );
            $this->conexion->confirmarTransaccion();

            $mensajeExito = 'Archivo eliminado correctamente.';
            if ($esAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'status' => 'success',
                    'message' => $mensajeExito,
                    'archivo_id' => (int) $id,
                    'progreso' => $estadoCalculado['progreso'],
                    'estado' => $estadoCalculado['estado']
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $redirectUrl = !empty($_POST['redirect_to']) && strpos($_POST['redirect_to'], 'index.php') !== false
                ? $_POST['redirect_to']
                : ('index.php?controlador=Archivo&accion=verTareaArchivos&id=' . $tarea_id . '&success=' . urlencode($mensajeExito));

            header('Location: ' . $redirectUrl);
            exit;
        } catch (Throwable $e) {
            $this->conexion->cancelarTransaccion();
            error_log('Error al eliminar archivo: ' . $e->getMessage());
            $errorMsg = 'No se pudo eliminar el archivo: ' . $e->getMessage();
            if ($esAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => $errorMsg], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $redirectUrl = !empty($_POST['redirect_to']) && strpos($_POST['redirect_to'], 'index.php') !== false
                ? $_POST['redirect_to']
                : ('index.php?controlador=Archivo&accion=verTareaArchivos&id=' . $tarea_id . '&error=' . urlencode($errorMsg));
            header('Location: ' . $redirectUrl);
            exit;
        }
    }

    private function normalizarArchivosSubidos(array $archivos, array $requisitosValidos = []) {
        $resultado = [];

        if (empty($archivos)) {
            return $resultado;
        }

        if (isset($archivos['name']) && !is_array($archivos['name'])) {
            $resultado[] = [
                'requisito_id' => null,
                'nombre_original' => $archivos['name'],
                'tmp_name' => $archivos['tmp_name'],
                'error' => $archivos['error'],
            ];
            return $resultado;
        }

        foreach (($archivos['name'] ?? []) as $requisitoId => $nombres) {
            if (!is_array($nombres)) {
                continue;
            }

            $requisitoIdNumerico = is_numeric((string) $requisitoId) ? (int) $requisitoId : null;
            if ($requisitoIdNumerico !== null && !empty($requisitosValidos) && !isset($requisitosValidos[$requisitoIdNumerico])) {
                continue;
            }

            $preservarRequisitoId = empty($requisitosValidos) ? null : $requisitoIdNumerico;
            $conteo = count($nombres);
            for ($i = 0; $i < $conteo; $i++) {
                $nombreOriginal = $nombres[$i] ?? '';
                if ($nombreOriginal === '') {
                    continue;
                }

                $resultado[] = [
                    'requisito_id' => $preservarRequisitoId,
                    'nombre_original' => $nombreOriginal,
                    'tmp_name' => ($archivos['tmp_name'][$requisitoId][$i] ?? ''),
                    'error' => ($archivos['error'][$requisitoId][$i] ?? UPLOAD_ERR_NO_FILE),
                ];
            }
        }

        return $resultado;
    }

    private function obtenerInformacionImagen(string $ruta) {
        return Archivo::obtenerInformacionImagen($ruta);
    }

    private function validarArchivo($tmpName, $nombreOriginal) {
        return Archivo::validarArchivo($tmpName, $nombreOriginal);
    }

    private function generarConversionArchivo($archivo, $formatoSolicitado) {
        $formatoDestino = strtolower($formatoSolicitado);
        $permitidos = ['pdf' => 'pdf', 'doc' => 'doc', 'docx' => 'docx'];
        if (!isset($permitidos[$formatoDestino])) {
            return false;
        }

        $rutaOriginal = $archivo['ruta'];
        $origenExt = strtolower($archivo['extension_original'] ?? pathinfo($archivo['nombre_original'], PATHINFO_EXTENSION));
        if ($origenExt === $formatoDestino) {
            return ['ruta' => $rutaOriginal, 'mime' => $archivo['mime_type'], 'nombre' => $archivo['nombre_original'], 'temporal' => false];
        }

        $carpeta = __DIR__ . '/../../storage/conversiones';
        if (!is_dir($carpeta)) {
            if (!mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
                error_log('No se pudo crear el directorio temporal de conversiones.');
                return false;
            }
        }

        // Cache basado en hash de contenido para respuesta instantánea (0ms) en visitas repetidas
        $hashContenido = file_exists($rutaOriginal) ? md5_file($rutaOriginal) : bin2hex(random_bytes(8));
        $rutaDestinoCache = $carpeta . '/preview_' . $hashContenido . '.' . $formatoDestino;
        $mimeDestino = $formatoDestino === 'pdf' ? 'application/pdf' : ($formatoDestino === 'docx' ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/msword');
        $nombreDestino = preg_replace('/\.[^.]+$/', '', $archivo['nombre_original']) . '.' . $formatoDestino;

        if (file_exists($rutaDestinoCache) && filesize($rutaDestinoCache) > 0) {
            return [
                'ruta' => $rutaDestinoCache,
                'mime' => $mimeDestino,
                'nombre' => $nombreDestino,
                'temporal' => false
            ];
        }

        $archivoTemporal = $carpeta . '/tmp_' . $hashContenido . '.' . $origenExt;
        if (!copy($rutaOriginal, $archivoTemporal)) {
            error_log('No se pudo copiar el archivo de origen al directorio temporal de conversiones.');
            $this->eliminarArchivoTemporal($archivoTemporal);
            return false;
        }

        $rutaDestino = $rutaDestinoCache;

        // Prioridad 1 en Windows: Word COM (ExportAsFixedFormat) para 100% fidelidad visual (logos, formas, tablas)
        if ($formatoDestino === 'pdf' && in_array($origenExt, ['docx', 'doc'], true) && PHP_OS_FAMILY === 'Windows') {
            if ($this->convertirDocxAPdfWord($archivoTemporal, $rutaDestino)) {
                $this->eliminarArchivoTemporal($archivoTemporal);
                return [
                    'ruta' => $rutaDestino,
                    'mime' => $mimeDestino,
                    'nombre' => $nombreDestino,
                    'temporal' => false
                ];
            }
        }

        // Prioridad 2: LibreOffice / soffice / unoconv si está instalado
        $soffice = $this->obtenerConvertidor();
        if ($soffice) {
            $comando = '"' . $soffice . '" --headless --nologo --convert-to ' . escapeshellarg($formatoDestino) . ' --outdir ' . escapeshellarg($carpeta) . ' ' . escapeshellarg($archivoTemporal) . ' 2>&1';
            exec($comando, $salidaComando, $codigoSalida);
            $rutaDestinoSoffice = $carpeta . '/' . pathinfo($archivoTemporal, PATHINFO_FILENAME) . '.' . $formatoDestino;
            if ($codigoSalida === 0 && file_exists($rutaDestinoSoffice)) {
                if ($rutaDestinoSoffice !== $rutaDestino) {
                    rename($rutaDestinoSoffice, $rutaDestino);
                }
                $this->eliminarArchivoTemporal($archivoTemporal);
                return [
                    'ruta' => $rutaDestino,
                    'mime' => $mimeDestino,
                    'nombre' => $nombreDestino,
                    'temporal' => false
                ];
            }
            error_log('La conversión con LibreOffice falló: ' . implode("\n", $salidaComando));
        }

        $this->eliminarArchivoTemporal($archivoTemporal);
        $this->eliminarArchivoTemporal($rutaDestino);
        return false;
    }

    private function convertirDocxAPdfWord(string $origen, string $destino): bool {
        if (PHP_OS_FAMILY !== 'Windows') {
            return false;
        }

        $origenWin = str_replace('/', '\\', realpath($origen) ?: $origen);
        $destinoWin = str_replace('/', '\\', $destino);

        if (class_exists('COM')) {
            try {
                $word = new COM('Word.Application');
                $word->Visible = false;
                $word->DisplayAlerts = 0;
                $doc = $word->Documents->Open($origenWin, false, true);
                $doc->ExportAsFixedFormat($destinoWin, 17); // 17 = wdExportFormatPDF
                $doc->Close(false);
                $word->Quit();
                if (file_exists($destinoWin) && filesize($destinoWin) > 0) {
                    return true;
                }
            } catch (Throwable $e) {
                error_log('Error en conversión COM Word directo: ' . $e->getMessage());
            }
        }

        $psOrigen = str_replace("'", "''", $origenWin);
        $psDestino = str_replace("'", "''", $destinoWin);
        // ExportAsFixedFormat con wdExportFormatPDF (17) preserva formas, logos, encabezados y tablas con 100% fidelidad
        $script = "\$w = New-Object -ComObject Word.Application; \$w.Visible = \$false; \$w.DisplayAlerts = 0; \$d = \$w.Documents.Open('$psOrigen', \$false, \$true); \$d.ExportAsFixedFormat('$psDestino', 17); \$d.Close(\$false); \$w.Quit(); [System.Runtime.InteropServices.Marshal]::ReleaseComObject(\$w) | Out-Null;";
        $encodedCommand = base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));
        $cmd = 'powershell.exe -NoProfile -NonInteractive -ExecutionPolicy Bypass -EncodedCommand ' . $encodedCommand;
        exec($cmd, $salida, $codigo);
        return ($codigo === 0 && file_exists($destinoWin) && filesize($destinoWin) > 0);
    }

    private function obtenerConvertidor() {
        static $convertidorCache = null;
        if ($convertidorCache !== null) {
            return $convertidorCache;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $rutasWindows = [
                'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
                'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
            ];
            foreach ($rutasWindows as $ruta) {
                if (is_file($ruta)) {
                    $convertidorCache = $ruta;
                    return $ruta;
                }
            }
        }

        $candidatos = ['soffice', 'libreoffice', 'unoconv'];
        foreach ($candidatos as $candidato) {
            $comando = PHP_OS_FAMILY === 'Windows' ? 'where ' . $candidato . ' 2>nul' : 'command -v ' . $candidato . ' 2>/dev/null';
            exec($comando, $salida, $codigo);
            if ($codigo === 0 && !empty($salida[0])) {
                $convertidorCache = trim($salida[0]);
                return $convertidorCache;
            }
        }
        $convertidorCache = false;
        return false;
    }
}

?>
