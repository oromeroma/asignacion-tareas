# ICG Tareas - Sistema de Gestión de Tareas y Usuarios

Este es un sistema web para la gestión de tareas, usuarios y áreas, desarrollado en **PHP nativo** siguiendo el patrón de arquitectura **MVC (Modelo-Vista-Controlador)**. Permite el control de acceso basado en roles (Gerente y Empleado), cálculo automático de progreso basado en requisitos, papelera de reciclaje / snapshot de tareas eliminadas, y mantiene un registro de auditoría (historial) de las acciones críticas del sistema conforme a los estándares de calidad de software ISO/IEC 25010.

## 🚀 Características Principales

- **Autenticación y Autorización:** Sistema de login seguro con encriptación de contraseñas (`password_hash` con `PASSWORD_BCRYPT`), control de acceso por roles (Gerente / Empleado) y regeneración de ID de sesión.
- **Gestión de Usuarios:** Creación, edición, listado paginado y eliminación de usuarios (exclusivo para el rol de Gerente). Protección para evitar auto-eliminación del gerente.
- **Gestión de Tareas y Requisitos:** Creación y asignación de tareas con requisitos obligatorios. El avance porcentual y estado ("Pendiente", "En progreso", "Completada") se calculan automáticamente con base en los requisitos cumplidos por el empleado asignado.
- **Papelera de Tareas Eliminadas:** Snapshot inmutable de tareas borradas y sus archivos adjuntos, conservando la autoría del empleado asignado y registrando la identidad del gerente que ejecutó la eliminación.
- **Gestión Segura de Archivos:** Carga atómica con validación estricta de tipo MIME, firmas binarias (magic bytes para PDF, DOC, DOCX e imágenes) y cuota de tamaño (máximo 10 MB). Soporte de previsualización y conversión de formatos (.docx/.doc). Los archivos físicos se almacenan fuera de la raíz pública y se sirven exclusivamente mediante endpoints autenticados y autorizados.
- **Historial de Auditoría:** Registro cronológico de acciones críticas con instantánea inmutable de nombres de usuarios y títulos de tareas, accesible con paginación optimizada.
- **Seguridad Perimetral:** Enrutador frontal en `public/index.php` con lista blanca de controladores y métodos, protección contra inyección SQL con PDO parametrizado, validación de tokens CSRF en todas las peticiones POST y cabeceras de seguridad.

## 🛠️ Tecnologías Utilizadas

- **Backend:** PHP (>= 7.4 / 8.x)
- **Base de Datos:** MySQL / MariaDB (comunicación mediante PDO con charset `utf8mb4`)
- **Frontend:** HTML5, CSS3 personalizado (`icg-theme.css`), JavaScript modular, Bootstrap 5.3 (vía CDN)
- **Arquitectura:** MVC (Modelo - Vista - Controlador) nativo

## 📂 Estructura del Proyecto

```text
icg-tareas/
├── app/
│   ├── controllers/         # Controladores (Auth, Tarea, Usuario, Historial, Archivo)
│   ├── models/              # Modelos de datos (Conexion, Tarea, TareaRequisito, TareaEliminada, Archivo, Usuario, Area, Historial, Seguridad)
│   └── views/               # Plantillas organizadas por contexto
│       ├── auth/            # Vista de inicio de sesión
│       ├── gerente/         # Vistas de administración (dashboard, crear/editar tarea, usuarios, tareas eliminadas, historial)
│       ├── empleado/        # Vistas de empleado (dashboard, entrega de tareas)
│       └── shared/          # Componentes compartidos (navbar, sidebar, previsualización, archivos de tarea)
├── config/
│   └── config.php           # Configuración de base de datos, zona horaria y constantes
├── public/
│   ├── index.php            # Front Controller / Enrutador principal de la aplicación
│   └── assets/              # Recursos estáticos
│       ├── css/             # Hoja de estilos de la aplicación (icg-theme.css)
│       └── js/              # Validaciones y visualizadores (validar.js, previsualizar-archivos.js)
├── sql/
│   ├── schema.sql           # Definición completa del esquema DDL con índices compuestos
│   ├── seed_admin.php       # Script CLI para creación del usuario administrador inicial
│   └── migration_requisitos.php # Migración de estructura para requisitos de tareas
├── storage/                 # Almacenamiento seguro no accesible directamente vía web
│   ├── tareas/              # Archivos adjuntos subidos
│   └── conversiones/        # Archivos convertidos temporalmente
├── AUDITORIA_ISO25010.md    # Reporte integral de auditoría de calidad ISO/IEC 25010
├── AUDITORIA_SISTEMA.md     # Bitácora histórica de revisiones y correcciones del sistema
├── CAMBIOS_REALIZADOS.md    # Registro detallado de cambios por ID de hallazgo
└── README.md                # Documentación del proyecto
```

## ⚙️ Instalación y Configuración

Sigue estos pasos para desplegar el proyecto en un entorno local (p. ej. XAMPP, WAMP o Docker LAMP):

1. **Ubicar el proyecto:**
   Ubica el directorio `icg-tareas` dentro de la carpeta raíz de tu servidor web (p. ej. `C:\xampp\htdocs\icg-tareas\`).

2. **Crear e inicializar la Base de Datos:**
   - Accede a phpMyAdmin o tu cliente MySQL/MariaDB.
   - Crea la base de datos `icg_tareas` con cotejamiento `utf8mb4_unicode_ci`.
   - Importa el archivo `sql/schema.sql` para generar las tablas e índices necesarios.

3. **Configurar Credenciales (Opcional):**
   - El archivo `config/config.php` cuenta con valores predeterminados para entornos locales estándar (`root` sin contraseña en `localhost`).
   - Puedes sobreescribir estos valores definiendo las variables de entorno:
     - `ICG_DB_HOST` (Servidor de base de datos, por defecto: `localhost`)
     - `ICG_DB_NAME` (Nombre de la base de datos, por defecto: `icg_tareas`)
     - `ICG_DB_USER` (Usuario de base de datos, por defecto: `root`)
     - `ICG_DB_PASS` (Contraseña de base de datos, por defecto: vacía)

4. **Crear el Usuario Administrador (Gerente) Inicial:**
   Ejecuta el script CLI desde la terminal indicando la contraseña administrativa deseada (mínimo 8 caracteres):
   ```bash
   ICG_ADMIN_INITIAL_PASSWORD="tu_clave_segura" php sql/seed_admin.php
   ```
   *(Nota: Por compatibilidad con despliegues anteriores, también se reconoce la variable `ICG_ADMIN_PASSWORD`).*

   *Credenciales generadas por defecto:*
   - **Email:** `admin@icg.com`
   - **Rol:** Gerente

5. **Acceder a la Aplicación:**
   Abre tu navegador e ingresa a:
   ```text
   http://localhost/icg-tareas/public/index.php
   ```

## 🛡️ Seguridad y Buenas Prácticas

- **Control de Inyecciones SQL:** 100% de consultas preparadas mediante PDO.
- **Protección CSRF:** Tokens criptográficos verificados en todas las mutaciones de estado vía POST.
- **Validación de Archivos:** Análisis en capas (extensión, MIME con FileInfo, cabeceras binarias y control de tamaño de 10 MB).
- **Control de Acceso Basado en Roles (RBAC):** Separación estricta de privilegios entre Gerentes y Empleados, validada en cada controlador.
- **Paginación y Rendimiento:** Consultas SQL optimizadas sin patrones N+1 y con paginación integrada en listados masivos.
