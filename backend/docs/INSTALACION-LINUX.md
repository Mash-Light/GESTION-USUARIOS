# Instalación y operación en Linux

Esta guía describe una instalación nueva en Linux. El CI ya ejecuta instalación de dependencias, compilación, migraciones y pruebas en un runner Ubuntu efímero. No se realizó un despliegue independiente en un host Linux, que no es requisito de esta prueba. La aplicación conserva Laravel 13, PHP 8.5, React 19 y MySQL 8.4 LTS.

## Preparar una instalación aislada

Utilizar PHP 8.5 CLI/FPM con PDO MySQL, mbstring, OpenSSL, cURL, fileinfo, intl, ZIP, Sodium y XML, Composer 2 y Node/npm compatibles con los lockfiles. Verificar las versiones disponibles antes de instalar. Las instalaciones requieren autorización del responsable del host.

Desde la raíz del backend ejecutar después del aprovisionamiento y la configuración local de secretos.

```sh
composer install --no-interaction --prefer-dist
npm ci
cp .env.example .env
chmod 600 .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan app:create-admin
npm run build
```

Crear bases independientes `gestion_usuarios_senior` y `gestion_usuarios_senior_test` y cuentas propias. El administrador de MySQL solo aprovisiona. La cuenta de ejecución necesita SELECT, INSERT, UPDATE, DELETE y EXECUTE en la base de aplicación. La cuenta de migraciones necesita además CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE ROUTINE y ALTER ROUTINE en las bases del proyecto. La cuenta de pruebas necesita esos permisos exclusivamente sobre la base de pruebas.

Usar el cliente interactivo o un canal seguro para crear usuarios con claves únicas. Introducir contraseñas fuera de argumentos de procesos y mantenerlas fuera de SQL versionado. En Windows usar las referencias autorizadas del Administrador de credenciales. En Linux usar el almacén de secretos del despliegue o configuración restringida.

El seeder crea roles, permisos, menú y personas sintéticas. La cuenta inicial se crea con el comando interactivo y su contraseña se solicita sin eco. El instalador debe preparar ambas conexiones por separado. Nunca usar migrate:fresh sobre la base principal.

## Directorios y servidor

Configurar el document root en `backend/public`. Ejecutar PHP-FPM con una cuenta de servicio propia. Dar escritura únicamente en `storage` y `bootstrap/cache` a esa cuenta y acceso de lectura al resto del código. Ajustar los nombres de cuenta y grupo al host.

```sh
sudo chown -R www-data:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 750 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 640 {} \;
sudo chgrp www-data .env
chmod 640 .env
```

Servir por HTTPS. Configurar APP_DEBUG=false, APP_ENV=production, APP_URL con el dominio final y SESSION_SECURE_COOKIE=true. Mantener MySQL en red privada y limitar acceso al servidor de aplicación. Configurar SMTP por secreto local. El script de desarrollo `php artisan serve --host=127.0.0.1 --port=8000` es útil para revisión local.

Conservar lockfiles. Después de configurar el entorno del despliegue se pueden generar las cachés de Laravel.

```sh
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Diagnóstico

```sh
php artisan about
php artisan migrate:status
tail -n 100 storage/logs/laravel.log
journalctl -u php8.5-fpm --since "15 minutes ago"
journalctl -u mysql --since "15 minutes ago"
```

Los nombres de unidades dependen de la distribución. Revisar además error log y access log del servidor HTTP. Ante un 419 revisar mismo origen, cookie, HTTPS y CSRF. Ante un 401 revisar expiración y revocación. Ante un 403 revisar roles y propietario. Ante error de rutina revisar migración y permiso EXECUTE. No copiar logs con tokens, cookies o datos privados a informes.

## Verificaciones de entrega

```sh
npm run lint
npm run format:check
php vendor/bin/pint --test
composer validate --no-check-publish
php artisan test
npm run build
```

Las pruebas deben ejecutarse con APP_ENV=testing, DB_CONNECTION=mysql, DB_DATABASE=gestion_usuarios_senior_test y MAIL_MAILER=array. El TestCase rechaza una conexión distinta antes del ciclo de refresco. Confirmar conexión efectiva si existe una caché de configuración. Cada ejecución puede reconstruir exclusivamente el esquema de pruebas.

Para usar una cuenta de pruebas independiente, copia `.env` a `.env.testing`, restringe su lectura, cambia DB_DATABASE y DB_USERNAME por los de pruebas e introduce su secreto localmente. Configura MAIL_MAILER=array y genera su clave con `php artisan key:generate --env=testing`. `.env.testing` está excluido de Git. Ese usuario necesita DDL exclusivamente en la base de pruebas. Comprueba la configuración efectiva antes de ejecutar la suite.

## Recuperación y respaldo

Respaldar base y secretos antes de migraciones sobre datos reales. Comprobar restauración en una base independiente. Conservar el commit y lockfiles previos para revertir código. Evaluar migraciones inversas con datos de muestra antes de aplicarlas. Las pruebas y la documentación de esta entrega deben conservar sus limitaciones y resultados reales.
