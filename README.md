# Sis_inventario

Sistema universitario de gestión y control de inventario desarrollado en PHP. Permite administrar usuarios, bienes, equipos, componentes, reportes de fallas y solicitudes de soporte, con acceso diferenciado por roles.

## Funcionalidades

- Inicio de sesión, registro y cierre de sesión.
- Recuperación y restablecimiento de contraseñas mediante correo electrónico.
- Roles para administrador, empleado, soporte técnico y bienes.
- Administración de usuarios y departamentos.
- Gestión de equipos, dispositivos de red y componentes.
- Clasificación y detalles específicos de bienes.
- Registro de movimientos e historial de inventario.
- Reportes y seguimiento de fallas.
- Protección de rutas mediante middleware y tokens CSRF.

## Tecnologías

- PHP
- PostgreSQL
- HTML y CSS
- JavaScript
- PDO
- Composer
- PHPMailer

## Estructura del proyecto

```text
Sis_inventario/
├── config/                 # Conexión a PostgreSQL y configuración de correo
├── database/               # Base de datos, migraciones y scripts SQL
├── publics/                # Punto de entrada público y recursos estáticos
│   ├── css/
│   ├── img/
│   └── js/
├── routes/                 # Definición de rutas web
├── src/
│   ├── Controllers/        # Controladores de la aplicación
│   ├── Helpers/            # Funciones auxiliares
│   ├── Middleware/         # Autenticación, autorización y CSRF
│   ├── Models/             # Acceso y lógica de datos
│   ├── Requests/           # Validación de solicitudes
│   └── Services/           # Servicios de soporte y correo
├── views/                  # Vistas HTML de la aplicación
└── run_goods_migrations.php
```

## Requisitos

- PHP 8.1 o superior
- Extensión `pdo_pgsql`
- PostgreSQL
- Composer
- Un servidor web compatible con PHP

## Instalación

1. Clona el repositorio:

```bash
git clone https://github.com/Frozono1234/Sis_inventario.git
cd Sis_inventario
```

2. Instala las dependencias:

```bash
composer install
```

3. Crea una base de datos PostgreSQL, por ejemplo:

```sql
CREATE DATABASE "Sis_inventario";
```

4. Importa el esquema disponible:

```bash
psql -U postgres -d Sis_inventario -f database/Sis_inventario_db
```

También puedes configurar las migraciones adicionales y ejecutar el script del proyecto:

```bash
php run_goods_migrations.php
```

El script solicita confirmación escribiendo `MIGRAR` antes de ejecutar las migraciones relacionadas con clasificaciones y detalles de bienes.

5. Configura la conexión mediante variables de entorno:

```bash
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=Sis_inventario
DB_USER=postgres
DB_PASSWORD=postgres
```

6. Configura el correo desde `config/mail.php` o mediante las variables de entorno utilizadas por el proyecto.

7. Ejecuta la aplicación con el servidor integrado de PHP:

```bash
php -S localhost:8000 -t publics
```

Luego abre `http://localhost:8000` en el navegador.

## Configuración de correo

El sistema utiliza PHPMailer para el restablecimiento de contraseñas y otras comunicaciones. Revisa `config/mail.php` y configura el servidor SMTP, el remitente y las credenciales correspondientes.

## Base de datos

La aplicación utiliza PDO con PostgreSQL. Para preparar o actualizar el esquema,
ejecuta desde la raíz del proyecto:

```bash
php run_goods_migrations.php
```

El ejecutor muestra la base de datos de destino y solo escribe cambios después de
confirmar exactamente `MIGRAR`. Las migraciones se ejecutan en orden, dentro de
transacciones, y quedan registradas en `public.schema_migrations`. Los seeders son
idempotentes y se pueden volver a ejecutar. El proceso crea el esquema, pero no
importa usuarios, contraseñas hash, reportes ni activos del backup. Los departamentos
quedan vacíos para gestionarlos desde el sistema.

Migraciones y datos base:

- `database/Sis_inventario_db`: backup de referencia del esquema y datos existentes;
  no se importa directamente.
- `database/migrations/20261020_create_system_schema.sql`: tablas, secuencias,
  restricciones e índices de las áreas de autenticación, inventario, soporte y bienes.
- `database/migrations/20261021_create_password_reset_tables.sql`: tablas de recuperación de contraseña.
- `database/migrations/20261022_add_equipment_serial_unique.sql`: unicidad del identificador
  patrimonial de los equipos.
- `database/migrations/20261023_add_employee_report_details.sql`: datos adicionales para reportes de empleados.
- `database/seeders/20261209_01_roles.sql`: roles fijos del sistema.
- `database/seeders/20261209_02_goods_classifications.sql` y
  `database/seeders/20261209_03_goods_catalog.sql`: catálogo base de clasificaciones,
  tipos específicos y detalles de bienes.
- `database/repair_postgresql_sequences.sql`: reparación manual de secuencias PostgreSQL.

## Rutas principales

Las rutas son gestionadas por `routes/web.php` mediante el parámetro `route`:

- `/` o `?route=login`: inicio de sesión
- `?route=register`: registro
- `?route=forgot-password`: solicitud de recuperación
- `?route=reset-password&token=<token>`: restablecimiento
- `?route=logout`: cierre de sesión
- `?route=admin`: administración
- `?route=bienes`: gestión de bienes
- `?route=soporte`: soporte técnico
- `?route=usuario`: portal de empleado

## Arquitectura

El proyecto sigue una estructura inspirada en MVC:

- `Controllers`: coordinan las acciones de la aplicación.
- `Models`: realizan operaciones sobre PostgreSQL.
- `Views`: muestran las interfaces HTML.
- `Requests`: validan los datos recibidos.
- `Middleware`: controla sesiones, roles y protección CSRF.
- `Services`: encapsula servicios auxiliares, como correo o soporte.

## Seguridad

- Control de acceso por roles.
- Protección de formularios mediante tokens CSRF.
- Conexión a la base de datos mediante PDO y sentencias preparadas.
- Validación de solicitudes antes de procesarlas.
- Variables de entorno para los datos sensibles de conexión.

## Licencia

No se ha definido una licencia para este proyecto.
