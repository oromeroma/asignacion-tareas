<?php require_once __DIR__ . '/../../models/Seguridad.php'; Seguridad::iniciarSesion(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle tarea eliminada</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/icg-theme.css">
</head>
<body class="app-body">
    <?php include __DIR__ . '/../shared/navbar.php'; ?>
    <div class="container mt-4 pb-4 page-shell">
        <h2>Detalle de tarea eliminada</h2>
        <div class="card mb-4">
            <div class="card-body">
                <p><strong>Título:</strong> <?= htmlspecialchars($tarea['titulo']) ?></p>
                <p><strong>Descripción:</strong> <?= htmlspecialchars($tarea['descripcion']) ?></p>
                <p><strong>Responsable:</strong> <?= htmlspecialchars($tarea['usuario_nombre']) ?></p>
                <p><strong>Área:</strong> <?= htmlspecialchars($tarea['area_nombre']) ?></p>
                <p><strong>Estado:</strong> <?= htmlspecialchars($tarea['estado']) ?></p>
                <p><strong>Progreso:</strong> <?= (int) $tarea['progreso'] ?>%</p>
                <p><strong>Fecha entrega:</strong> <?= htmlspecialchars(date('d/m/Y H:i', strtotime($tarea['fecha_entrega']))) ?></p>
                <p><strong>Fecha eliminación:</strong> <?= htmlspecialchars(date('d/m/Y H:i', strtotime($tarea['eliminado_en']))) ?></p>
                <p><strong>Eliminada por:</strong> <?= htmlspecialchars($tarea['eliminado_por_nombre'] ?? 'N/A') ?></p>
            </div>
        </div>

        <h4>Archivos asociados</h4>
        <?php if (empty($archivos)): ?>
            <p class="text-muted">No hay archivos asociados a esta tarea eliminada.</p>
        <?php else: ?>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Tamaño</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($archivos as $archivo): ?>
                        <tr>
                            <td><?= htmlspecialchars($archivo['nombre_original']) ?></td>
                            <td><?= htmlspecialchars(strtoupper($archivo['extension_original'])) ?></td>
                            <td><?= htmlspecialchars(number_format($archivo['tamano'] / 1024, 2)) ?> KB</td>
                            <td>
                                <a href="index.php?controlador=Archivo&accion=verArchivo&id=<?= (int) $archivo['id'] ?>" target="_blank" class="btn btn-sm btn-primary">Ver</a>
                                <a href="index.php?controlador=Archivo&accion=descargarArchivo&id=<?= (int) $archivo['id'] ?>&formato=original" class="btn btn-sm btn-outline-secondary">Descargar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <a href="index.php?controlador=Tarea&accion=tareasEliminadas" class="btn btn-secondary">Volver</a>
    </div>
</body>
</html>
