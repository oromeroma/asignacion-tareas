<?php require_once __DIR__ . '/../../models/Seguridad.php'; Seguridad::iniciarSesion(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Empleado -ICG Tareas</title>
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
                <h2>Bienvenido, <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Empleado') ?> (Empleado)</h2>
            </div>
        </div>
        <?php if (!empty($_GET['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>

        <div class="page-header">
            <div class="page-header__title">
                <h4>Tareas Asignadas</h4>
            </div>
        </div>

        <?php if (!empty($tareas)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Progreso</th>
                            <th>Fecha de Entrega</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tareas as $tarea): ?>
                            <tr>
                                <td><?= htmlspecialchars($tarea['titulo']) ?></td>
                                <td><?= htmlspecialchars($tarea['descripcion']) ?></td>
                                <td>
                                    <span class="badge
                                    <?php
                                    echo $tarea['estado'] == 'pendiente' ? 'bg-warning' : ($tarea['estado'] == 'en progreso' ? 'bg-info' : ($tarea['estado'] == 'completada' ? 'bg-success' : 'bg-secondary')); ?>"><?= htmlspecialchars(ucfirst($tarea['estado'])) ?></span>
                                </td>
                                <td>
                                    <div class="progress" style="height: 18px;">
                                        <div class="progress-bar" role="progressbar" style="width: <?= intval($tarea['progreso']) ?>%;" aria-valuenow="<?= intval($tarea['progreso']) ?>" aria-valuemin="0" aria-valuemax="100"><?= intval($tarea['progreso']) ?>%</div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($tarea['fecha_entrega']))) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="index.php?controlador=Archivo&accion=verTareaArchivos&id=<?= $tarea['id'] ?>" class="btn btn-sm btn-outline-primary">Archivos</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">No hay tareas asignadas.</div>
        <?php endif; ?>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>