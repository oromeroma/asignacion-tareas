<?php

require_once __DIR__ . '/Conexion.php';

class TareaRequisito {
    private $db;
    private $tabla = 'tarea_requisitos';

    public function __construct() {
        $this->db = Conexion::getInstancia()->getConexion();
    }

    public static function normalizarLista(?string $valor): array {
        if ($valor === null) {
            return [];
        }

        $items = preg_split('/\r\n|\r|\n/', trim($valor));
        if ($items === false) {
            return [];
        }

        $nombres = [];
        foreach ($items as $item) {
            $nombre = trim((string) $item);
            if ($nombre === '') {
                continue;
            }

            $nombre = preg_replace('/\s+/', ' ', $nombre);
            if ($nombre === null || $nombre === '') {
                continue;
            }

            $nombres[] = $nombre;
        }

        $nombresUnicos = [];
        foreach ($nombres as $nombre) {
            if (!in_array($nombre, $nombresUnicos, true)) {
                $nombresUnicos[] = $nombre;
            }
        }

        return $nombresUnicos;
    }

    public function obtenerPorTarea($tarea_id) {
        $sql = "SELECT * FROM {$this->tabla} WHERE tarea_id = :tarea_id ORDER BY orden ASC, id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tarea_id' => $tarea_id]);
        return $stmt->fetchAll();
    }

    public function reemplazarPorTarea($tarea_id, array $nombres) {
        $this->eliminarPorTarea((int) $tarea_id);
        foreach ($nombres as $index => $nombre) {
            $this->crear((int) $tarea_id, $nombre, $index);
        }

        return true;
    }

    public function crear($tarea_id, $nombre, $orden = 0) {
        $sql = "INSERT INTO {$this->tabla} (tarea_id, nombre, orden) VALUES (:tarea_id, :nombre, :orden)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'tarea_id' => $tarea_id,
            'nombre' => $nombre,
            'orden' => $orden,
        ]);
    }

    public function eliminarPorTarea($tarea_id) {
        $sql = "DELETE FROM {$this->tabla} WHERE tarea_id = :tarea_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['tarea_id' => $tarea_id]);
    }
}

?>
