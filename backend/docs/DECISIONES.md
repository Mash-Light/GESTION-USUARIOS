# Decisiones y adaptación de motor

## Arquitectura elegida

Laravel MVC modular con controladores HTTP, servicios de negocio y modelos Eloquent, API JSON y React del mismo origen. Esta separación evita una infraestructura distribuida innecesaria para una prueba de siete horas y concentra autenticación, CSRF y permisos en un solo servidor. La autorización se comprueba en el servidor y los controles de React reflejan esas decisiones.

La sesión Laravel usa cookie HTTP-only, SameSite y CSRF. El marcador de sesión del usuario invalida sesiones anteriores. Los bloqueos de fila y restricciones únicas protegen invariantes concurrentes. Las pruebas deben comprobar que dos peticiones simultáneas no dejan más de una sesión utilizable. El alcance de pruebas y sus resultados se registra en TRAZABILIDAD.md.

## MySQL

MySQL 8.4 LTS es uno de los tres motores permitidos. Aporta transacciones InnoDB, claves foráneas, restricciones únicas, bloqueo de filas y rutinas. La elección original estuvo influida por disponibilidad local y su comparación inicial fue insuficiente. La entrega actual conserva el motor autorizado y verifica los requisitos concretos. No hay un requisito demostrado que obligue a migrar para completarla.

El código utiliza consultas parametrizadas. El SQL de rutina es DDL estático sin entradas de usuario. Los parámetros de ordenamiento se validan contra listas de columnas permitidas porque los identificadores SQL no se parametrizan como valores.

## PostgreSQL como alternativa

El CI comprobó en PostgreSQL 16 la ejecución de migraciones y seeders en una base efímera. Esto no constituye una migración del entorno del proyecto ni una ejecución de toda la suite Laravel en PostgreSQL; desarrollo y pruebas funcionales siguen usando MySQL. Crear bases y cuentas independientes, usar PDO PostgreSQL y la conexión pgsql, y ejecutar las migraciones en un entorno vacío aislado. Sustituir tipos unsigned por enteros con CHECK donde se necesite la misma restricción y revisar booleanos, autoincrementos, JSON, fechas y colaciones.

Reescribir la rutina MySQL como función PostgreSQL que retorne una tabla o procedimiento con contrato de salida equivalente, y cambiar su invocación. Revisar COLLATION y sensibilidad a mayúsculas y acentos para identidad, comparación de correo y LIKE/ILIKE. Mantener normalización consistente y los índices únicos. Probar registros eliminados lógicamente y secuencias tras importar datos.

Las transacciones y FOR UPDATE de Eloquent tienen soporte en ambos motores, pero deben repetirse pruebas de aislamiento, deadlocks, retries y sesiones. PostgreSQL invalida la transacción después de ciertos errores SQL, así que las capturas de duplicados dentro de una transacción necesitan rollback o savepoint. Revisar toda lógica que atrape QueryException y continúe. MySQL puede ejecutar DDL con commit implícito, mientras muchas operaciones DDL de PostgreSQL son transaccionales.

Volver a obtener EXPLAIN en el motor destino. Repetir pruebas funcionales, concurrencia, migraciones y restauración. Las políticas RLS de PostgreSQL serían una decisión adicional con su propio contrato y pruebas.

## Límites de entrega

Las siete horas y cualquier comunicación externa solo pueden verificarse con registros reales. La revisión del PDF distingue el modelo ilustrativo de sus reglas obligatorias. Los pendientes verificables se mantienen en la matriz. La documentación Linux describe el procedimiento, y debe registrarse por separado cualquier ejecución real en Linux.
