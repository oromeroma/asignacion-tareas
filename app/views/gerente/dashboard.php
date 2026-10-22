<?php require_once __DIR__ . '/../../models/Seguridad.php'; Seguridad::iniciarSesion(); ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Gerente - ICG Tareas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/icg-theme.css">
</head>

<body class="app-body">
    <?php include __DIR__ . '/../shared/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../shared/sidebar.php'; ?>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 page-shell">
                <div class="page-header">
                    <div class="page-header__title">
                        <h2>Bienvenido, <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Gerente') ?> (Gerente)</h2>
                    </div>
                </div>
                <?php if (!empty($_GET['success'])): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
                <?php endif; ?>

                <div class="page-header">
                    <div class="page-header__title">
                        <h4>Listado de Tareas</h4>
                    </div>
                    <div class="page-header__actions">
                        <a href="index.php?controlador=Tarea&accion=tareasEliminadas" class="btn btn-outline-secondary">Tareas Eliminadas</a>
                        <a href="index.php?controlador=Tarea&accion=crearTarea" class="btn btn-primary">Crear Tarea</a>
                    </div>
                </div>

                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Empleado Asignado</th>
                            <th>Área</th>
                            <th>Estado</th>
                            <th>Progreso</th>
                            <th>Fecha de Entrega</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($tareas)): ?>
                            <?php foreach ($tareas as $tarea): ?>
                                <tr>
                                    <td><?= htmlspecialchars($tarea['titulo']) ?></td>
                                    <td><?= htmlspecialchars($tarea['nombre_empleado']) ?></td>
                                    <td><?= htmlspecialchars($tarea['area']) ?></td>
                                    <td>
                                        <span class="badge
                                    <?php
                                    echo $tarea['estado'] == 'pendiente' ? 'bg-warning' : ($tarea['estado'] == 'en progreso' ? 'bg-info' : ($tarea['estado'] == 'completada' ? 'bg-success' : 'bg-secondary')); ?>"><?= htmlspecialchars($tarea['estado']) ?></span>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 18px;">
                                            <div class="progress-bar" role="progressbar" style="width: <?= intval($tarea['progreso']) ?>%;" aria-valuenow="<?= $tarea['progreso'] ?>" aria-valuemin="0" aria-valuemax="100"><?= intval($tarea['progreso']) ?>%</div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($tarea['fecha_entrega']))) ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="index.php?controlador=Archivo&accion=verTareaArchivos&id=<?= $tarea['id'] ?>" class="btn btn-sm btn-outline-primary">Archivos</a>
                                            <a href="index.php?controlador=Tarea&accion=editarTarea&id=<?= $tarea['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                                            <form action="index.php?controlador=Tarea&accion=eliminarTarea" method="POST" class="d-inline" onsubmit="return confirm('¿Estás seguro de que quieres eliminar esta tarea? Las tareas eliminadas se conservarán en el historial y podrás decidir si conservar o eliminar sus archivos.');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="id" value="<?= htmlspecialchars($tarea['id'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="eliminar_archivos" value="conservar">
                                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No hay tareas asignadas.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>