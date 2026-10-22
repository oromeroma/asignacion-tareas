<form action="index.php?controlador=Archivo&amp;accion=subirArchivos" method="POST" enctype="multipart/form-data" data-file-upload-form>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Seguridad::tokenCSRF(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="tarea_id" value="<?= htmlspecialchars((string) ($tarea['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

    <?php if (!empty($requisitos)): ?>
        <?php foreach ($requisitos as $requisito): ?>
            <div class="border rounded p-3 mb-3">
                <label class="form-label fw-semibold"><?= htmlspecialchars($requisito['nombre']) ?></label>
                <input type="file" name="archivos[<?= (int) $requisito['id'] ?>][]" class="form-control" multiple data-file-upload-input accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png,image/gif,image/webp">
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <input type="file" name="archivos[]" class="form-control mb-3" multiple data-file-upload-input accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png,image/gif,image/webp">
        <div class="alert alert-secondary mb-3">Esta tarea no tiene requisitos de archivo; se considera completada automáticamente.</div>
    <?php endif; ?>

    <div class="alert alert-danger d-none" role="alert" data-file-upload-error></div>
    <div class="mb-3 small text-muted" role="status" aria-live="polite" data-file-upload-status>Selecciona uno o más archivos para revisarlos antes de subirlos.</div>
</form>
<noscript><div class="alert alert-warning">Activa JavaScript para validar y previsualizar los archivos antes de subirlos.</div></noscript>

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

<script src="assets/js/vendor/jszip.min.js"></script>
<script src="assets/js/vendor/docx-preview.min.js"></script>
<script src="assets/js/previsualizar-archivos.js?v=3"></script>
