# Umanage · Gestión de Usuarios Senior

Gestión de personas y cuentas con **Laravel 13, PHP 8.5, React 19, Vite y MySQL 8.4 LTS**. API REST y SPA del mismo origen. Interfaz adaptada del código original de Bolt, integrada con datos reales.

## Organización

| Ruta                    | Contenido                                                    |
| ----------------------- | ------------------------------------------------------------ |
| `backend/app`           | Controladores, servicios de negocio, modelos y autorización  |
| `backend/resources/js`  | Frontend React: pantallas, componentes y servicios API       |
| `backend/resources/css` | Estilos de la interfaz                                       |
| `backend/database`      | Migraciones, seeders y procedimiento SQL                     |
| `backend/tests`         | Pruebas funcionales, integración y concurrencia              |
| `backend/docs`          | Matriz de 51 requisitos, decisiones, evidencias y guía Linux |

## Instalación

Requiere PHP 8.5, Composer 2, Node.js compatible con Vite 7 y MySQL 8.4. Consulta las extensiones PHP en la [guía de la aplicación](backend/README.md) y la [instalación Linux](backend/docs/INSTALACION-LINUX.md).

```bash
cd backend
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

En PowerShell, utiliza `Copy-Item .env.example .env`. Configura en `.env` una base MySQL independiente y un usuario propio de mínimo privilegio. Luego:

```bash
php artisan migrate
php artisan db:seed
php artisan app:create-admin
npm run build
php artisan serve
```

Abre `http://127.0.0.1:8000`. El administrador se crea interactivamente y su contraseña se solicita sin eco. No se incluye una contraseña administrativa compartida. Los seeders crean roles, permisos, menú y personas sintéticas. Para recuperación de contraseña configura tu transporte SMTP; no se publica ninguna credencial de correo.

## Verificación

Desde `backend`:

```bash
php artisan test
npm run lint
npm run format:check
composer format:check
npm run build
composer validate --no-check-publish
```

Las pruebas requieren `gestion_usuarios_senior_test`, aislada de desarrollo, y sus credenciales locales fuera de Git. Sus migraciones recrean el esquema de pruebas: nunca uses una base con datos que deban conservarse. Resultado verificado de entrega: **34 pruebas y 267 aserciones aprobadas**, incluyendo concurrencia con procesos independientes. [JUnit](backend/docs/evidence/phpunit.xml).

## Funcionalidades

Autenticación por correo o usuario, sesión única con logins simultáneos, bloqueo al tercer fallo, permisos por rol y propietario, protección de administradores, recuperación con token de un uso, auditoría, mantenimiento de personas y usuarios, roles, autoservicio, menú desde base de datos, importación CSV idempotente y dashboard con indicadores reales y procedimiento almacenado.

## Evidencias y alcance

- [Matriz de los 51 requisitos](backend/docs/TRAZABILIDAD.md).
- [Verificaciones y limitaciones](backend/docs/VERIFICACIONES.md).
- [Migración visual desde Bolt](backend/docs/MIGRACION-VISUAL-BOLT.md).
- [Decisiones técnicas y adaptación de motor](backend/docs/DECISIONES.md).

La guía de instalación Linux está documentada. El CI ejecutó instalación de dependencias, compilación, migraciones y pruebas en runners Ubuntu efímeros; no se desplegó en un host Linux independiente, que no es requisito de esta prueba. El plazo de siete horas perteneció al ejercicio ya finalizado; por decisión del usuario no es una condición de aceptación actual.

La versión anterior permanece recuperable en el historial Git. Se reemplaza su contenido mediante un commit normal, sin reescritura del historial. No se incluyen secretos, dependencias ni compilaciones generadas.
