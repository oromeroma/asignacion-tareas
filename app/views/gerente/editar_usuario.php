<?php require_once __DIR__ . '/../../models/Seguridad.php'; Seguridad::iniciarSesion(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - ICG Tareas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/icg-theme.css">
</head>
<body class="app-body">
    <?php include __DIR__ . '/../shared/navbar.php'; ?>
    <div class="container mt-4 pb-4 page-shell">
        <div class="page-header">
            <div class="page-header__title">
                <h2>Editar Usuario</h2>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php $esPropioPerfil = (int) ($usuario['id'] ?? 0) === (int) ($_SESSION['usuario_id'] ?? 0); ?>
        <form action="index.php?controlador=Usuario&accion=actualizarUsuario" method="POST" class="mt-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= htmlspecialchars($usuario['id']) ?>">
            <?php if ($esPropioPerfil): ?>
                <input type="hidden" name="rol" value="<?= htmlspecialchars($usuario['rol']) ?>">
            <?php endif; ?>
            
            <div class="mb-3">
                <label for="nombre" class="form-label">Nombre Completo</label>
                <input type="text" class="form-control" id="nombre" name="nombre" value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Correo Electrónico</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($usuario['email']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Nueva Contraseña <small class="text-muted">(Dejar en blanco para no cambiar)</small></label>
                <input type="password" class="form-control" id="password" name="password" minlength="8">
            </div>
            <div class="mb-3">
                <label for="rol" class="form-label">Rol del Usuario</label>
                <?php if ($esPropioPerfil): ?>
                    <div class="alert alert-light border mb-2">Tu perfil actual se mantiene como gerente y no puede cambiarse desde esta pantalla.</div>
                <?php endif; ?>
                <select class="form-select" id="rol" name="<?= $esPropioPerfil ? 'rol_ignorado' : 'rol' ?>" required <?= $esPropioPerfil ? 'disabled' : '' ?>>
                    <option value="empleado" <?= $usuario['rol'] == 'empleado' ? 'selected' : '' ?>>Empleado</option>
                    <option value="gerente" <?= $usuario['rol'] == 'gerente' ? 'selected' : '' ?>>Gerente</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="area_id" class="form-label">Área (Opcional)</label>
                <select class="form-select" id="area_id" name="area_id">
                    <option value="">Ninguna / No asignar</option>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= $area['id'] ?>" <?= ($usuario['area_id'] ?? '') == $area['id'] ? 'selected' : '' ?>><?= htmlspecialchars($area['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
                <a href="index.php?controlador=Usuario&accion=listarUsuarios" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>