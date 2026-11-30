# Sistema de Asignación de Tareas y Gestión de Actividades (ICG Tareas)

Documentación técnica, funcional y de arquitectura de software para el sistema **ICG Tareas**, desarrollado bajo el patrón **Modelo-Vista-Controlador (MVC)** nativo en PHP con almacenamiento relacional en MySQL/MariaDB y entorno de ejecución local XAMPP.

---

## 🚀 Descripción del Proyecto

**ICG Tareas** es una plataforma web cliente-servidor orientada a la organización, asignación, seguimiento, control y auditoría de tareas y proyectos internos en entornos empresariales. El sistema resuelve la necesidad de descentralizar la ejecución operativa manteniendo la supervisión centralizada mediante un control de acceso basado en roles (**RBAC: Role-Based Access Control**).

### Propósito y Valor Operativo
- **Supervisión y Gobernanza:** Permite a los líderes y gerentes distribuir cargas de trabajo organizadas por departamentos o áreas operativas, estipular plazos con validación estricta de tiempo futuro y auditar cada evento del sistema.
- **Flujo Guiado de Entregables:** Las tareas no se completan manualmente; el sistema implementa una lógica de **requisitos documentales** donde el avance porcentual y el estado (*Pendiente*, *En progreso*, *Completada*) se calculan automáticamente a partir del cumplimiento de los archivos obligatorios requeridos al empleado.
- **Trazabilidad Forense e Inmutabilidad:** Incorpora una papelera histórica con instantánea (*snapshot*) de tareas eliminadas e historiales de auditoría con desvinculación segura (preservación de nombres históricos mediante `SET NULL` y campos redundantes de auditoría), asegurando el cumplimiento de la norma de calidad de software **ISO/IEC 25010**.
- **Gestión Segura y Conversión Documental:** Los archivos subidos no se almacenan en el directorio público web. Se validan a nivel binario mediante cabeceras mágicas (*magic bytes*), se protegen con prefijos criptográficos y cuentan con un motor integrado de previsualización y conversión documental (DOCX/DOC a PDF en Windows mediante COM y LibreOffice).

---

## 🛠️ Stack Tecnológico

El proyecto está construido con un enfoque sin sobrecarga de dependencias (Vanilla & Native First), maximizando el rendimiento, la portabilidad y la seguridad en servidores compartidos o dedicados.

```
+--------------------------------------------------------------------------+
|                               CAPA CLIENTE                               |
|   HTML5 Semántico | CSS3 Personalizado (icg-theme.css) | Bootstrap 5.3.8   |
|   JavaScript Moderno (ES6+) Modular | Bootstrap Modals & File Previewer  |
+--------------------------------------------------------------------------+
                                     │  Peticiones HTTP / Enrutador Frontal
                                     ▼
+--------------------------------------------------------------------------+
|                              CAPA SERVIDOR                               |
|   Apache HTTP Server 2.4 | PHP 7.4 / 8.x (POO Nativa, PDO, ZipArchive)    |
|   Motor de Conversión Documental: Microsoft Word COM / LibreOffice CLI   |
+--------------------------------------------------------------------------+
                                     │  PDO MySQL (Transacciones ACID)
                                     ▼
+--------------------------------------------------------------------------+
|                            BASE DE DATOS                                 |
|   MySQL 5.7+ / MariaDB 10.4+ | Charset: utf8mb4_unicode_ci                |
|   Índices Compuestos | Restricciones de Integridad Referencial FK        |
+--------------------------------------------------------------------------+
```

