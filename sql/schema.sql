CREATE DATABASE IF NOT EXISTS icg_tareas;
USE icg_tareas;


-- =========================================================
-- TABLA: AREAS
-- =========================================================

CREATE TABLE areas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);


-- =========================================================
-- TABLA: USUARIOS
-- =========================================================

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,

    rol ENUM('gerente', 'empleado')
        NOT NULL DEFAULT 'empleado',

    area_id INT NULL,

    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_usuarios_area
        FOREIGN KEY (area_id)
        REFERENCES areas(id)
        ON DELETE SET NULL
);


-- =========================================================
-- TABLA: TAREAS
-- =========================================================

CREATE TABLE tareas (
    id INT AUTO_INCREMENT PRIMARY KEY,

    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NOT NULL,

    estado ENUM(
        'pendiente',
        'en progreso',
        'completada'
    ) DEFAULT 'pendiente',

    progreso INT DEFAULT 0
        CHECK (progreso >= 0 AND progreso <= 100),

    fecha_entrega DATETIME NOT NULL,

    usuario_id INT NOT NULL,
    area_id INT NOT NULL,

    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_tareas_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_tareas_area
        FOREIGN KEY (area_id)
        REFERENCES areas(id)
        ON DELETE RESTRICT,

    INDEX idx_tareas_usuario_fecha (usuario_id, fecha_entrega),
    INDEX idx_tareas_area (area_id)
);


-- =========================================================
-- TABLA: REQUISITOS DE ARCHIVOS POR TAREA
-- =========================================================

CREATE TABLE tarea_requisitos (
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
);


-- =========================================================
-- TABLA: ARCHIVOS DE TAREAS
-- =========================================================

CREATE TABLE archivos_tarea (
    id INT AUTO_INCREMENT PRIMARY KEY,

    tarea_id INT NOT NULL,
    usuario_id INT NOT NULL,
    requisito_id INT NULL,

    nombre_original VARCHAR(255) NOT NULL,
    nombre_guardado VARCHAR(255) NOT NULL,

    ruta VARCHAR(500) NOT NULL,

    extension_original VARCHAR(10) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,

    tamano BIGINT UNSIGNED NOT NULL,

    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_archivos_tarea
        FOREIGN KEY (tarea_id)
        REFERENCES tareas(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_archivos_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_archivos_requisito
        FOREIGN KEY (requisito_id)
        REFERENCES tarea_requisitos(id)
        ON DELETE SET NULL,

    INDEX idx_archivos_tarea_requisito (tarea_id, requisito_id)
);


-- =========================================================
-- TABLA: TAREAS ELIMINADAS
-- =========================================================

CREATE TABLE tareas_eliminadas (
    id INT AUTO_INCREMENT PRIMARY KEY,

    tarea_original_id INT NULL,

    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NOT NULL,

    estado ENUM(
        'pendiente',
        'en progreso',
        'completada'
    ) NOT NULL,

    progreso INT NOT NULL,

    fecha_entrega DATETIME NOT NULL,

    usuario_id INT NULL,
    usuario_nombre VARCHAR(100) NOT NULL,

    area_id INT NULL,
    area_nombre VARCHAR(100) NOT NULL,

    creado_en DATETIME NOT NULL,

    eliminado_por INT NULL,
    eliminado_por_nombre VARCHAR(100) NULL,

    eliminado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_tareas_eliminadas_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_tareas_eliminadas_eliminador
        FOREIGN KEY (eliminado_por)
        REFERENCES usuarios(id)
        ON DELETE SET NULL
);


-- =========================================================
-- TABLA: ARCHIVOS DE TAREAS ELIMINADAS
-- =========================================================

CREATE TABLE archivos_tarea_eliminada (
    id INT AUTO_INCREMENT PRIMARY KEY,

    tarea_eliminada_id INT NOT NULL,

    usuario_id INT NULL,
    usuario_nombre VARCHAR(100) NOT NULL,

    nombre_original VARCHAR(255) NOT NULL,
    nombre_guardado VARCHAR(255) NOT NULL,

    ruta VARCHAR(500) NOT NULL,

    extension_original VARCHAR(10) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,

    tamano BIGINT UNSIGNED NOT NULL,

    fecha_subida DATETIME NOT NULL,

    fecha_movido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_archivos_tarea_eliminada
        FOREIGN KEY (tarea_eliminada_id)
        REFERENCES tareas_eliminadas(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_archivos_eliminados_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE SET NULL
);


-- =========================================================
-- TABLA: HISTORIAL
-- =========================================================

CREATE TABLE historial (
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Usuario que realizó la acción.
    -- Puede quedar NULL si posteriormente se elimina ese usuario.
    usuario_id INT NULL,

    -- Se conserva el nombre para que el historial
    -- siga mostrando quién realizó la acción.
    usuario_nombre VARCHAR(100) NULL,
    usuario_email VARCHAR(100) NULL,

    -- Tarea relacionada con la acción.
    -- Es opcional.
    tarea_id INT NULL,

    -- Se conserva el título aunque la tarea posteriormente
    -- sea eliminada.
    tarea_titulo VARCHAR(150) NULL,

    -- Archivo relacionado, si corresponde.
    archivo_id INT NULL,
    archivo_nombre VARCHAR(255) NULL,

    -- Acción realizada.
    accion VARCHAR(100) NOT NULL,

    -- Información adicional de la acción.
    detalle TEXT NULL,

    -- Fecha y hora exacta de la acción.
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_historial_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_historial_tarea
        FOREIGN KEY (tarea_id)
        REFERENCES tareas(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_historial_archivo
        FOREIGN KEY (archivo_id)
        REFERENCES archivos_tarea(id)
        ON DELETE SET NULL,

    INDEX idx_historial_fecha (fecha DESC),
    INDEX idx_historial_tarea (tarea_id)
);

-- Datos iniciales de ejemplo
INSERT INTO areas (nombre) VALUES 
('TI'),
('Contabilidad'),
('Recursos Humanos'),
('Atención al Cliente'),
('Logística');