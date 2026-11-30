<?php
require_once __DIR__ . '/../../models/Seguridad.php';
Seguridad::iniciarSesion();

$urlVolver = ($_SESSION['usuario_rol'] ?? '') === 'gerente'
    ? 'index.php?controlador=Tarea&accion=panelGerente'
    : 'index.php?controlador=Tarea&accion=panelEmpleado';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archivos de la tarea - ICG Tareas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/icg-theme.css">
</head>
<body class="app-body">
    <?php include __DIR__ . '/navbar.php'; ?>
    <div class="container mt-4 pb-4 page-shell">
        <div class="page-header">
            <div class="page-header__title">
                <h2>Archivos de la tarea</h2>
                <p class="text-muted mb-0"><?= htmlspecialchars($tarea['titulo'] ?? 'Tarea') ?></p>
            </div>
            <div class="page-header__actions">
                <a href="<?= $urlVolver ?>" class="btn btn-secondary">Volver</a>
            </div>
        </div>

        <?php if (!empty($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_GET['success']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
        <?php endif; ?>
        <?php if (!empty($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($_GET['error']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Subir archivos</h5>
                <p class="text-muted">El progreso y el estado se calculan automáticamente según los requisitos definidos para esta tarea.</p>
                <?php require __DIR__ . '/subir_archivos_tarea.php'; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Archivos adjuntos</h5>
                <?php if (empty($archivos)): ?>
                    <p class="text-muted mb-0">Aún no hay archivos asociados a esta tarea.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Archivo</th>
                                    <th>Subido por</th>
                                    <th>Tipo</th>
                                    <th>Tamaño</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($archivos as $archivo): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($archivo['nombre_original']) ?></td>
                                        <td>
                                            <div><?= htmlspecialchars($archivo['usuario_nombre'] ?? 'Usuario no disponible') ?></div>
                                            <span class="badge <?= ($archivo['usuario_rol'] ?? '') === 'gerente' ? 'bg-primary' : 'bg-secondary' ?>"><?= htmlspecialchars(ucfirst($archivo['usuario_rol'] ?? 'desconocido')) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars(strtoupper($archivo['extension_original'])) ?></td>
                                        <td><?= htmlspecialchars(number_format($archivo['tamano'] / 1024, 2)) ?> KB</td>
                                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($archivo['fecha_subida']))) ?></td>
                                        <td>
                                            <a href="index.php?controlador=Archivo&accion=verArchivo&id=<?= (int) $archivo['id'] ?>" class="btn btn-sm btn-primary" target="_blank">Ver</a>
                                            <a href="index.php?controlador=Archivo&accion=descargarArchivo&id=<?= (int) $archivo['id'] ?>&formato=original" class="btn btn-sm btn-outline-secondary">Descargar</a>
                                            <a href="index.php?controlador=Archivo&accion=descargarArchivo&id=<?= (int) $archivo['id'] ?>&formato=pdf" class="btn btn-sm btn-outline-info">PDF</a>
                                            <a href="index.php?controlador=Archivo&accion=descargarArchivo&id=<?= (int) $archivo['id'] ?>&formato=docx" class="btn btn-sm btn-outline-dark">DOCX</a>
                                            <form action="index.php?controlador=Archivo&accion=eliminarArchivo" method="POST" class="d-inline form-eliminar-archivo" data-nombre="<?= htmlspecialchars($archivo['nombre_original'], ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('¿Deseas eliminar este archivo? Se desvinculará y eliminará físicamente del servidor.');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="id" value="<?= (int) $archivo['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/validar.js?v=7"></script>
</body>
</html>
