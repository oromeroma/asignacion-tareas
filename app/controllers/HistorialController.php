<?php

require_once __DIR__ . '/../models/Historial.php';
require_once __DIR__ . '/../models/Seguridad.php';

class HistorialController {
    private $historialModel;

    public function __construct() {
        $this->historialModel = new Historial();
        Seguridad::iniciarSesion();
        $this->validarSesion();
    }

    // Validar que la sesión esta activa y sea el rol de gerente
    private function validarSesion() {
        if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'gerente') {
            header("Location: index.php?controlador=Auth&accion=login");
            exit;
        }
    }

    // Mostrar todo el historial de acciones con paginación
    public function verHistorial() {
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $porPagina = 20;
        $total = $this->historialModel->contarHistorial();
        $totalPaginas = max(1, (int) ceil($total / $porPagina));
        if ($pagina > $totalPaginas) {
            $pagina = $totalPaginas;
        }
        $offset = ($pagina - 1) * $porPagina;
        $historial = $this->historialModel->verHistorial($porPagina, $offset);
        require __DIR__ . '/../views/gerente/historial.php';
    }
}

?>