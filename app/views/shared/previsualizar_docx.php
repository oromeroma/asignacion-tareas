<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Documento Word</title>
    <style>
        body { font-family: Arial, sans-serif; background: #525659; margin: 0; padding: 24px 16px; color: #1f2937; }
        main { max-width: 920px; margin: 0 auto; background: #fff; border: 1px solid #dee2e6; border-radius: 12px; padding: 24px; box-shadow: 0 8px 24px rgba(0,0,0,0.25); }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
        a { color: #0d6efd; text-decoration: none; }
        .toolbar a { display: inline-block; padding: 10px 14px; border-radius: 8px; background: #0d6efd; color: #fff; }
        .box { padding: 16px; border: 1px solid #e9ecef; border-radius: 10px; line-height: 1.6; background: #f8f9fa; overflow-x: auto; min-height: 400px; display: flex; justify-content: center; }
        .estado { color: #6c757d; font-size: .95rem; }
    </style>
</head>
<body>
<main>
    <div class="toolbar">
        <div><strong>Documento original</strong><div class="estado"><?= htmlspecialchars($archivo['nombre_original'], ENT_QUOTES, 'UTF-8') ?></div></div>
        <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">Descargar archivo</a>
    </div>
    <div id="docx-container" class="box" aria-live="polite">
        <p class="text-muted" id="docx-loading">Cargando vista previa fiel del documento Word...</p>
    </div>
</main>
<script src="assets/js/vendor/jszip.min.js"></script>
<script src="assets/js/vendor/docx-preview.min.js"></script>
<script>
(function() {
    var container = document.getElementById('docx-container');
    var loading = document.getElementById('docx-loading');
    fetch('<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>')
        .then(function(response) {
            if (!response.ok) throw new Error('Error al obtener el archivo');
            return response.arrayBuffer();
        })
        .then(function(buffer) {
            if (typeof docx !== 'undefined' && docx.renderAsync) {
                container.innerHTML = '';
                return docx.renderAsync(buffer, container, null, {
                    className: 'docx',
                    inWrapper: true,
                    ignoreWidth: false,
                    ignoreHeight: false,
                    ignoreFonts: false,
                    breakPages: true,
                    ignoreLastRenderedPageBreak: false,
                    experimental: true,
                    renderDrawings: true,
                    trimXmlDeclaration: true,
                    renderHeaders: true,
                    renderFooters: true,
                    renderFootnotes: true,
                    renderEndnotes: true,
                    useBase64URL: true,
                    renderChanges: false,
                    renderComments: false,
                    renderAltChunks: true,
                    debug: false
                });
            } else {
                throw new Error('Visor no disponible');
            }
        })
        .catch(function(err) {
            container.innerHTML = '<p class="estado">No fue posible renderizar la vista previa en el navegador. Puedes <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">descargar el archivo original</a> para visualizarlo con formato completo.</p>';
        });
})();
</script>
</body>
</html>
