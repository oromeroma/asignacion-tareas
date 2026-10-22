<?php require_once __DIR__ . '/../../models/Seguridad.php'; Seguridad::iniciarSesion(); ?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php?controlador=Tarea&accion=panel<?= ($_SESSION['usuario_rol'] == 'gerente' ? 'Gerente' : 'Empleado') ?>">ICG Tareas</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($_SESSION['usuario_rol'] == 'gerente'): ?>
                    <li class="nav-item">
                    <a class="nav-link" href="index.php?controlador=Tarea&accion=panelGerente">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?controlador=Tarea&accion=crearTarea">Crear Tarea</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?controlador=Usuario&accion=listarUsuarios">Usuarios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?controlador=Historial&accion=verHistorial">Historial</a>
                    </li>
                <?php elseif ($_SESSION['usuario_rol'] == 'empleado'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?controlador=Tarea&accion=panelEmpleado">Inicio</a>
                    </li>
                <?php endif; ?>
            </ul>
            <?php if (isset($_SESSION['usuario_nombre'])): ?>
                <span class="navbar-text me-3">
                    Bienvenido, <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>
                </span>
                <form action="index.php?controlador=Auth&accion=logout" method="POST" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-outline-light btn-sm" type="submit">Cerrar Sesión</button>
                </form>
            <?php else: ?>
                <a class="btn btn-outline-light btn-sm" href="index.php?controlador=Auth&accion=login">Iniciar Sesión</a>
            <?php endif; ?>
        </div>
    </div>
</nav>