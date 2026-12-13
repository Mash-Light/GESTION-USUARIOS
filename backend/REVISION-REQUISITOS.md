# Revisión frente a la prueba técnica

Este informe conserva la auditoría histórica anterior a las correcciones. La revisión vigente, con las tres páginas y el diagrama inspeccionados, está en [la matriz de trazabilidad](docs/TRAZABILIDAD.md) y [las verificaciones de entrega](docs/VERIFICACIONES.md). Las diferencias enumeradas a continuación deben consultarse con su estado actualizado en esos documentos.

Revisión del texto del PDF original y del código existente. El diagrama de la segunda página es una imagen propuesta como ejemplo y no pudo inspeccionarse visualmente con las herramientas PDF disponibles en esta sesión.

## Funcionalidad comprobada

- Inicio y cierre de sesión por navegador, bloqueo al tercer fallo y sesión única secuencial mediante pruebas automatizadas.
- Creación, edición y eliminación lógica de personas. Creación, cambio de rol y desactivación de una cuenta sintética desde Orca.
- Gestión de un rol sintético y sus permisos desde Orca. Menú consultado desde base de datos.
- Importación CSV válida, repetición idempotente y rechazo de cabeceras inválidas desde Orca.
- Correo de recuperación recibido en una cuenta proporcionada por el usuario y cambio de contraseña confirmado por el usuario. La prueba automatizada comprueba el uso único del token con correo simulado.
- Dashboard, auditoría y vistas principales cargaron desde Orca. Se capturó una vista móvil de importación. Las capturas permanecen en la carpeta privada de la conversación y contienen información de la cuenta local.
- MySQL y el procedimiento `sp_dashboard_summary` se ejercitan mediante pruebas de integración. La prueba concurrente existente comprueba provisión de identidades con dos procesos.

## Diferencias y pendientes frente al PDF

1. El correo generado usa `nombre.apellido@usuarios.local`. Debe generarse con inicial del primer nombre, primer apellido e inicial del segundo apellido, dominio y sufijo conforme al ejemplo solicitado. Debe mantenerse la unicidad concurrente.
2. Falta aplicar la regla obligatoria de nombre de usuario: 8 a 20 caracteres alfanuméricos, al menos una mayúscula y un número. La generación actual utiliza minúsculas y punto.
3. La identificación valida diez dígitos y unicidad, pero no rechaza cuatro dígitos iguales consecutivos. La misma regla debe aplicarse al CSV.
4. La contraseña exige 12 caracteres, pero no valida explícitamente mayúscula, signo ni ausencia de espacios. Debe armonizarse con el mínimo y las demás condiciones del PDF.
5. Falta autorización por propietario para que usuarios comunes editen sus datos permitidos y la protección contra modificación de otros administradores. Proteger solo la cuenta propia no cubre esa condición.
6. El seeder concede `imports.create` a Operador. El PDF reserva la carga masiva al administrador. Debe garantizarse también en el servidor.
7. Falta la bienvenida con última sesión e intentos fallidos y completar los indicadores de sesiones e intentos fallidos del dashboard administrativo.
8. Las consultas paginan y permiten búsqueda básica, pero faltan controles de paginación y ordenamiento en la SPA y una cobertura completa de filtros y ordenamiento del servidor.
9. El backend registra hasta 100 errores de filas CSV, pero la interfaz muestra solo conteos. Falta presentar los errores individuales y documentar claramente el tratamiento de lotes incompletos.
10. La prueba de sesión única es secuencial. Falta una prueba real de inicios simultáneos. La prueba concurrente existente cubre la generación de identidades, no ese caso.
11. Falta justificar un índice con `EXPLAIN`, documentar la adaptación a otros motores y completar instrucciones de instalación, permisos y diagnóstico de logs en Linux.
12. Faltan pruebas visuales completas con un rol limitado, estados de carga y vista móvil de todas las pantallas. El navegador solo se probó en vista móvil de importación.
13. Revisar la recuperación al abrir el enlace mientras existe una sesión activa y verificar las reglas de expiración, cierre y revocación en todos los casos límite.

La contraseña de aplicación SMTP se configura localmente fuera de Git. La entrega real del correo se verificó con el usuario; no se incluyen credenciales ni enlaces en esta documentación.
