# Migración visual desde Bolt

Fuente de aceptación: `project-bolt-sb1-rxmcbwrb.zip`, entregado por el usuario. Se inspeccionaron `src/App.tsx`, `src/index.css`, manifiesto y configuración. El ZIP no contiene imágenes ni fuentes locales: sus gráficos son SVG/CSS y sus fuentes originales son DM Sans y Manrope vía Google Fonts.

## Implementación y trazabilidad

| Criterio                                  | Implementación                                                                                | Evidencia / estado                                                                    |
| ----------------------------------------- | --------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| Usar el código original directamente      | Login JSX y CSS trasladados; Brand extraído del original; sin reinterpretar la composición    | Inspección de fuente y capturas de acceso realizadas                                  |
| Identidad Umanage                         | Brand, textos y marca del espacio                                                             | Captura real del acceso                                                               |
| Degradados, retícula, órbitas, formulario | Estilos originales en `resources/css/app.css`                                                 | Revisados en navegador a 1440×1000 y 390×844                                          |
| Fuentes originales                        | Fontsource DM Sans 5.3.1 y Manrope 5.3.2 locales                                              | Google Fonts fue bloqueado por CSP; corregido sin relajar CSP                         |
| Iconos originales                         | Lucide React 1.91.0; imports SVG individuales                                                 | Lint y compilación correctos                                                          |
| Menú blanco, barra superior, perfil       | `AppShell.jsx`; navegación y permisos originales conservados                                  | Verificado con sesión administradora; capturas y navegación real                      |
| Indicadores y encabezado                  | `screens/BoltDashboard.jsx`                                                                   | API real y composición comparados en navegador                                        |
| Gráficos de sesiones y accesos            | `components/DashboardCharts.jsx`, `Services/DashboardActivity.php`                            | Agregación real de auditoría; pruebas de límites y ausencia de datos aprobadas        |
| Tabla, búsqueda, filtros, paginación      | Endpoint `/api/users` y hook paginado existente                                               | Verificado con sesión administradora; capturas y navegación real                      |
| Pantallas adicionales                     | Módulos existentes preservados; CSS anterior aislado en capa `legacy` dentro de `modules.css` | Módulos abiertos en escritorio; revisión de navegación y adaptación móvil             |
| Acciones reales                           | Se omiten soporte, notificaciones, columnas y preferencias ficticias del prototipo            | No se copian acciones sin implementación                                              |
| Sesiones                                  | No se copia «Mantener la sesión activa»: no existe ese contrato en el backend actual          | Diferencia deliberada para preservar comportamiento real                              |
| Datos y seguridad                         | Sin Supabase, estadísticas simuladas, tendencias inventadas ni credenciales del prototipo     | Backend Laravel y MySQL conservados                                                   |
| Comparación final                         | Prototipo aislado y aplicación ejecutados en navegador nativo                                 | Acceso y dashboard comparados; módulos inspeccionados; diferencias justificadas abajo |

## Validaciones ejecutadas

- Suite existente: 32 pruebas, 259 aserciones aprobadas en MySQL de pruebas aislada, incluyendo concurrencia.
- Nueva agregación: 2 pruebas, 8 aserciones aprobadas; ventana de siete días, eventos pertinentes, ceros y exclusión de eventos antiguos.
- ESLint, Prettier y Laravel Pint aprobados; build Vite correcto.
- Detectado y corregido durante inspección: interferencia de los estilos antiguos del formulario y bloqueo CSP de las fuentes externas.
- Comparación autenticada completada para dashboard, menú y encabezado. Personas, usuarios, auditoría, importación, roles y perfil abren sin errores visibles; no se ejecutaron mutaciones manuales en la base principal. La regresión de operaciones y permisos está cubierta por la suite existente, sin equivaler a una prueba manual exhaustiva.

## Referencia aislada y evidencias

Referencia: `http://127.0.0.1:5180`. Aplicación: `http://127.0.0.1:8015`.

Archivos de referencia, copias de los dos archivos que tenían cambios previos y capturas: carpeta `bolt-reference-visual` del chat-scratch de esta sesión, fuera del repositorio. Su subcarpeta `evidence` contiene las capturas de acceso de ambas versiones en escritorio y móvil y las referencias de dashboard de Bolt.

El prototipo conserva su simulación exclusivamente en su carpeta aislada; no accede a la base del proyecto. Las credenciales sintéticas de su formulario no son cuentas reales.

El usuario inició sesión manualmente. Se continuó la revisión sin cambiar contraseñas ni cuentas. La aceptación estética final corresponde al usuario.

## Dependencias

Lucide se reutiliza para mantener la iconografía del ZIP, conforme a https://lucide.dev/guide/react/getting-started. Fuentes servidas localmente según https://fontsource.org/fonts/manrope/use/. Se mantienen las licencias incluidas en sus paquetes. No se instala Supabase en Laravel ni se cambia React, Vite o el motor de datos.

No se realizaron commits ni publicaciones.

## Revisión autenticada

- Comparación real de dashboard a 1440×1000 y 390×844, escala 1. Se conservaron capturas de ambas versiones. Las capturas móviles se repitieron tras finalizar las transiciones para evitar imágenes intermedias.
- Búsqueda sin coincidencias y filtro de bloqueados muestran el estado vacío; restablecer filtros recupera los registros. Paginación deshabilitada cuando solo hay una página; no hay suficientes datos reales para comprobar manualmente una segunda página.
- Formulario móvil de personas: abre como diálogo, campos vacíos inválidos y cierre con Escape, sin persistir cambios.
- Menú móvil: apertura y cierre con Escape comprobados; menú cerrado inert y geometría fuera de pantalla. Se añadió contención del foco y main inert cuando abre.
- Se inspeccionaron personas, usuarios, auditoría, importación, roles y perfil. Sin desbordamiento horizontal en las comprobaciones de escritorio y móvil; las tablas mantienen desplazamiento interno.
- Consola consultada sin errores. Llamadas de auth/me, dashboard, users, roles y permissions con estado 200 tras actualización final.
- Corregido buscador sin estilos en módulos y añadidas agrupaciones reales de configuración.

### Diferencias deliberadas y alcance pendiente

El gráfico cambia de forma según los datos reales y usa segmentos entre observaciones diarias; no reproduce la curva ficticia del prototipo. No hay porcentajes comparativos inventados. Indicadores de personas y bloqueos sustituyen métricas ficticias. La tabla muestra creación en lugar de un último acceso no disponible en el endpoint. Paginación usa el contrato real y el volumen disponible. No hay soporte, notificaciones ni opciones de columnas simuladas. No se copia «Última revisión hoy» ni se afirma estabilidad sin evidencia.

Las pantallas que Bolt no contiene se conservan funcionales con el lenguaje de sus paneles, tablas y controles; no existe una referencia original para afirmar equivalencia visual en esos módulos. No se ha realizado una auditoría WCAG completa con lector de pantalla ni una nueva prueba manual de todos los flujos con distintos roles. No se envían correos ni se alteran registros principales durante esta revisión.
