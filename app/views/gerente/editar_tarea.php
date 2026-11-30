<?php require_once __DIR__ . '/../../models/Seguridad.php'; Seguridad::iniciarSesion(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Tarea - ICG Tareas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/icg-theme.css">
</head>
<body class="app-body">
    <?php include __DIR__ . '/../shared/navbar.php'; ?>
    <div class="container mt-4 pb-4 page-shell">
        <div class="page-header">
            <div class="page-header__title">
                <h2>Editar Tarea</h2>
            </div>
        </div>

        <div id="alerta-formulario" class="alert d-none mb-3" role="alert" data-alert-container></div>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="index.php?controlador=Tarea&accion=guardarEdicionGerente" method="POST" id="formEditarTarea" class="needs-validation" enctype="multipart/form-data" data-file-upload-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= htmlspecialchars($tarea['id']) ?>">

            <div class="mb-3">
                <label for="titulo" class="form-label">Título</label>
                <input type="text" class="form-control" id="titulo" name="titulo" required maxlength="150" value="<?= htmlspecialchars($tarea['titulo']) ?>">
            </div>
            <div class="mb-3">
                <label for="descripcion" class="form-label">Descripción</label>
                <textarea name="descripcion" class="form-control" id="descripcion" rows="4" required><?= htmlspecialchars($tarea['descripcion']) ?></textarea>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="fecha_entrega" class="form-label">Fecha de Entrega</label>
                    <input type="date" class="form-control" id="fecha_entrega" name="fecha_entrega" required
                        value="<?= htmlspecialchars(date('Y-m-d', strtotime($tarea['fecha_entrega']))) ?>"
                        data-fecha-original="<?= htmlspecialchars(date('Y-m-d', strtotime($tarea['fecha_entrega']))) ?>">
                </div>
                <div class="col-md-6">
                    <label for="hora_entrega" class="form-label">Hora de Entrega</label>
                    <input type="time" class="form-control" id="hora_entrega" name="hora_entrega" required step="60"
                        value="<?= htmlspecialchars(date('H:i', strtotime($tarea['fecha_entrega']))) ?>"
                        data-hora-original="<?= htmlspecialchars(date('H:i', strtotime($tarea['fecha_entrega']))) ?>">
                </div>
            </div>
            <div class="mb-3">
                <label for="requisitos_archivos" class="form-label">Archivos requeridos para completar la tarea (uno por línea)</label>
                <textarea class="form-control" id="requisitos_archivos" name="requisitos_archivos" rows="4" placeholder="Ejemplo: Informe Word&#10;Informe PDF&#10;Evidencias"><?php
                    if (!empty($requisitosActuales)) {
                        $nombresReq = array_map(function ($r) {
                            return trim($r['nombre']);
                        }, $requisitosActuales);
                        echo htmlspecialchars(implode("\n", $nombresReq), ENT_QUOTES, 'UTF-8');
                    }
                ?></textarea>
                <div class="form-text">Si este campo queda vacío, la tarea se considera sin requisitos de archivo y se marcará como completada automáticamente.</div>
            </div>
            <div class="mb-3">
                <label for="area_id" class="form-label">Área</label>
                <select class="form-select" id="area_id" name="area_id" required>
                    <option value="">Seleccione un área</option>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= $area['id'] ?>" data-nombre="<?= htmlspecialchars($area['nombre']) ?>" data-area-id="<?= $area['id'] ?>" <?= ($tarea['area_id'] ?? '') == $area['id'] ? 'selected' : '' ?>><?= htmlspecialchars($area['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="usuario_id" class="form-label">Asignar Empleado</label>
                <select class="form-select" id="usuario_id" name="usuario_id" required data-selected-id="<?= htmlspecialchars((string) ($tarea['usuario_id'] ?? '')) ?>">
                    <option value="">Seleccione un usuario</option>
                    <?php foreach ($usuarios as $usuario): ?>
                        <option value="<?= $usuario['id'] ?>" data-area-id="<?= $usuario['area_id'] ?>" data-area-nombre="<?= htmlspecialchars($usuario['area'] ?? '') ?>" <?= ($tarea['usuario_id'] ?? '') == $usuario['id'] ? 'selected' : '' ?>><?= htmlspecialchars($usuario['nombre']) ?> (<?= htmlspecialchars(ucfirst($usuario['rol'])) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text text-muted" id="usuario_id_ayuda">Seleccione un área para ver los empleados disponibles.</div>
                <script id="catalogo-empleados" type="application/json">
                <?= json_encode(array_map(function($u) {
                    return [
                        'id' => (int) $u['id'],
                        'nombre' => $u['nombre'],
                        'rol' => ucfirst($u['rol']),
                        'area_id' => (int) $u['area_id'],
                        'area_nombre' => $u['area'] ?? ''
                    ];
                }, $usuarios), JSON_UNESCAPED_UNICODE) ?>
                </script>
            </div>
            <div class="mb-3">
                <label for="archivos_tarea" class="form-label">Agregar archivos a la tarea</label>
                <input type="file" class="form-control" id="archivos_tarea" name="archivos[]" multiple data-file-upload-input accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png,image/gif,image/webp">
                <div class="form-text">Puedes añadir archivos nuevos sin salir del formulario. Los archivos existentes se conservan a menos que los elimines explícitamente.</div>
                <div class="alert alert-danger d-none" role="alert" data-file-upload-error></div>
                <div class="mb-3 small text-muted" role="status" aria-live="polite" data-file-upload-status>Selecciona uno o más archivos para revisarlos antes de subirlos.</div>
            </div>

            <div class="modal fade" id="fileUploadPreviewModal" tabindex="-1" aria-labelledby="fileUploadPreviewTitle" aria-hidden="true" data-file-upload-modal>
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="fileUploadPreviewTitle">Previsualizar archivo</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <div class="list-group mb-3" data-file-upload-list aria-label="Archivos seleccionados"></div>
                            <dl class="row mb-3">
                                <dt class="col-sm-3">Archivo</dt>
                                <dd class="col-sm-9 text-break" data-file-upload-name></dd>
                                <dt class="col-sm-3">Tipo detectado</dt>
                                <dd class="col-sm-9 text-break" data-file-upload-type></dd>
                                <dt class="col-sm-3">Tamaño</dt>
                                <dd class="col-sm-9" data-file-upload-size></dd>
                            </dl>
                            <div class="border rounded p-2 bg-light" style="min-height: 320px" data-file-upload-preview aria-live="polite"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-file-upload-cancel>Cancelar</button>
                            <button type="button" class="btn btn-success" data-file-upload-confirm>Confirmar subida</button>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($archivosActuales)): ?>
            <div class="card mb-3" id="seccion-archivos-asociados">
                <div class="card-body">
                    <h5 class="card-title">Archivos actualmente asociados</h5>
                    <div class="list-group list-group-flush" id="lista-archivos-asociados">
                        <?php foreach ($archivosActuales as $archivoActual): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center gap-3" id="archivo-item-<?= (int) $archivoActual['id'] ?>">
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($archivoActual['nombre_original']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars(strtoupper($archivoActual['extension_original'])) ?> · <?= htmlspecialchars(number_format($archivoActual['tamano'] / 1024, 2)) ?> KB</small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="index.php?controlador=Archivo&accion=verArchivo&id=<?= (int) $archivoActual['id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank">Ver</a>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-eliminar-archivo-tarea"
                                        data-id="<?= (int) $archivoActual['id'] ?>"
                                        data-nombre="<?= htmlspecialchars($archivoActual['nombre_original'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-csrf="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>"
                                        data-tarea-id="<?= (int) $tarea['id'] ?>">
                                        Eliminar
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" id="btnActualizarTarea" class="btn btn-primary">Actualizar Tarea</button>
                <a href="index.php?controlador=Tarea&accion=panelGerente" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>

        <?php if (!empty($archivosActuales)): ?>
            <?php foreach ($archivosActuales as $archivoActual): ?>
                <form id="formEliminarArchivo_<?= (int) $archivoActual['id'] ?>" action="index.php?controlador=Archivo&accion=eliminarArchivo" method="POST" class="d-none">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" value="<?= (int) $archivoActual['id'] ?>">
                    <input type="hidden" name="redirect_to" value="index.php?controlador=Tarea&accion=editarTarea&id=<?= (int) $tarea['id'] ?>">
                </form>
            <?php endforeach; ?>
        <?php endif; ?>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="assets/js/previsualizar-archivos.js?v=7"></script>
        <script src="assets/js/validar.js?v=7"></script>
    </div>
</body>
</html>