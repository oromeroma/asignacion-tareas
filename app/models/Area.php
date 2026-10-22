<?php

require_once __DIR__ . '/Conexion.php';

class Area {
    private $db;
    private $tabla = "areas";

    public function __construct() {
        $this->db = Conexion::getInstancia()->getConexion();
    }

    public function obtenerTodas() {
        $sql = "SELECT id, nombre FROM $this->tabla ORDER BY nombre";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenerPorId($id) {
        $sql = "SELECT id, nombre FROM $this->tabla WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function crear($nombre) {
        $sql = "INSERT INTO $this->tabla (nombre) VALUES (:nombre)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['nombre' => $nombre]);
    }

    public function actualizar($id, $nombre) {
        $sql = "UPDATE $this->tabla SET nombre = :nombre WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['nombre' => $nombre, 'id' => $id]);
    }
}

?>