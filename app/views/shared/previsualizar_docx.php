<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Documento Word</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8f9fa; margin: 0; padding: 24px; color: #1f2937; }
        main { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #dee2e6; border-radius: 12px; padding: 24px; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
        a { color: #0d6efd; text-decoration: none; }
        .toolbar a { display: inline-block; padding: 10px 14px; border-radius: 8px; background: #0d6efd; color: #fff; }
        .box { padding: 20px; border: 1px solid #e9ecef; border-radius: 10px; line-height: 1.6; background: #fff; }
        .estado { color: #6c757d; font-size: .95rem; }
    </style>
</head>
<body>
<main>
    <div class="toolbar">
        <div><strong>Documento original</strong><div class="estado"><?= htmlspecialchars($archivo['nombre_original'], ENT_QUOTES, 'UTF-8') ?></div></div>
        <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">Descargar archivo</a>
    </div>
    <div class="box" aria-live="polite">
        <p>Este documento se conserva en su formato original y no se transforma a HTML ni se reescribe durante la subida.</p>
        <p>Para mantener el formato de Word intacto, se recomienda descargar el archivo original desde el botón superior.</p>
    </div>
</main>
</body>
</html>