### 1. Frontend
- **HTML5:** Marcado semántico para accesibilidad y estructura estándar.
- **CSS3 / UI Theme:** Hoja de estilos personalizada `public/assets/css/icg-theme.css` con variables CSS, esquemas de diseño corporativo y componentes responsivos.
- **Framework CSS:** **Bootstrap 5.3.8** (distribuido vía CDN jsDelivr), utilizado para la grilla adaptable, tablas, modales, barras de progreso y formularios.
- **JavaScript (Vanilla JS ES6+):** Código modular nativo sin dependencia de jQuery ni librerías pesadas:
  - `validar.js`: Control en cliente de validación de formularios, sincronización dinámica de fechas/horas mínimas y filtrado de empleados por área.
  - `previsualizar-archivos.js`: Interceptor de subida de archivos que detecta tipos MIME, restringe tamaños (máx. 10 MB) y despliega una ventana modal interactiva con previsualización de imágenes, PDFs y documentos antes de confirmar la subida.
- **Iconografía:** SVGs vectoriales nativos inline.

### 2. Backend
- **Lenguaje:** **PHP 7.4 / 8.x** nativo y orientado a objetos, sin frameworks pesados (Zero-Framework Architecture).
- **Acceso a Datos:** **PDO (PHP Data Objects)** con emulación de sentencias preparadas deshabilitada (`PDO::ATTR_EMULATE_PREPARES => false`) y modo de error en excepciones (`PDO::ERRMODE_EXCEPTION`).
- **Seguridad en Sesiones:** `session.use_strict_mode = 1`, cookies de sesión con directivas `HttpOnly`, `SameSite=Lax` y soporte de protocolo HTTPS seguro.
- **Validación Binaria y Manejo de Archivos:** Validación de tipos MIME reales vía `FileInfo`, validación binaria de cabeceras (*magic bytes*) para PDF (`%PDF`), DOC (`\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1`), DOCX (verificación de paquetes ZIP válidos con `ZipArchive` y manifiestos XML) e imágenes mediante `getimagesize`.
- **Motor de Conversión Documental:** Soporte nativo para Windows mediante COM (`Word.Application` vía PowerShell/COM interop con `ExportAsFixedFormat`) y soporte alternativo multiplataforma para LibreOffice en modo *headless* (`soffice`).

### 3. Base de Datos
- **Motor Relacional:** **MySQL / MariaDB** (InnoDB Storage Engine).
- **Codificación:** `utf8mb4` con cotejamiento `utf8mb4_unicode_ci` para soporte completo de caracteres internacionales y caracteres especiales.
- **Transaccionalidad:** Cumplimiento de propiedades ACID en flujos críticos (creación de tareas, edición de requisitos, borrado con snapshot y eliminación física de adjuntos).

### 4. Servidor Local / Entorno
- **XAMPP / WAMP / LAMP / Docker:** Apache 2.4 con módulos activos `mod_rewrite`, `mod_headers`, `mod_authz_core`.
- **Protección de Almacenamiento:** Carpeta `storage/` restringida mediante `.htaccess` para impedir la ejecución directa o acceso público HTTP a los archivos subidos.

---

## 👥 Roles y Permisos (Admin vs User)

El sistema implementa un esquema estricto de **Control de Acceso Basado en Roles (RBAC)** validado en el enrutador frontal y en los constructores/métodos de cada controlador.

