<?php

require_once __DIR__ . '/../config/config.php';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $tablaExiste = $pdo->query("SHOW TABLES LIKE 'tarea_requisitos'")->fetch();
    if (!$tablaExiste) {
        $pdo->exec("CREATE TABLE tarea_requisitos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tarea_id INT NOT NULL,
            nombre VARCHAR(255) NOT NULL,
            orden INT NOT NULL DEFAULT 0,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_tarea_requisito (tarea_id, nombre),
            CONSTRAINT fk_tarea_requisitos_tarea
                FOREIGN KEY (tarea_id)
                REFERENCES tareas(id)
                ON DELETE CASCADE
        )");
    }

    $columnaExiste = $pdo->query("SHOW COLUMNS FROM archivos_tarea LIKE 'requisito_id'")->fetch();
    if (!$columnaExiste) {
        $pdo->exec("ALTER TABLE archivos_tarea ADD COLUMN requisito_id INT NULL AFTER usuario_id");
    }

    $fkExiste = $pdo->query("SELECT CONSTRAINT_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'archivos_tarea'
            AND COLUMN_NAME = 'requisito_id'
            AND REFERENCED_TABLE_NAME = 'tarea_requisitos'")->fetch();
    if (!$fkExiste) {
        $pdo->exec("ALTER TABLE archivos_tarea
            ADD CONSTRAINT fk_archivos_requisito
            FOREIGN KEY (requisito_id)
            REFERENCES tarea_requisitos(id)
            ON DELETE SET NULL");
    }

    echo "Migración de requisitos aplicada correctamente.\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
