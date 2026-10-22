<div class="col-md-3 col-lg-2 d-none d-md-block sidebar pt-3">
    <ul class="nav flex-column nav-pills mb-auto">
        <?php if ($_SESSION['usuario_rol'] == 'gerente'): ?>
            <li class="nav-item"><a class="nav-link" href="index.php?controlador=Tarea&accion=panelGerente">Inicio</a></li>
            <li class="nav-item"><a class="nav-link" href="index.php?controlador=Tarea&accion=crearTarea">Crear Tarea</a></li>
            <li class="nav-item"><a class="nav-link" href="index.php?controlador=Usuario&accion=listarUsuarios">Usuarios</a></li>
            <li class="nav-item"><a class="nav-link" href="index.php?controlador=Historial&accion=verHistorial">Historial</a></li>
            <li class="nav-item"><a class="nav-link" href="index.php?controlador=Tarea&accion=tareasEliminadas">Tareas Eliminadas</a></li>
        <?php elseif ($_SESSION['usuario_rol'] == 'empleado'): ?>
            <li class="nav-item"><a class="nav-link" href="index.php?controlador=Tarea&accion=panelEmpleado">Mis Tareas</a></li>
        <?php endif; ?>
    </ul>
</div>