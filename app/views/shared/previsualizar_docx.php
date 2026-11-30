<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Documento Word - <?= htmlspecialchars($archivo['nombre_original'] ?? 'Documento', ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; background: #525659; margin: 0; padding: 24px 16px; color: #1f2937; }
        main { max-width: 920px; margin: 0 auto; background: #fff; border: 1px solid #dee2e6; border-radius: 12px; padding: 24px; box-shadow: 0 8px 24px rgba(0,0,0,0.25); }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
        a { color: #0d6efd; text-decoration: none; }
        .btn-descargar { display: inline-block; padding: 10px 16px; border-radius: 8px; background: #0d6efd; color: #fff; text-decoration: none; font-weight: 500; }
        .btn-descargar:hover { background: #0b5ed7; }
        .box { padding: 32px 16px; border: 1px solid #e9ecef; border-radius: 10px; line-height: 1.6; background: #f8f9fa; text-align: center; }
        .estado { color: #6c757d; font-size: .95rem; }
    </style>
</head>
<body>
<main>
    <div class="toolbar">
        <div><strong>Documento Word</strong><div class="estado"><?= htmlspecialchars($archivo['nombre_original'] ?? '', ENT_QUOTES, 'UTF-8') ?></div></div>
        <a class="btn-descargar" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">Descargar archivo original</a>
    </div>
    <div class="box">
        <p class="estado mb-2">Este documento se encuentra almacenado de forma íntegra en su formato original (.docx).</p>
        <p class="estado">Puedes <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">descargar el archivo original</a> para visualizarlo con formato completo en Microsoft Word.</p>
    </div>
</main>
</body>
</html>