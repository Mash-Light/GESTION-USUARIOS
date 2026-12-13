# Verificaciones de entrega

## Fuente y alcance

Se contrastaron las tres páginas del PDF original, incluido su diagrama. SHA-256 AA5E230DAD4704F8F9409B71763190DDF13A4B13BE66AB1048268B83B2961BCE. El modelo de la página 2 es ilustrativo. MySQL es uno de los motores permitidos y CSV satisface la alternativa CSV o XLSX.

La matriz individual está en [TRAZABILIDAD.md](TRAZABILIDAD.md). Las capturas contienen exclusivamente datos sintéticos creados en gestion_usuarios_senior_test.

## Ejecución automatizada

Ejecución final mediante `php artisan test --no-ansi --log-junit docs/evidence/phpunit.xml`, forzando APP_ENV=testing, DB_CONNECTION=mysql, DB_DATABASE=gestion_usuarios_senior_test, DB_URL vacío y MAIL_MAILER=array. Resultado real de 34 pruebas y 267 aserciones aprobadas en 16.92 segundos. El [JUnit](evidence/phpunit.xml) incluye los casos y sus tiempos.

Las pruebas de concurrencia iniciaron dos procesos PHP con una barrera de salida y peticiones procesadas por el kernel HTTP completo. Login simultáneo produjo dos respuestas 200 y luego una cookie utilizable y otra rechazada con 401. El mismo token de reset simultáneo produjo 200/422. Dos altas sobre una persona produjeron 201/409. La prueba concurrente de identidades distintas mantuvo correos y usuarios únicos.

También se probaron bloqueo, desbloqueo, permisos por propietario, protección de administradores, cambio obligatorio, expiración y revocación, identidad y contraseñas con límites, nombres Unicode/numéricos, colisiones repetidas, idempotencia y errores CSV, recuperación de un lote incompleto y rollback si falla auditoría. La prueba de consultas compara listas de 10 y 100 registros para detectar crecimiento por fila.

ESLint, Pint y Composer validate aprobados. La compilación Vite final terminó correctamente. Las evidencias JSON se incluyen en la comprobación de formato. Cada obligación se evalúa por su propia evidencia en la matriz.

## Navegador real

Se utilizó el navegador Chromium nativo de Orca por su CLI. Servidor local 127.0.0.1:8015 con APP_ENV=local, APP_DEBUG=false, base MySQL de pruebas, cookie independiente y transporte MAIL_MAILER=array.

Se verificaron inicio y cierre de sesión con administrador, Consulta y Operador. Consulta modificó sus propios nombres y recibió 403 en usuarios/dashboard. Operador recibió 403 en dashboard/importación. Sus menús reflejaron los permisos de base de datos.

Se creó una persona desde el formulario, se buscó, editó y eliminó lógicamente. Se navegó a la página 2 del listado. Se creó una cuenta, se cerró la credencial temporal sin capturarla ni imprimirla, se cambió su rol y se desactivó. Se creó, editó y eliminó un rol sintético con permisos.

Se importó un CSV con una fila válida y otra inválida. Se visualizaron conteo, fila y error. Se repitió el archivo sin crear duplicados. El último ajuste de UI muestra las claves de los campos reportados por backend.

Se abrió la ruta de reset con sesión activa y token ficticio, se visualizó el formulario y se verificó el rechazo del token en pantalla. La solicitud de recuperación para una cuenta sintética devolvió el mensaje genérico. La validez y uso único del token real se probaron automáticamente con notificaciones simuladas. El transporte del servidor de navegador permaneció en array.

La expiración/revocación se observó también visualmente al invalidarse la sesión del navegador durante la reconstrucción de la base de pruebas. Esa captura no acredita por sí sola expiración temporal, cubierta por la prueba con reloj controlado.

Se inspeccionaron capturas a 390x844 y escritorio de bienvenida, dashboard, personas, usuarios, auditoría, roles e importación. Las tablas anchas usan desplazamiento horizontal dentro de sus contenedores. El menú móvil cerrado queda inert. Escape lo cierra y devuelve foco al botón Menú, comprobado mediante teclado y DOM.