| Característica / Capacidad | Rol: Gerente (Administrador) | Rol: Empleado (Usuario Operativo) |
| :--- | :---: | :---: |
| **Inicio y Cierre de Sesión Seguro** | Sí (con regeneración de ID de sesión y CSRF) | Sí (con regeneración de ID de sesión y CSRF) |
| **Dashboard Operativo** | Vista global de todas las tareas de la empresa | Vista exclusiva de sus tareas asignadas |
| **Gestión Integral de Usuarios (CRUD)** | Crear, listar, editar datos/contraseña y eliminar | Acceso Denegado (403 / Redirección) |
| **Protección contra Autoeliminación** | Sí (el gerente en sesión no puede eliminarse ni degradarse) | No aplica (no tiene acceso al módulo) |
| **Creación y Asignación de Tareas** | Sí (asignación por Área y filtrado dinámico de empleados) | Acceso Denegado |
| **Definición de Requisitos de Tarea** | Sí (lista estructurada de archivos obligatorios) | No (sólo visualiza los requisitos a cumplir) |
| **Edición y Reasignación de Tareas** | Sí (permite alterar título, descripción, plazos y empleado) | Acceso Denegado |
| **Eliminación con Papelera / Snapshot** | Sí (guarda instantánea inmutable y decide retener archivos) | Acceso Denegado |
| **Consulta de Tareas Eliminadas** | Sí (exploración forense con datos históricos y archivos) | Acceso Denegado |
| **Cálculo Automático de Avance (%)** | Automático en base a requisitos cumplidos | Automático en base a requisitos cumplidos |
| **Carga de Archivos Adjuntos** | Sí (al crear, editar o gestionar tarea) | Sí (únicamente en sus tareas asignadas) |
| **Descarga y Conversión de Archivos** | Sí (original, PDF o DOCX) | Sí (original, PDF o DOCX de sus tareas) |
| **Eliminación de Archivos Adjuntos** | Sí (puede eliminar cualquier archivo de la tarea) | Solo los archivos subidos por él mismo |
| **Historial y Trazabilidad (Auditoría)** | Sí (acceso completo a la bitácora con paginación) | Acceso Denegado |

---

## 📂 Estructura del Proyecto y Archivos Clave

El proyecto está diseñado bajo una separación estricta de responsabilidades en capas:

