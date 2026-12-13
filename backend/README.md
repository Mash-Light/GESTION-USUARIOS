# Gestión de Usuarios Senior

Aplicación de gestión de personas y cuentas con Laravel 13, PHP 8.5, API JSON protegida por sesión y SPA React 19/Vite. MySQL es el motor de desarrollo y de pruebas; `phpunit.xml` apunta las pruebas a la base independiente `gestion_usuarios_senior_test`.

## Requisitos

La [matriz de 51 requisitos](docs/TRAZABILIDAD.md) conserva el estado individual y sus evidencias. Consulta las [verificaciones reales y limitaciones](docs/VERIFICACIONES.md), las [decisiones y adaptación de motor](docs/DECISIONES.md) y la [guía Linux](docs/INSTALACION-LINUX.md).

Para una instalación existente, revisa y aplica las migraciones pendientes antes de usar el dashboard. La nueva rutina recibe el umbral de actividad de sesiones. Los cambios y pruebas se verificaron en la base aislada. La base local de este proyecto también recibió la migración técnica y la normalización de demostración autorizada, conservando correos y contraseñas.

- PHP 8.5 con PDO MySQL, `mbstring`, OpenSSL, `fileinfo`, `intl`, cURL, ZIP y Sodium.
- Composer 2 y Node.js/npm compatibles con el lockfile.
- MySQL 8.4 LTS. Sigue las instrucciones globales de `AGENTS.md` para recuperar de forma segura la referencia de credenciales `Dev/Local/MySQL` y aprovisiona bases y usuario propios del proyecto. No pongas contraseñas en Git ni en argumentos de consola.

## Puesta en marcha

1. Copia `.env.example` a `.env` y configura la conexión con el usuario de aplicación de mínimo privilegio. No reutilices la cuenta administrativa. Genera la clave de Laravel:

    ```powershell
    Copy-Item .env.example .env
    php artisan key:generate
    ```

2. Instala desde los lockfiles si aún no existen `vendor` y `node_modules`, y prepara el esquema y datos de muestra en la base de desarrollo:

    ```powershell
    composer install
    npm ci
    php artisan migrate --force
    php artisan db:seed --force
    npm run build
    ```

3. Crea el primer administrador de forma interactiva. La contraseña se solicita sin eco y no se versiona:

    ```powershell
    php artisan app:create-admin
    ```

4. Inicia el servidor:

    ```powershell
    php artisan serve
    ```

    Abre <http://127.0.0.1:8000>. Para desarrollo de frontend con recarga rápida, ejecuta `npm run dev` en otra terminal.

La cuenta administradora no se crea automáticamente. El seeder crea los roles y permisos iniciales, el menú y cinco personas de demostración; es idempotente.

## Formato y calidad

Desde `backend`, usa `npm run format` y `composer format` para aplicar el formato.
Ejecuta `npm run format:check`, `npm run lint` y `composer format:check` antes de entregar cambios.

VS Code recomienda las extensiones de Prettier, ESLint, Laravel y EditorConfig al abrir la raíz del repositorio. Prettier formatea JavaScript, JSX y CSS al guardar. La extensión oficial de Laravel ejecuta Pint al guardar PHP. Estas funciones requieren las extensiones activas y un workspace de confianza.

## Pruebas y compilación

```powershell
php artisan test
npm run build
composer validate --no-check-publish
```

Las pruebas se conectan a `gestion_usuarios_senior_test`, nunca a la base de desarrollo. La prueba `MySqlConcurrencyTest` inicia dos procesos PHP independientes y libera ambos aprovisionamientos a la vez para comprobar la unicidad concurrente de usuario y correo. Las pruebas funcionales cubren bloqueo al tercer intento, sesión única, autorización por permisos, auditoría, importación idempotente, RBAC, panel/procedimiento y restablecimiento de contraseña de un solo uso.

## Funcionalidad y API

La SPA consume la API JSON del mismo origen y obtiene una sesión Laravel HTTP-only con protección CSRF. Incluye inicio de sesión con correo o usuario, cambio obligatorio de contraseña temporal, cierre de sesión, recuperación, dashboard, personas, cuentas, roles/permisos, auditoría e importación CSV.

Rutas principales: `/api/auth/*`, `/api/dashboard`, `/api/people`, `/api/users`, `/api/roles`, `/api/audit` y `/api/imports/people`. La API verifica permisos en el servidor. Tres contraseñas erróneas bloquean la cuenta hasta el desbloqueo administrativo; un segundo inicio de sesión invalida la sesión anterior. Las nuevas cuentas reciben una contraseña temporal aleatoria que solo se devuelve una vez al administrador creador.

El CSV UTF-8 admite hasta 2 MB y columnas `identification,first_name,first_surname,second_surname,birth_date`. Su SHA-256 hace idempotente la repetición del mismo archivo. El dashboard usa `sp_dashboard_summary`, creada por migración en MySQL.

El CSV admite hasta 10000 registros. Primero se analiza el archivo, después se procesan las filas bajo una transacción. Se guardan las filas válidas y se reportan las inválidas, con fila, campos y causa. Un error técnico revierte el lote y sus inserciones. El hash serializa el reprocesamiento concurrente y un lote incompleto puede reintentarse. El informe conserva hasta 100 errores y avisa si se truncó. Los duplicados, incluidos registros eliminados lógicamente, se omiten con explicación. Un archivo con exceso de filas se rechaza antes de persistir.

La bienvenida muestra la sesión anterior y los fallos anteriores al último acceso exitoso. El dashboard y el CSV requieren administrador además del permiso. El autoservicio permite nombres, apellidos y nacimiento. El correo usa inicial del nombre, primer apellido e inicial del segundo apellido, con dominio IDENTITY_EMAIL_DOMAIN y sufijo por colisión. Un segundo apellido ausente aporta una inicial vacía. La contraseña requiere mayúscula Unicode, signo, ausencia de espacios y al menos ocho caracteres, con máximo de 72 bytes por el límite de bcrypt.

## Seguridad y operación

Las contraseñas se guardan con el hasher de Laravel; se registran los eventos de seguridad sin almacenar contraseñas ni tokens. Se aplican cookies HTTP-only y SameSite, cabeceras de seguridad, validación de entrada, permisos del lado servidor y sesiones en base de datos. En despliegue configura HTTPS, `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, un servidor SMTP y secretos fuera del repositorio. La recuperación solo entrega el enlace por el correo configurado.

La conexión de la aplicación debe usar una cuenta propia con permisos mínimos sobre las bases de desarrollo y pruebas. La cuenta administrativa se utiliza únicamente para aprovisionamiento local siguiendo `AGENTS.md`.

## Pendientes de despliegue

- La entrega de correo depende de una configuración SMTP válida; no se incluye un servicio de correo de desarrollo.
- Antes de producción, configura dominio y TLS, límites de retención para auditoría y lotes CSV, copias de seguridad, monitorización y el proveedor de correo.