La consola consultada terminó con cero entradas. La captura de red conservada muestra respuestas de éxito y 401/403/422 esperados en pruebas de expiración, permisos y token inválido. No se observaron respuestas 500 en esa captura. Los registros se limitan a URL, método, estado y tipo MIME.

## Base de datos y rendimiento

MySQL 8.4.13. EXPLAIN de búsqueda por identificación sintética usa people_identification_unique, acceso const, una fila estimada y Using index. El [plan](evidence/explain.json) es de la base aislada. Esto justifica ese índice para esa consulta, sin atribuir mejoras medidas a todo el sistema ni a las búsquedas con comodín inicial.

Las migraciones de pruebas se reconstruyeron y revirtieron mediante DatabaseMigrations. El procedimiento de resumen se invocó desde la prueba de dashboard. El SQL de referencia está en database/sql/dashboard.sql, y las migraciones son la vía normal de instalación.

## Decisiones de negocio y compatibilidad

El dominio generado usa IDENTITY_EMAIL_DOMAIN, con mail.com como valor por defecto tomado del ejemplo del PDF. Si no existe segundo apellido, su inicial se omite. El nombre de usuario se translitera a ASCII, se completa hasta ocho caracteres cuando es corto y añade mayúscula y número. Colisiones de correo reciben sufijo numérico. Las restricciones únicas protegen la concurrencia.

El autoservicio permite nombres, apellidos y nacimiento. Identificación, correo, cuenta asociada y rol quedan fuera de sus campos editables. Los intentos fallidos de bienvenida son los anteriores al último login exitoso. Las métricas históricas de sesiones e intentos proceden de auditoría, y las sesiones activas requieren vigencia y coincidencia con el hash activo.

Las contraseñas admiten de 8 caracteres a 72 bytes, mayúscula Unicode, signo y ausencia de espacios. Se añadió el límite por bytes para bcrypt. Se reprodujo que dos sufijos diferentes después del byte 72 verifican contra el mismo hash sin esa protección. Las pruebas cubren rechazo de entradas largas y aceptación del límite.

## Limitaciones

El plazo de siete horas y cualquier ampliación pertenecen al ejercicio ya finalizado; por decisión del usuario no se evalúan como condiciones actuales de aceptación. No se reconstruyen tiempos ni comunicaciones retroactivamente.

El CI de GitHub para el commit 06b2cad8 ejecutó en un runner Ubuntu efímero la instalación Composer/npm, build Vite, migraciones y suite Laravel en MySQL, y migraciones más seeders en PostgreSQL 16 ([ejecución](https://github.com/Mash-Light/GESTION-USUARIOS/actions/runs/49161815248)). No se realizó un despliegue de producción en un host Linux independiente, que queda fuera del alcance de esta prueba. El desarrollo y la suite de Laravel usan MySQL; no se afirma que la aplicación completa haya sido migrada o probada en PostgreSQL.

Con autorización explícita se normalizaron dos nombres de usuario y cinco identificaciones sintéticas de desarrollo. Se verificó que correos y hashes de contraseña permanecieran idénticos y que se conservaran siete personas y dos cuentas. Se aplicó la migración técnica y se sincronizaron los roles y menú predeterminados. La rutina de desarrollo devolvió los seis campos esperados. La revisión posterior encontró cero identificaciones o usernames inválidos. El respaldo privado guarda solo los campos afectados y la definición anterior de la rutina, fuera de Git.

## Actualización visual de entrega

La interfaz se migró desde el ZIP de Bolt, con JSX/CSS originales adaptados a Umanage y datos reales. La revisión posterior de escritorio/móvil y sus límites están en [MIGRACION-VISUAL-BOLT.md](MIGRACION-VISUAL-BOLT.md). Las capturas anteriores de esta carpeta son históricas y corresponden al diseño previo, con datos sintéticos. No acreditan el diseño nuevo. El acceso actualizado sin datos personales se incluye como login-bolt-desktop.png y login-bolt-mobile.png.
