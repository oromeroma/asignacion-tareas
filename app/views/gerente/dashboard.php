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
                    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_GET['success']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
                <?php endif; ?>
                <?php if (!empty($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($_GET['error']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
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

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th style="width: 25%;">Título</th>
                                <th style="width: 20%;">Empleado Asignado</th>
                                <th style="width: 13%;">Área</th>
                                <th style="width: 13%;">Estado</th>
                                <th style="width: 14%;">Fecha de Entrega</th>
                                <th style="width: 15%;" class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($tareas)): ?>
                                <?php foreach ($tareas as $tarea): ?>
                                    <?php
                                    $nombreEmpleado = !empty($tarea['usuario_nombre']) 
                                        ? $tarea['usuario_nombre'] 
                                        : (!empty($tarea['nombre_empleado']) ? $tarea['nombre_empleado'] : 'Sin asignar');

                                    if ($nombreEmpleado !== 'Sin asignar' && !empty($tarea['usuario_rol'])) {
                                        $nombreEmpleadoCompleto = $nombreEmpleado . ' (' . ucfirst($tarea['usuario_rol']) . ')';
                                    } else {
                                        $nombreEmpleadoCompleto = $nombreEmpleado;
                                    }

                                    $nombreArea = !empty($tarea['area_nombre']) 
                                        ? $tarea['area_nombre'] 
                                        : (!empty($tarea['area']) ? $tarea['area'] : 'Sin área');

                                    $estadoLower = strtolower(trim((string) ($tarea['estado'] ?? 'pendiente')));
                                    $badgeClase = match ($estadoLower) {
                                        'pendiente' => 'bg-warning text-dark',
                                        'en progreso' => 'bg-info text-dark',
                                        'completada' => 'bg-success',
                                        default => 'bg-secondary',
                                    };
                                    $estadoTexto = match ($estadoLower) {
                                        'pendiente' => 'Pendiente',
                                        'en progreso' => 'En Progreso',
                                        'completada' => 'Completada',
                                        default => ucfirst($estadoLower),
                                    };
                                    ?>
                                    <tr>
                                        <td class="fw-semibold text-break"><?= htmlspecialchars($tarea['titulo']) ?></td>
                                        <td><?= htmlspecialchars($nombreEmpleadoCompleto) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($nombreArea) ?></span></td>
                                        <td>
                                            <span class="badge <?= $badgeClase ?>"><?= htmlspecialchars($estadoTexto) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($tarea['fecha_entrega']))) ?></td>
                                        <td class="text-center">
                                            <div class="d-flex flex-column flex-md-row justify-content-center align-items-center gap-2 table-actions">
                                                <a href="index.php?controlador=Tarea&accion=editarTarea&id=<?= $tarea['id'] ?>" class="btn btn-sm btn-warning text-nowrap">
                                                    Editar
                                                </a>
                                                <form action="index.php?controlador=Tarea&accion=eliminarTarea" method="POST" class="d-inline m-0 p-0 form-eliminar-tarea" data-tarea-titulo="<?= htmlspecialchars($tarea['titulo'], ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('¿Estás seguro de que deseas eliminar permanentemente esta tarea? Esta acción eliminará la tarea y sus archivos físicos del servidor.');">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="id" value="<?= htmlspecialchars($tarea['id'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="eliminar_archivos" value="eliminar">
                                                    <button type="submit" class="btn btn-sm btn-danger text-nowrap">
                                                        Eliminar
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No hay tareas asignadas.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/validar.js?v=7"></script>
</body>

</html>
