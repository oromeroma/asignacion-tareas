<?php

require_once __DIR__ . '/../app/models/Seguridad.php';
Seguridad::iniciarSesion();

// 1. Lista blanca de controladores y acciones permitidos para mayor seguridad.
$controladoresPermitidos = ['Auth', 'Tarea', 'Usuario', 'Historial', 'Archivo'];
$accionesPermitidas = [
    'Auth' => ['login', 'logout'],
    'Tarea' => ['panelGerente', 'panelEmpleado', 'crearTarea', 'guardarTarea', 'verHistorial', 'editarTarea', 'guardarEdicionGerente', 'eliminarTarea', 'tareasEliminadas', 'verTareaEliminada', 'empleadosPorArea'],
    'Usuario' => ['listarUsuarios', 'crearUsuario', 'guardarUsuario', 'editarUsuario', 'actualizarUsuario', 'eliminarUsuario'],
    'Historial' => ['verHistorial'],
    'Archivo' => ['verTareaArchivos', 'subirArchivos', 'verArchivo', 'descargarArchivo', 'eliminarArchivo', 'convertirArchivo', 'previsualizarTemporalDocx']
];

// 2. Obtener y validar el controlador. Si no es válido, se usa 'Auth' por defecto.
$controladorNombre = $_GET['controlador'] ?? 'Auth';
if (!in_array($controladorNombre, $controladoresPermitidos)) {
    $controladorNombre = 'Auth';
}

// 3. Obtener y validar la acción. Si no es válida, se usa 'login' por defecto.
$accion = $_GET['accion'] ?? 'login';
if (!isset($accionesPermitidas[$controladorNombre]) || !in_array($accion, $accionesPermitidas[$controladorNombre])) {
    $accion = 'login';
}

$controladorClase = ucfirst($controladorNombre) . 'Controller';
$archivoControlador = __DIR__ . "/../app/controllers/$controladorClase.php";

try {
    if (file_exists($archivoControlador)) {
        require_once $archivoControlador;
        $objControlador = new $controladorClase();

        // El método ya fue validado por la lista blanca, por lo que es seguro llamarlo.
        $objControlador->$accion();
    } else {
        http_response_code(404);
        echo "Página no encontrada.";
        exit;
    }
} catch (Throwable $e) {
    error_log('Error no capturado en la aplicación: ' . $e->getMessage());
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error del Sistema - ICG Tareas</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
        <link rel="stylesheet" href="assets/css/icg-theme.css">
    </head>
    <body class="app-body d-flex align-items-center justify-content-center min-vh-100">
        <div class="card shadow-sm p-4 text-center" style="max-width: 480px; width: 90%;">
            <div class="mb-3 text-danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="bi bi-exclamation-triangle" viewBox="0 0 16 16">
                    <path d="M7.938 2.016A.13.13 0 0 1 8.002 2a.13.13 0 0 1 .063.016.15.15 0 0 1 .054.057l6.857 11.667c.036.06.035.124.002.183a.2.2 0 0 1-.054.06.1.1 0 0 1-.066.017H1.146a.1.1 0 0 1-.066-.017.2.2 0 0 1-.054-.06.18.18 0 0 1 .002-.183L7.884 2.073a.15.15 0 0 1 .054-.057zm1.044-.45a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767z"/>
                    <path d="M7.002 12a1 1 0 1 1 2 0 1 1 0 0 1-2 0zM7.1 5.995a.905.905 0 1 1 1.8 0l-.35 3.507a.552.552 0 0 1-1.1 0z"/>
                </svg>
            </div>
            <h3 class="h4 mb-2">Error en el Servicio</h3>
            <p class="text-muted mb-4">No fue posible completar la operación debido a un problema técnico temporal. Por favor intente más tarde.</p>
            <div>
                <a href="index.php" class="btn btn-primary">Volver al Inicio</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

?>