```text
c:\xampp\htdocs\icg-tareas\
├── app/
│   ├── controllers/                 # Capa Controladora (Lógica de orquestación y autorización)
│   │   ├── ArchivoController.php    # Subida, descarga, visualización, conversión y borrado de archivos
│   │   ├── AuthController.php       # Autenticación, control de sesiones y cierre de sesión seguro
│   │   ├── HistorialController.php   # Consulta y paginación de la bitácora de auditoría
│   │   ├── TareaController.php       # CRUD de tareas, asignación, papelera y endpoints JSON de áreas
│   │   └── UsuarioController.php     # CRUD de usuarios, control de roles y prevención de auto-borrado
│   ├── models/                      # Capa de Negocio y Persistencia (Acceso a BD y reglas)
│   │   ├── Archivo.php              # Persistencia de metadatos y validaciones binarias/físicas de ficheros
│   │   ├── Area.php                 # Consulta y gestión de departamentos/áreas de la organización
│   │   ├── Conexion.php             # Singleton de conexión PDO, configuración de charset y transacciones
│   │   ├── Historial.php            # Registro inmutable de auditoría con resolución histórica de nombres
│   │   ├── Seguridad.php            # Utilidades: tokens CSRF, validación estricta de tipos, fechas y horas
│   │   ├── Tarea.php                # Reglas de negocio de tareas y motor de recálculo de avance
│   │   ├── TareaEliminada.php       # Snapshot inmutable de tareas borradas y sus adjuntos archivados
│   │   ├── TareaRequisito.php       # Manejo de requisitos obligatorios de archivos por tarea
│   │   └── Usuario.php              # Operaciones de usuarios, hashing de claves y filtros por área
│   └── views/                       # Capa de Presentación (Plantillas PHP con Bootstrap y CSS)
│       ├── auth/
│       │   └── login.php            # Formulario de inicio de sesión seguro
│       ├── empleado/
│       │   ├── archivos_tarea.php   # Interfaz de consulta de adjuntos para el empleado
│       │   └── dashboard.php        # Panel de actividades asignadas al empleado
│       ├── gerente/
│       │   ├── archivos_tarea.php   # Interfaz administrativa de adjuntos de tarea
│       │   ├── crear_tarea.php      # Formulario de creación y asignación con requisitos
│       │   ├── crear_usuario.php    # Formulario de registro de nuevos usuarios
│       │   ├── dashboard.php        # Panel principal del gerente con listado general
│       │   ├── editar_tarea.php     # Edición de contenido, fecha límite y requisitos
│       │   ├── editar_usuario.php   # Modificación de usuario, credenciales y rol
│       │   ├── historial.php        # Visualizador de auditoría con paginación
│       │   ├── tareas_eliminadas.php # Listado de la papelera / snapshots de tareas
│       │   ├── tarea_eliminada.php  # Detalle de una tarea eliminada y sus archivos retenidos
│       │   └── usuarios_listar.php  # Tabla paginada de usuarios con acciones
│       └── shared/                  # Componentes reutilizables
│           ├── archivos_tarea.php   # Vista base compartida de gestión de archivos
│           ├── footer.php           # Pie de página y carga de scripts Bootstrap
│           ├── navbar.php           # Barra de navegación adaptable según rol
│           ├── previsualizar_docx.php # Visor web alternativo seguro para documentos DOCX
│           ├── sidebar.php          # Menú lateral contextual por rol
│           └── subir_archivos_tarea.php # Formulario y modal de subida con previsualización
├── config/
│   └── config.php                   # Configuración global, variables de entorno y zona horaria
├── plan_trabajo/                    # Informes de auditoría de calidad y evolución del sistema
│   ├── AUDITORIA_DESBLOQUEO_EMPLEADOS.md
│   ├── AUDITORIA_ISO25010.md        # Informe integral de evaluación bajo norma ISO/IEC 25010
│   ├── AUDITORIA_SISTEMA.md         # Bitácora histórica de resolución de defectos
│   ├── CAMBIOS_REALIZADOS.md        # Detalle de cambios de hardening
│   ├── DIAGNOSTICO_PREVISUALIZACION_DEFINTIVA.md
│   └── DIAGNOSTICO_PREVISUALIZACION_WORD.md
├── public/                          # Raíz Web (DocumentRoot recomendado para producción)
│   ├── assets/
│   │   ├── css/
│   │   │   └── icg-theme.css        # Estilos visuales corporativos
│   │   └── js/
│   │       ├── previsualizar-archivos.js # Visor y validador modal de ficheros antes de envío
│   │       └── validar.js           # Validaciones de formularios y filtros dinámicos
│   └── index.php                    # Front Controller: Enrutador único con listas blancas de seguridad
├── sql/
│   ├── migration_requisitos.php     # Script de actualización de esquema para requisitos
│   ├── schema.sql                   # Esquema DDL completo con índices y restricciones
│   └── seed_admin.php               # Script CLI para generación del usuario Gerente inicial
├── storage/                         # Repositorio privado no accesible vía navegador
│   ├── .htaccess                    # Bloqueo total de acceso web directo (Deny from all)
│   ├── conversiones/                # Caché de archivos convertidos temporalmente (.pdf)
│   └── tareas/                      # Almacenamiento seguro de archivos físicos originales
├── tests/                           # Batería de pruebas automatizadas
│   ├── fixtures/
│   │   └── Propuesta.docx           # Documento de prueba para conversor documental
│   └── verificacion_flujos_criticos.php # Suite CLI de pruebas unitarias y de integración
└── README.md                        # Documentación principal del repositorio
```

