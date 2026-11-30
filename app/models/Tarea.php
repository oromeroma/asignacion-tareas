<?php

require_once __DIR__ . '/Conexion.php';

class Tarea {
    private $db;
    private $tabla = "tareas";

    public function __construct() {
        $this->db = Conexion::getInstancia()->getConexion();
    }

    public function obtenerTareas($usuario_id = null, $area_id = null) {
        $sql = "SELECT t.*, 
                       u.nombre AS usuario_nombre, 
                       u.nombre AS nombre_empleado, 
                       u.rol AS usuario_rol,
                       a.nombre AS area_nombre, 
                       a.nombre AS area
            FROM $this->tabla t
            LEFT JOIN usuarios u ON t.usuario_id = u.id
            LEFT JOIN areas a ON t.area_id = a.id
            WHERE 1=1";
        
        $params = [];

        if ($usuario_id !== null) {
            $sql .= " AND t.usuario_id = :usuario_id";
            $params['usuario_id'] = $usuario_id;
        }

        if ($area_id !== null) {
            $sql .= " AND t.area_id = :area_id";
            $params['area_id'] = $area_id;
        }

        $sql .= " ORDER BY t.fecha_entrega ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerPorId($id) {
        $sql = "SELECT t.*, 
                       u.nombre AS usuario_nombre, 
                       u.nombre AS nombre_empleado, 
                       u.rol AS usuario_rol,
                       a.nombre AS area_nombre, 
                       a.nombre AS area
                FROM $this->tabla t
                LEFT JOIN usuarios u ON t.usuario_id = u.id
                LEFT JOIN areas a ON t.area_id = a.id
                WHERE t.id = :id 
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function crear($titulo, $descripcion, $estado, $progreso,
    $fecha_entrega, $usuario_id, $area_id) {
        $sql = "INSERT INTO $this->tabla
            (titulo, descripcion, estado, progreso, fecha_entrega,
            usuario_id, area_id)
            VALUES (:titulo, :descripcion, :estado, :progreso,
            :fecha_entrega, :usuario_id, :area_id)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'estado' => $estado,
            'progreso' => $progreso,
            'fecha_entrega' => $fecha_entrega,
            'usuario_id' => $usuario_id,
            'area_id' => $area_id
        ]);
    }

    public function actualizarProgresoYEstado($tarea_id) {
        require_once __DIR__ . '/TareaRequisito.php';

        $requisitos = (new TareaRequisito())->obtenerPorTarea((int) $tarea_id);
        $totalRequisitos = count($requisitos);

        if ($totalRequisitos === 0) {
            $progreso = 100;
            $estado = 'completada';
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(DISTINCT tr.id) AS completados
                FROM tarea_requisitos tr
                INNER JOIN tareas t ON t.id = tr.tarea_id
                INNER JOIN archivos_tarea a ON a.tarea_id = tr.tarea_id 
                    AND a.requisito_id = tr.id 
                    AND a.usuario_id = t.usuario_id
                INNER JOIN usuarios u ON u.id = a.usuario_id AND u.rol = 'empleado'
                WHERE tr.tarea_id = :tarea_id");
            $stmt->execute(['tarea_id' => $tarea_id]);
            $fila = $stmt->fetch();
            $completados = (int) ($fila['completados'] ?? 0);

            $progreso = (int) round(($completados / $totalRequisitos) * 100);
            if ($progreso <= 0) {
                $estado = 'pendiente';
            } elseif ($progreso >= 100) {
                $estado = 'completada';
            } else {
                $estado = 'en progreso';
            }
        }

        $sql = "UPDATE $this->tabla SET estado = :estado, progreso = :progreso WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'estado' => $estado,
            'progreso' => $progreso,
            'id' => $tarea_id,
        ]);

        return ['estado' => $estado, 'progreso' => $progreso];
    }

    public function actualizar($id, $titulo, $descripcion, $estado, $progreso,
    $fecha_entrega, $usuario_id, $area_id) {
        $sql = "UPDATE $this->tabla SET
            titulo = :titulo, descripcion = :descripcion, estado = :estado, progreso = :progreso,
            fecha_entrega = :fecha_entrega, usuario_id = :usuario_id, area_id = :area_id
            WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'estado' => $estado,
            'progreso' => $progreso,
            'fecha_entrega' => $fecha_entrega,
            'usuario_id' => $usuario_id,
            'area_id' => $area_id,
            'id' => $id
        ]);
    }

    public function eliminar($id) {
        $sql = "DELETE FROM $this->tabla WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    public function getLastInsertId() {
        return $this->db->lastInsertId();
    }
}

?>