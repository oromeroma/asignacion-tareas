<?php require_once __DIR__ . '/../../models/Seguridad.php'; Seguridad::iniciarSesion(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Usuarios - ICG Tareas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/icg-theme.css">
</head>
<body class="app-body">
    <?php include __DIR__ . '/../shared/navbar.php'; ?>
    <div class="container mt-4 page-shell">
        <div class="page-header">
            <div class="page-header__title">
                <h2>Gestión de Usuarios</h2>
            </div>
            <div class="page-header__actions">
                <a href="index.php?controlador=Usuario&accion=crearUsuario" class="btn btn-primary">Nuevo Usuario</a>
            </div>
        </div>

        <?php if (!empty($_GET['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>

        <?php if (!empty($_GET['error'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Área</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?= htmlspecialchars($usuario['id']) ?></td>
                            <td><?= htmlspecialchars($usuario['nombre']) ?></td>
                            <td><?= htmlspecialchars($usuario['email']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars(ucfirst($usuario['rol'])) ?></span></td>
                            <td><?= htmlspecialchars($usuario['area'] ?? 'N/A') ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="index.php?controlador=Usuario&accion=editarUsuario&id=<?= htmlspecialchars($usuario['id'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-warning">Editar</a>
                                    <?php if ($usuario['id'] != $_SESSION['usuario_id']): // No permitir que un usuario se elimine a sí mismo ?>
                                        <form action="index.php?controlador=Usuario&accion=eliminarUsuario" method="POST" class="d-inline" onsubmit="return confirm('¿Estás seguro de que quieres eliminar a este usuario?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($usuario['id'], ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (isset($totalPaginas) && $totalPaginas > 1): ?>
            <nav aria-label="Navegación de usuarios" class="mt-3">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= ($pagina <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link" href="index.php?controlador=Usuario&accion=listarUsuarios&pagina=<?= $pagina - 1 ?>">Anterior</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                        <li class="page-item <?= ($i === $pagina) ? 'active' : '' ?>">
                            <a class="page-link" href="index.php?controlador=Usuario&accion=listarUsuarios&pagina=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= ($pagina >= $totalPaginas) ? 'disabled' : '' ?>">
                        <a class="page-link" href="index.php?controlador=Usuario&accion=listarUsuarios&pagina=<?= $pagina + 1 ?>">Siguiente</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>