### Flujo de Enrutamiento y Conexión (Front Controller)
Toda interacción en la plataforma ingresa a través de [public/index.php](file:///c:/xampp/htdocs/icg-tareas/public/index.php), el cual implementa una **Lista Blanca de Controladores y Acciones**:
1. Se inicializa la sesión segura mediante `Seguridad::iniciarSesion()`.
2. Se lee el parámetro `$_GET['controlador']` (por defecto `Auth`) y `$_GET['accion']` (por defecto `login`).
3. Si el controlador o acción solicitados no están explícitamente registrados en la lista blanca, la petición es redirigida al flujo seguro por defecto (`AuthController->login()`).
4. Si ocurre un fallo crítico no capturado, el Front Controller atrapa la excepción (`Throwable`), registra el evento en el log interno del servidor y despliega una vista formal de error HTTP 500 sin exponer trazas internas ni credenciales.

#### Endpoints Internos y Peticiones Asíncronas (AJAX / JSON)
- **`index.php?controlador=Tarea&accion=empleadosPorArea`:** Endpoint que devuelve en formato JSON la nómina de empleados asignables filtrada por el identificador del área seleccionada, garantizando que un gerente solo asigne personal perteneciente al departamento respectivo.
- **`index.php?controlador=Archivo&accion=previsualizarTemporalDocx`:** Servicio POST que recibe un archivo temporal y genera una vista renderizada para su previsualización inmediata en el cliente.

---

## 🗄️ Esquema de Base de Datos

### Diagrama Entidad-Relación (ERD)

```mermaid
erDiagram
    areas ||--o{ usuarios : "pertenece a"
    areas ||--o{ tareas : "asignada a"
    usuarios ||--o{ tareas : "ejecuta"
    tareas ||--o{ tarea_requisitos : "contiene"
    tareas ||--o{ archivos_tarea : "adjunta"
    usuarios ||--o{ archivos_tarea : "sube"
    tarea_requisitos ||--o{ archivos_tarea : "cumple"
    
    usuarios ||--o{ tareas_eliminadas : "era responsable"
    usuarios ||--o{ tareas_eliminadas : "eliminada por"
    tareas_eliminadas ||--o{ archivos_tarea_eliminada : "archiva"
    usuarios ||--o{ archivos_tarea_eliminada : "subido por"
    
    usuarios ||--o{ historial : "ejecutado por"
    tareas ||--o{ historial : "asociada a"
    archivos_tarea ||--o{ historial : "referencia a"

    areas {
        int id PK
        varchar nombre
    }

    usuarios {
        int id PK
        varchar nombre
        varchar email UK
        varchar password_hash
        enum rol "gerente, empleado"
        int area_id FK
        timestamp fecha_creacion
    }

    tareas {
        int id PK
        varchar titulo
        text descripcion
        enum estado "pendiente, en progreso, completada"
        int progreso "0 a 100"
        datetime fecha_entrega
        int usuario_id FK
        int area_id FK
        timestamp creado_en
    }

    tarea_requisitos {
        int id PK
        int tarea_id FK
        varchar nombre
        int orden
        timestamp creado_en
    }

    archivos_tarea {
        int id PK
        int tarea_id FK
        int usuario_id FK
        int requisito_id FK
        varchar nombre_original
        varchar nombre_guardado
        varchar ruta
        varchar extension_original
        varchar mime_type
        bigint tamano
        timestamp fecha_subida
    }

    tareas_eliminadas {
        int id PK
        int tarea_original_id
        varchar titulo
        text descripcion
        enum estado
        int progreso
        datetime fecha_entrega
        int usuario_id FK
        varchar usuario_nombre
        int area_id
        varchar area_nombre
        datetime creado_en
        int eliminado_por FK
        varchar eliminado_por_nombre
        timestamp eliminado_en
    }

    archivos_tarea_eliminada {
        int id PK
        int tarea_eliminada_id FK
        int usuario_id FK
        varchar usuario_nombre
        varchar nombre_original
        varchar nombre_guardado
        varchar ruta
        varchar extension_original
        varchar mime_type
        bigint tamano
        datetime fecha_subida
        timestamp fecha_movido
    }

    historial {
        int id PK
        int usuario_id FK
        varchar usuario_nombre
        varchar usuario_email
        int tarea_id FK
        varchar tarea_titulo
        int archivo_id FK
        varchar archivo_nombre
        varchar accion
        text detalle
        timestamp fecha
    }
```

### Resumen de Tablas y Reglas de Integridad

#### 1. `areas`
Almacena los departamentos de la institución (ej. *TI, Contabilidad, Recursos Humanos, Atención al Cliente, Logística*).
- **Campos:** `id` (PK), `nombre` (VARCHAR 100).

#### 2. `usuarios`
Cuentas de acceso al sistema categorizadas por rol.
- **Campos:** `id` (PK), `nombre`, `email` (UNIQUE), `password_hash` (BCRYPT), `rol` (`'gerente'`, `'empleado'`), `area_id` (FK a `areas.id` con `ON DELETE SET NULL`), `fecha_creacion`.
- **Integridad:** Si un área es eliminada, el usuario no se destruye; su campo `area_id` queda en `NULL`.

#### 3. `tareas`
Registra las asignaciones de trabajo elaboradas por los gerentes.
- **Campos:** `id` (PK), `titulo` (VARCHAR 150), `descripcion` (TEXT), `estado` (`'pendiente'`, `'en progreso'`, `'completada'`), `progreso` (INT con check entre 0 y 100), `fecha_entrega` (DATETIME), `usuario_id` (FK a `usuarios.id` con `ON DELETE RESTRICT`), `area_id` (FK a `areas.id` con `ON DELETE RESTRICT`), `creado_en`.
- **Índices:** Índice compuesto `idx_tareas_usuario_fecha (usuario_id, fecha_entrega)` para optimizar las consultas del dashboard del empleado.
- **Integridad:** `ON DELETE RESTRICT` impide que se elimine por descuido un usuario o un área que contenga tareas activas vigentes.

#### 4. `tarea_requisitos`
Entregables obligatorios que componen una tarea.
- **Campos:** `id` (PK), `tarea_id` (FK a `tareas.id` con `ON DELETE CASCADE`), `nombre`, `orden`, `creado_en`.
- **Restricción:** Clave única compuesta `uq_tarea_requisito (tarea_id, nombre)` para evitar nombres de requisitos duplicados dentro de una misma asignación.

#### 5. `archivos_tarea`
Metadatos de los ficheros físicos almacenados en `storage/tareas/`.
- **Campos:** `id` (PK), `tarea_id` (FK `ON DELETE CASCADE`), `usuario_id` (FK `ON DELETE RESTRICT`), `requisito_id` (FK a `tarea_requisitos.id` con `ON DELETE SET NULL`), `nombre_original`, `nombre_guardado`, `ruta`, `extension_original`, `mime_type`, `tamano`, `fecha_subida`.
- **Índice:** `idx_archivos_tarea_requisito (tarea_id, requisito_id)` para acelerar el cálculo de progreso porcentual.

#### 6. `tareas_eliminadas` y `archivos_tarea_eliminada` (Snapshot / Papelera)
Mecanismo de conservación forense. Cuando un gerente elimina una tarea, los datos no se destruyen irremediablemente; se genera un duplicado inmutable guardando el nombre del empleado responsable, el nombre del área y la identidad del gerente que ejecutó la baja (`eliminado_por`, `eliminado_por_nombre`).
- Los archivos pueden conservarse en disco y quedar asociados a `archivos_tarea_eliminada` con trazabilidad intacta.

#### 7. `historial`
Bitácora de auditoría global del sistema.
- **Campos:** `id` (PK), `usuario_id` (FK `ON DELETE SET NULL`), `usuario_nombre`, `usuario_email`, `tarea_id` (FK `ON DELETE SET NULL`), `tarea_titulo`, `archivo_id` (FK `ON DELETE SET NULL`), `archivo_nombre`, `accion`, `detalle`, `fecha`.
- **Resiliencia de Auditoría:** Al eliminar un usuario o una tarea, los campos relacionales (`usuario_id`, `tarea_id`) se ponen en `NULL`, pero los campos desnormalizados (`usuario_nombre`, `tarea_titulo`) mantienen su valor histórico original.
- **Índices:** `idx_historial_fecha (fecha DESC)` para ordenamiento instantáneo en listados paginados.

---

## ⚙️ Instalación y Puesta en Marcha en XAMPP

Para desplegar el proyecto en un servidor local de desarrollo basado en XAMPP en sistemas Windows, sigue estos pasos:

### 1. Ubicación del Código
Clona o descomprime el repositorio en el directorio `htdocs` de XAMPP:
```text
C:\xampp\htdocs\icg-tareas\
```

### 2. Inicialización de la Base de Datos
1. Inicia los módulos de **Apache** y **MySQL** desde el *XAMPP Control Panel*.
2. Ingresa a phpMyAdmin (`http://localhost/phpmyadmin/`) o a tu cliente SQL preferido (HeidiSQL, DBeaver, MySQL Workbench).
3. Crea la base de datos:
   ```sql
   CREATE DATABASE icg_tareas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. Importa el archivo DDL ubicado en:
   ```text
   C:\xampp\htdocs\icg-tareas\sql\schema.sql
   ```
   *(Este script creará las tablas, índices, restricciones y áreas base predeterminadas).*

### 3. Configuración del Entorno (Opcional)
El archivo [config/config.php](file:///c:/xampp/htdocs/icg-tareas/config/config.php) está preconfigurado para conectarse de inmediato a XAMPP (`localhost`, usuario `root`, contraseña vacía, base de datos `icg_tareas`). Si requieres parámetros personalizados, puedes definirlos mediante variables de entorno en el sistema o en la configuración de Apache:
- `ICG_DB_HOST`: Host del servidor SQL (por defecto: `localhost`).
- `ICG_DB_NAME`: Nombre de la base de datos (por defecto: `icg_tareas`).
- `ICG_DB_USER`: Usuario con privilegios (por defecto: `root`).
- `ICG_DB_PASS`: Contraseña de acceso (por defecto: vacía).
- `ICG_APP_TIMEZONE`: Zona horaria institucional (por defecto: `America/Lima`).

### 4. Creación del Usuario Administrador Inicial
Abre una consola (PowerShell o CMD) y ejecuta el seeder CLI indicando la contraseña administrativa deseada (mínimo 8 caracteres):

```powershell
cd C:\xampp\htdocs\icg-tareas
$env:ICG_ADMIN_INITIAL_PASSWORD="AdminPassword123*"
php sql/seed_admin.php
```

*Credenciales creadas por defecto:*
- **Correo Electrónico:** `admin@icg.com`
- **Contraseña:** La definida en el comando anterior (ej. `AdminPassword123*`)
- **Rol:** `gerente`

### 5. Acceso a la Aplicación
Abre tu navegador e ingresa a:
```text
http://localhost/icg-tareas/public/index.php
```

---

## 🧪 Pruebas Automatizadas y Calidad ISO/IEC 25010

El sistema cuenta con una suite integral de pruebas para validar los flujos críticos (integridad transaccional, cálculos de estado, subida de archivos, control de acceso y auditoría).

Para ejecutar los tests automatizados:
```powershell
php tests/verificacion_flujos_criticos.php
```

### Métricas de Calidad de Software Cubiertas
- **Adecuación Funcional:** Cobertura de transacciones de asignación, cálculo matemático exacto de porcentajes y preservación de snapshots.
- **Fiabilidad y Tolerancia a Fallos:** Transacciones atómicas seguras en base de datos; ante un error imprevisto se ejecuta un `rollBack()` integral que limpia registros y borra archivos huérfanos del disco.
- **Seguridad:** Protección contra inyecciones SQL (100% PDO parametrizado), protección estricta contra falsificación de peticiones en sitios cruzados (**CSRF**), bloqueo de elevación de privilegios (**IDOR**) y validación multinivel de archivos maliciosos.
- **Mantenibilidad:** Arquitectura desacoplada en controladores, modelos y vistas, facilitando la incorporación de nuevas reglas o módulos.
