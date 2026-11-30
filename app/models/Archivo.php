<?php

require_once __DIR__ . '/Conexion.php';

class Archivo {
    private $db;
    private $tabla = 'archivos_tarea';
    private $tablaEliminada = 'archivos_tarea_eliminada';

    public function __construct() {
        $this->db = Conexion::getInstancia()->getConexion();
    }

    public function obtenerPorTarea($tarea_id) {
        $sql = "SELECT a.*, u.nombre AS usuario_nombre, u.rol AS usuario_rol
            FROM {$this->tabla} a
            LEFT JOIN usuarios u ON u.id = a.usuario_id
            WHERE a.tarea_id = :tarea_id
            ORDER BY a.fecha_subida DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tarea_id' => $tarea_id]);
        return $stmt->fetchAll();
    }

    public function obtenerPorId($id) {
        $sql = "SELECT * FROM {$this->tabla} WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function obtenerEliminadoPorId($id) {
        $sql = "SELECT * FROM {$this->tablaEliminada} WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function crear($tarea_id, $usuario_id, $nombre_original, $nombre_guardado, $ruta, $extension_original, $mime_type, $tamano, $requisito_id = null) {
        $sql = "INSERT INTO {$this->tabla} (tarea_id, usuario_id, requisito_id, nombre_original, nombre_guardado, ruta, extension_original, mime_type, tamano)
                VALUES (:tarea_id, :usuario_id, :requisito_id, :nombre_original, :nombre_guardado, :ruta, :extension_original, :mime_type, :tamano)";
        $stmt = $this->db->prepare($sql);
        $resultado = $stmt->execute([
            'tarea_id' => $tarea_id,
            'usuario_id' => $usuario_id,
            'requisito_id' => $requisito_id,
            'nombre_original' => $nombre_original,
            'nombre_guardado' => $nombre_guardado,
            'ruta' => $ruta,
            'extension_original' => $extension_original,
            'mime_type' => $mime_type,
            'tamano' => (int) $tamano,
        ]);

        if ($resultado) {
            return (int) $this->db->lastInsertId();
        }

        return false;
    }

    public function eliminarPorId($id) {
        $sql = "DELETE FROM {$this->tabla} WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    public function contarPorTarea($tarea_id) {
        $sql = "SELECT COUNT(*) AS total FROM {$this->tabla} WHERE tarea_id = :tarea_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tarea_id' => $tarea_id]);
        $fila = $stmt->fetch();
        return (int) ($fila['total'] ?? 0);
    }

    public static function obtenerDirectorioAlmacenamiento(): string {
        $rutaBase = dirname(__DIR__, 2) . '/storage/tareas';
        if (!is_dir($rutaBase) && !mkdir($rutaBase, 0775, true) && !is_dir($rutaBase)) {
            throw new RuntimeException('No se pudo preparar el almacenamiento de archivos.');
        }
        return $rutaBase;
    }

    public static function obtenerInformacionImagen(string $ruta) {
        $advertencia = null;
        set_error_handler(static function ($nivel, $mensaje) use (&$advertencia) {
            if ((error_reporting() & $nivel) !== 0) {
                $advertencia = $mensaje;
                return true;
            }
            return false;
        });

        try {
            $informacion = getimagesize($ruta);
        } finally {
            restore_error_handler();
        }

        if ($informacion === false && $advertencia !== null) {
            error_log('No se pudo analizar el contenido de una imagen subida: ' . $advertencia);
        }

        return $informacion;
    }

    public static function validarArchivo(string $tmpName, string $nombreOriginal): array {
        if (!is_uploaded_file($tmpName) && !is_file($tmpName)) {
            return ['ok' => false, 'mensaje' => 'Archivo temporal no válido.'];
        }

        $tamano = filesize($tmpName);
        if ($tamano === false || $tamano > 10 * 1024 * 1024) {
            return ['ok' => false, 'mensaje' => 'El archivo supera el tamaño máximo permitido (10 MB).'];
        }

        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return ['ok' => false, 'mensaje' => 'No se pudo verificar el tipo de archivo.'];
        }
        $mime = finfo_file($finfo, $tmpName);
        finfo_close($finfo);

        $mimePermitido = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/x-zip-compressed',
                'application/x-zip',
            ],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
        ];

        if (!isset($mimePermitido[$extension]) || !in_array($mime, $mimePermitido[$extension], true)) {
            return ['ok' => false, 'mensaje' => 'Solo se permiten archivos PDF, DOC, DOCX, JPG, PNG, GIF y WEBP con tipo MIME válido.'];
        }

        if (strpos($mime, 'image/') === 0) {
            $informacionImagen = self::obtenerInformacionImagen($tmpName);
            if ($informacionImagen === false || ($informacionImagen['mime'] ?? '') !== $mime) {
                return ['ok' => false, 'mensaje' => 'La imagen seleccionada no tiene un contenido válido.'];
            }
        }

        $contenido = file_get_contents($tmpName);
        if ($contenido === false) {
            return ['ok' => false, 'mensaje' => 'No se pudo leer el archivo seleccionado.'];
        }
        if ($extension === 'pdf' && (strncmp($contenido, '%PDF', 4) !== 0)) {
            return ['ok' => false, 'mensaje' => 'El PDF cargado no tiene un contenido válido.'];
        }

        if ($extension === 'doc' && (strlen($contenido) < 8 || substr($contenido, 0, 8) !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            return ['ok' => false, 'mensaje' => 'El DOC cargado no tiene un contenido válido.'];
        }

        if ($extension === 'docx') {
            $zip = new ZipArchive();
            if ($zip->open($tmpName) !== true) {
                return ['ok' => false, 'mensaje' => 'El DOCX cargado no es un archivo ZIP válido.'];
            }
            $tieneContenido = $zip->locateName('[Content_Types].xml') !== false
                && $zip->locateName('word/document.xml') !== false;
            $zip->close();
            if (!$tieneContenido) {
                return ['ok' => false, 'mensaje' => 'El DOCX cargado no contiene un documento Word válido.'];
            }
        }

        return [
            'ok' => true,
            'mime_type' => $extension === 'docx'
                ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                : $mime,
            'extension' => $extension,
            'tamano' => $tamano,
        ];
    }

    public static function almacenarArchivoFisico(string $tmpName, string $nombreOriginal): array {
        $validacion = self::validarArchivo($tmpName, $nombreOriginal);
        if (!$validacion['ok']) {
            throw new RuntimeException($nombreOriginal . ': ' . $validacion['mensaje']);
        }

        $rutaBase = self::obtenerDirectorioAlmacenamiento();
        $nombreBase = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($nombreOriginal, PATHINFO_FILENAME));
        $nombreGuardado = bin2hex(random_bytes(8)) . '_' . ($nombreBase !== '' ? $nombreBase : 'archivo') . '.' . $validacion['extension'];
        $rutaArchivo = $rutaBase . '/' . $nombreGuardado;

        if (!move_uploaded_file($tmpName, $rutaArchivo)) {
            if (!is_uploaded_file($tmpName) && @copy($tmpName, $rutaArchivo)) {
                // Fallback para pruebas automatizadas o ejecución CLI
            } else {
                throw new RuntimeException('No se pudo guardar el archivo en el almacenamiento seguro: ' . $nombreOriginal);
            }
        }

        return [
            'nombre_guardado' => $nombreGuardado,
            'ruta' => $rutaArchivo,
            'extension' => $validacion['extension'],
            'mime_type' => $validacion['mime_type'],
            'tamano' => $validacion['tamano'],
        ];
    }
}

?>
