<?php

require_once __DIR__ . '/Conexion.php';

class TareaEliminada {
    private $db;
    private $tabla = 'tareas_eliminadas';
    private $tablaArchivos = 'archivos_tarea_eliminada';

    public function __construct() {
        $this->db = Conexion::getInstancia()->getConexion();
    }

    public function contarTodas(): int {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM {$this->tabla}");
        $fila = $stmt->fetch();
        return (int) ($fila['total'] ?? 0);
    }

    public function obtenerTodas(?int $limite = null, ?int $offset = null) {
        $sql = "SELECT * FROM {$this->tabla} ORDER BY eliminado_en DESC";
        if ($limite !== null && $offset !== null) {
            $sql .= " LIMIT :offset, :limite";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
            $stmt->bindValue(':limite', (int) $limite, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->tabla} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function obtenerArchivosPorTareaEliminada($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->tablaArchivos} WHERE tarea_eliminada_id = :id ORDER BY fecha_subida DESC");
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

    public function crearSnapshot(array $tarea, int $eliminadorId, string $empleadoNombre, string $gerenteNombre, string $areaNombre): int {
        $fechaCreacion = $tarea['fecha_creacion'] ?? $tarea['creado_en'] ?? null;
        if (!is_string($fechaCreacion) || trim($fechaCreacion) === '') {
            $fechaCreacion = (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->format('Y-m-d H:i:s');
        }

        $stmt = $this->db->prepare("INSERT INTO {$this->tabla} (
            tarea_original_id, titulo, descripcion, estado, progreso, fecha_entrega,
            usuario_id, usuario_nombre, area_id, area_nombre, creado_en,
            eliminado_por, eliminado_por_nombre, eliminado_en
        ) VALUES (
            :tarea_original_id, :titulo, :descripcion, :estado, :progreso, :fecha_entrega,
            :usuario_id, :usuario_nombre, :area_id, :area_nombre, :creado_en,
            :eliminado_por, :eliminado_por_nombre, NOW()
        )");
        $stmt->execute([
            'tarea_original_id' => $tarea['id'],
            'titulo' => $tarea['titulo'],
            'descripcion' => $tarea['descripcion'],
            'estado' => $tarea['estado'],
            'progreso' => (int) $tarea['progreso'],
            'fecha_entrega' => $tarea['fecha_entrega'],
            'usuario_id' => $tarea['usuario_id'],
            'usuario_nombre' => $empleadoNombre,
            'area_id' => $tarea['area_id'],
            'area_nombre' => $areaNombre,
            'creado_en' => $fechaCreacion,
            'eliminado_por' => $eliminadorId,
            'eliminado_por_nombre' => $gerenteNombre,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function crearArchivoSnapshot(int $tareaEliminadaId, array $archivo, string $usuarioNombre): int {
        $stmt = $this->db->prepare("INSERT INTO {$this->tablaArchivos} (
            tarea_eliminada_id, usuario_id, usuario_nombre,
            nombre_original, nombre_guardado, ruta, extension_original,
            mime_type, tamano, fecha_subida, fecha_movido
        ) VALUES (
            :tarea_eliminada_id, :usuario_id, :usuario_nombre,
            :nombre_original, :nombre_guardado, :ruta, :extension_original,
            :mime_type, :tamano, :fecha_subida, NOW()
        )");
        $stmt->execute([
            'tarea_eliminada_id' => $tareaEliminadaId,
            'usuario_id' => $archivo['usuario_id'],
            'usuario_nombre' => $usuarioNombre,
            'nombre_original' => $archivo['nombre_original'],
            'nombre_guardado' => $archivo['nombre_guardado'],
            'ruta' => $archivo['ruta'],
            'extension_original' => $archivo['extension_original'],
            'mime_type' => $archivo['mime_type'],
            'tamano' => (int) $archivo['tamano'],
            'fecha_subida' => $archivo['fecha_subida'],
        ]);

        return (int) $this->db->lastInsertId();
    }
}
