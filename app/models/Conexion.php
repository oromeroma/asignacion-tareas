<?php

require_once __DIR__ . '/../../config/config.php';

class Conexion {
    private static $instancia = null;
    private $conexion;

    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->conexion = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        } catch (PDOException $e) {
            error_log('Error de conexión a la base de datos: ' . $e->getMessage());
            throw new RuntimeException('No fue posible conectar con la base de datos.', 500, $e);
        }

        try {
            $zonaHoraria = new DateTimeZone(APP_TIMEZONE);
            $offset = (new DateTimeImmutable('now', $zonaHoraria))->format('P');
            $this->conexion->exec('SET time_zone = ' . $this->conexion->quote($offset));
        } catch (Throwable $e) {
            error_log('Error al configurar la zona horaria de MySQL: ' . $e->getMessage());
            throw new RuntimeException('No fue posible inicializar la configuración de fecha y hora.', 500, $e);
        }
    }

    public static function getInstancia() {
        if (self::$instancia === null) {
            self::$instancia = new Conexion();
        }
        return self::$instancia;
    }

    public function getConexion() {
        return $this->conexion;
    }

    public function iniciarTransaccion() {
        if (!$this->conexion->inTransaction()) {
            return $this->conexion->beginTransaction();
        }
        return true;
    }

    public function confirmarTransaccion() {
        if ($this->conexion->inTransaction()) {
            return $this->conexion->commit();
        }
        return true;
    }

    public function cancelarTransaccion() {
        if ($this->conexion->inTransaction()) {
            $this->conexion->rollBack();
        }
    }
}

?>