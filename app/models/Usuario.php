<?php

require_once __DIR__ . '/Conexion.php';

class Usuario {
    private $db;
    private $tabla = "usuarios";
    
    public function __construct() {
        $this->db = Conexion::getInstancia()->getConexion();
    }

    public function contarTodos(): int {
        $sql = "SELECT COUNT(*) as total FROM $this->tabla";
        $stmt = $this->db->query($sql);
        $fila = $stmt->fetch();
        return (int) ($fila['total'] ?? 0);
    }

    public function obtenerTodos(?int $limite = null, ?int $offset = null) {
        $sql = "SELECT u.id, u.nombre, u.email, u.rol, u.area_id, a.nombre as area
            FROM $this->tabla u
            LEFT JOIN areas a ON u.area_id = a.id
            ORDER BY u.nombre";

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

    public function obtenerAsignables() {
        $sql = "SELECT u.id, u.nombre, u.email, u.rol, u.area_id, a.nombre as area
            FROM $this->tabla u
            LEFT JOIN areas a ON u.area_id = a.id
            WHERE u.rol = 'empleado'
            ORDER BY u.nombre";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenerAsignablesPorArea($areaParam) {
        if (is_numeric($areaParam) && (int) $areaParam > 0) {
            $sql = "SELECT u.id, u.nombre, u.email, u.rol, u.area_id, a.nombre as area
                FROM $this->tabla u
                LEFT JOIN areas a ON u.area_id = a.id
                WHERE u.rol = 'empleado' AND (u.area_id = :area_id OR a.nombre = :area_nombre)
                ORDER BY u.nombre";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'area_id' => (int) $areaParam,
                'area_nombre' => (string) $areaParam
            ]);
            return $stmt->fetchAll();
        }

        $nombre = trim((string) $areaParam);
        if ($nombre === '') {
            return [];
        }

        $sql = "SELECT u.id, u.nombre, u.email, u.rol, u.area_id, a.nombre as area
            FROM $this->tabla u
            LEFT JOIN areas a ON u.area_id = a.id
            WHERE u.rol = 'empleado' AND LOWER(a.nombre) = LOWER(:area_nombre)
            ORDER BY u.nombre";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['area_nombre' => $nombre]);
        return $stmt->fetchAll();
    }

    public function obtenerAsignablePorId($id) {
        $sql = "SELECT id, nombre, email, rol, area_id
            FROM $this->tabla
            WHERE id = :id AND rol = 'empleado'
            LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function obtenerPorEmail($email) {
        $sql = "SELECT * FROM $this->tabla WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }

    public function obtenerPorId($id) {
        $sql = "SELECT * FROM $this->tabla WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function existeEmail($email) {
        $sql = "SELECT COUNT(*) as total FROM $this->tabla WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $fila = $stmt->fetch();
        return (int)$fila['total'] > 0;
    }

    public function existeAdmin() {
        $sql = "SELECT COUNT(*) as total FROM $this->tabla WHERE rol = :rol";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['rol' => 'gerente']);
        $fila = $stmt->fetch();
        return (int)$fila['total'] > 0;
    }

    public function crear($nombre, $email, $password, $rol, $area_id) {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO  $this->tabla (nombre, email, password_hash, rol, area_id)
            VALUES (:nombre, :email, :password_hash, :rol, :area_id)";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'nombre' => $nombre,
            'email' => $email,
            'password_hash' => $hash,
            'rol' => $rol,
            'area_id' => $area_id,
        ]);
    }

    public function actualizar($id, $nombre, $email, $password = null, $rol, $area_id = null) {
        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE $this->tabla SET
                    nombre = :nombre, email = :email, password_hash = :password_hash,
                    rol = :rol, area_id = :area_id WHERE id = :id";

            $params = [
                'nombre' => $nombre,
                'email' => $email,
                'password_hash' => $hash,
                'rol' => $rol,
                'area_id' => $area_id,
                'id' => $id
            ];
        } else {
            $sql = "UPDATE $this->tabla
            SET nombre = :nombre, email = :email, rol = :rol, area_id = :area_id WHERE id = :id";

            $params = [
                'nombre' => $nombre,
                'email' => $email,
                'rol' => $rol,
                'area_id' => $area_id,
                'id' => $id
            ];
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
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