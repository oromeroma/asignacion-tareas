<?php require_once __DIR__ . '/../../models/Seguridad.php'; Seguridad::iniciarSesion(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tareas Eliminadas - ICG Tareas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/icg-theme.css">
</head>
<body class="app-body">
    <?php include __DIR__ . '/../shared/navbar.php'; ?>
    <div class="container mt-4 pb-4 page-shell">
        <div class="section-toolbar">
            <h2>Tareas eliminadas</h2>
            <a href="index.php?controlador=Tarea&accion=panelGerente" class="btn btn-primary">Volver</a>
        </div>

        <?php if (empty($tareasEliminadas)): ?>
            <div class="alert alert-info">No hay tareas eliminadas registradas.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Estado</th>
                            <th>Responsable</th>
                            <th>Eliminada por</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tareasEliminadas as $tarea): ?>
                            <tr>
                                <td><?= htmlspecialchars($tarea['titulo']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($tarea['estado']) ?></span></td>
                                <td><?= htmlspecialchars($tarea['usuario_nombre']) ?></td>
                                <td><?= htmlspecialchars($tarea['eliminado_por_nombre'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($tarea['eliminado_en']))) ?></td>
                                <td>
                                    <a href="index.php?controlador=Tarea&accion=verTareaEliminada&id=<?= (int) $tarea['id'] ?>" class="btn btn-sm btn-outline-primary">Detalles</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (isset($totalPaginas) && $totalPaginas > 1): ?>
                <nav aria-label="Navegación de tareas eliminadas" class="mt-3">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?= ($pagina <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?controlador=Tarea&accion=tareasEliminadas&pagina=<?= $pagina - 1 ?>">Anterior</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <li class="page-item <?= ($i === $pagina) ? 'active' : '' ?>">
                                <a class="page-link" href="index.php?controlador=Tarea&accion=tareasEliminadas&pagina=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($pagina >= $totalPaginas) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?controlador=Tarea&accion=tareasEliminadas&pagina=<?= $pagina + 1 ?>">Siguiente</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
