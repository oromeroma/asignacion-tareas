<?php
/**
 * Script CLI para registrar el primer usuario gerente.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

$clave = getenv('ICG_ADMIN_INITIAL_PASSWORD') ?: getenv('ICG_ADMIN_PASSWORD');
if ($clave === false || trim($clave) === '') {
    fwrite(STDERR, "Debes definir la variable de entorno ICG_ADMIN_INITIAL_PASSWORD o ICG_ADMIN_PASSWORD antes de ejecutar este seed.\n");
    exit(1);
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );

    $nombre = getenv('ICG_ADMIN_NAME') ?: 'Administrador General';
    $email = getenv('ICG_ADMIN_EMAIL') ?: 'admin@icg.com';
    $rol = 'gerente';
    $hash = password_hash($clave, PASSWORD_DEFAULT);

    // Prevenir duplicados
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        echo "El usuario administrador ya se encuentra registrado.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$nombre, $email, $hash, $rol])) {
            echo "Usuario gerente creado exitosamente.\n";
            echo "Email: $email\n";
        }
    }
} catch (PDOException $e) {
    fwrite(STDERR, "No fue posible crear el usuario gerente.\n");
    echo "Error detectado: " . $e->getMessage() . "\n";
    error_log('Error en seed_admin: ' . $e->getMessage());
    exit(1);
}
?>