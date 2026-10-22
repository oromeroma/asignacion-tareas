<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Acciones - ICG Tareas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/icg-theme.css">
</head>
<body class="app-body">
    <?php include __DIR__ . '/../shared/navbar.php'; ?>
    <div class="container mt-4 pb-4 page-shell">
        <div class="page-header">
            <div class="page-header__title">
                <h2>Historial de Acciones</h2>
            </div>
        </div>
        <?php if (empty($historial)): ?>
            <div class="empty-state">No hay acciones registradas.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Usuario</th>
                            <th>Tarea</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historial as $accion): ?>
                            <tr>
                                <td><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($accion['fecha']))) ?></td>
                                <td><?= htmlspecialchars($accion['usuario_nombre'] ?? 'Usuario no encontrado') ?></td>
                                <td><?= htmlspecialchars($accion['tarea_titulo'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars(Historial::traducirAccion((string) ($accion['accion'] ?? ''))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (isset($totalPaginas) && $totalPaginas > 1): ?>
                <nav aria-label="Navegación del historial" class="mt-3">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?= ($pagina <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?controlador=Historial&accion=verHistorial&pagina=<?= $pagina - 1 ?>">Anterior</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <li class="page-item <?= ($i === $pagina) ? 'active' : '' ?>">
                                <a class="page-link" href="index.php?controlador=Historial&accion=verHistorial&pagina=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($pagina >= $totalPaginas) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?controlador=Historial&accion=verHistorial&pagina=<?= $pagina + 1 ?>">Siguiente</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

        <div class="form-actions">
            <a href="index.php?controlador=Tarea&accion=panelGerente" class="btn btn-primary">Volver al Panel</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>