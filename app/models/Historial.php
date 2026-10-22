<?php

require_once __DIR__ . '/Conexion.php';

class Historial {
    private $db;
    private $tabla = "historial";

    public function __construct() {
        $this->db = Conexion::getInstancia()->getConexion();
    }

    public function registrar($tarea_id = null, $usuario_id = null, $accion = '', $detalle = null, $archivo_id = null, $archivo_nombre = null) {
        $zonaHoraria = new DateTimeZone(APP_TIMEZONE);
        $fecha = (new DateTimeImmutable('now', $zonaHoraria))->format('Y-m-d H:i:s');

        $usuarioNombre = null;
        $usuarioEmail = null;
        if ($usuario_id !== null && $usuario_id !== '') {
            require_once __DIR__ . '/Usuario.php';
            $usuario = (new Usuario())->obtenerPorId($usuario_id);
            if ($usuario) {
                $usuarioNombre = $usuario['nombre'];
                $usuarioEmail = $usuario['email'];
            }
        }

        $tareaTitulo = null;
        if ($tarea_id !== null && $tarea_id !== '') {
            require_once __DIR__ . '/Tarea.php';
            $tarea = (new Tarea())->obtenerPorId($tarea_id);
            if ($tarea) {
                $tareaTitulo = $tarea['titulo'];
            }
        }

        $sql = "INSERT INTO $this->tabla (
                usuario_id, usuario_nombre, usuario_email,
                tarea_id, tarea_titulo,
                archivo_id, archivo_nombre,
                accion, detalle, fecha
            ) VALUES (
                :usuario_id, :usuario_nombre, :usuario_email,
                :tarea_id, :tarea_titulo,
                :archivo_id, :archivo_nombre,
                :accion, :detalle, :fecha
            )";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'usuario_id' => $usuario_id,
            'usuario_nombre' => $usuarioNombre,
            'usuario_email' => $usuarioEmail,
            'tarea_id' => $tarea_id,
            'tarea_titulo' => $tareaTitulo,
            'archivo_id' => $archivo_id,
            'archivo_nombre' => $archivo_nombre,
            'accion' => $accion,
            'detalle' => $detalle,
            'fecha' => $fecha,
        ]);
    }

    public static function traducirAccion(string $accion): string {
        $mapa = [
            'tarea_creada' => 'Tarea creada',
            'tarea_modificada' => 'Tarea modificada',
            'tarea_eliminada' => 'Tarea eliminada',
            'usuario_creado' => 'Usuario creado',
            'usuario_editado' => 'Usuario modificado',
            'usuario_eliminado' => 'Usuario eliminado',
            'archivo_subido' => 'Archivo adjuntado',
            'archivo_eliminado' => 'Archivo eliminado',
            'archivo_descargado' => 'Archivo descargado',
            'progreso_actualizado' => 'Progreso actualizado',
            'estado_actualizado' => 'Estado actualizado',
            'login' => 'Inicio de sesión',
            'logout' => 'Cierre de sesión',
        ];

        $accionNormalizada = trim((string) $accion);
        return $mapa[$accionNormalizada] ?? ucfirst(str_replace('_', ' ', $accionNormalizada) ?: 'Acción');
    }

    public function contarHistorial(): int {
        $sql = "SELECT COUNT(*) AS total FROM $this->tabla";
        $stmt = $this->db->query($sql);
        $fila = $stmt->fetch();
        return (int) ($fila['total'] ?? 0);
    }

    public function verHistorial(?int $limite = null, ?int $offset = null) {
        $sql = "SELECT h.id, h.usuario_id, h.tarea_id, h.archivo_id, h.archivo_nombre,
                       h.accion, h.detalle, h.fecha,
                       COALESCE(u.nombre, h.usuario_nombre, 'Usuario no encontrado') AS usuario_nombre,
                       COALESCE(t.titulo, h.tarea_titulo, 'N/A') AS tarea_titulo
            FROM $this->tabla h
            LEFT JOIN usuarios u ON h.usuario_id = u.id
            LEFT JOIN tareas t ON h.tarea_id = t.id
            ORDER BY h.fecha DESC";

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

    public function obtenerPorTarea($tarea_id) {
        $sql = "SELECT * FROM $this->tabla WHERE tarea_id = :tarea_id ORDER BY fecha DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tarea_id' => $tarea_id]);
        return $stmt->fetchAll();
    }
}

?>