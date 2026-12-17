# Auditoría técnica inicial y plan de mejora — 9Eleven

**Fecha:** 17 de diciembre de 2026  
**Base revisada:** rama `main` (commit `2d0693daddb266b2b82911bf449e80889284aba2`)  
**Alcance de esta entrega:** inspección estática del árbol, configuración, esquema SQL, módulos principales, migraciones y workflows. No equivale a una prueba dinámica ni a una auditoría de penetración.

## Principios de intervención

- No se elimina código existente como estrategia de refactorización. Las correcciones deben modificar o extender lo necesario y conservar el comportamiento válido.
- No se modifica `main` directamente. Todo cambio se propone en una rama y mediante Pull Request.
- No se despliega automáticamente desde una rama de trabajo.
- Las migraciones deben ser aditivas, revisables y acompañadas de respaldo y plan de reversión.
- No se deben inventar resultados de pruebas ni afirmar que una funcionalidad está validada si no se ejecutó.

## Arquitectura observada

- Aplicación web PHP nativo con PDO.
- MariaDB/MySQL compatible; despliegue documentado en Alwaysdata y Render/TiDB.
- Vistas PHP, CSS y JavaScript propios; Chart.js local.
- Docker, Docker Compose y GitHub Actions.
- Autenticación basada en sesión con un único rol de administrador declarado en el README.
- Migraciones SQL existentes para entradas y recuperación de contraseña.

## Hallazgos confirmados en lectura estática

### Fortalezas

1. `config.php` configura zona horaria de Bogotá, sesiones con cookies seguras en producción, PDO con excepciones y consultas preparadas nativas.
2. Hay helpers de escape HTML y protección CSRF centralizada.
3. El flujo de ventas utiliza transacción, bloqueo de filas (`FOR UPDATE`), validación de stock en servidor y descuento condicionado para evitar inventario negativo por concurrencia.
4. El registro de entradas agrupa encabezado y detalle en transacción y actualiza existencias.
5. Las alertas se calculan comparando stock actual y mínimo; los reportes se derivan de ventas, entradas y productos.
6. Existe pipeline de pruebas de JavaScript, prueba PHP de recuperación y lint de archivos PHP.

### Riesgos y verificaciones prioritarias

| Prioridad | Hallazgo | Acción propuesta |
|---|---|---|
| Crítica | `docker-compose.yml` contiene credenciales predeterminadas de demostración (`root1234`). | Mantenerlas solo para desarrollo local; documentar que nunca deben reutilizarse en producción y parametrizar con archivo de entorno local excluido de Git. |
| Alta | `config.php` recurre a `config.local.example.php` si no existe configuración local. La plantilla contiene valores locales por defecto. | En producción, fallar de forma segura si faltan variables/credenciales obligatorias; conservar el fallback únicamente en desarrollo explícito. Requiere probar ambos despliegues antes de modificar. |
| Alta | El workflow de Alwaysdata ejecuta `git pull origin main` y Composer en el servidor. | Confirmar que el directorio remoto está en la rama esperada y que la configuración local queda fuera del checkout. Probar procedimiento de rollback. |
| Alta | El despliegue Render usa etiqueta mutable `latest`. | Considerar despliegue por SHA de commit para trazabilidad y rollback reproducible. |
| Alta | El workflow de deploy se dispara al hacer push a `main`; el workflow de pruebas se ejecuta en PR. | Añadir protección de rama y exigir CI verde antes de integrar; verificar configuración en GitHub, no solo YAML. |
| Alta | El SQL inicial incluye cuentas semilla con direcciones de correo y hashes de contraseña. | Confirmar que son datos de demostración autorizados; reemplazarlos por un mecanismo de bootstrap seguro o datos ficticios en una mejora posterior. Nunca publicar credenciales asociadas. |
| Media | Se usan tipos `DOUBLE` para importes monetarios en el esquema. | Evaluar migración compatible a `DECIMAL` con copia de seguridad, validación de redondeos y pruebas de reportes; no hacer conversión directa sin ensayo sobre copia de datos. |
| Media | El README declara un único rol administrador y deja fuera roles múltiples. | No añadir roles hasta definir responsabilidades reales, matriz de permisos y pruebas de autorización. |
| Media | Se encontraron dos rutas de documentación que difieren por espacio final: `docs/Deployment` y `docs/Deployment `. | Normalizar la ruta solo tras verificar enlaces y referencias en todos los documentos y sistemas operativos. No eliminar la carpeta ni sus contenidos. |
| Media | El proyecto tiene pruebas de interfaz y recuperación, pero no se observa cobertura automatizada de transacciones de ventas/entradas ni de integración con DB. | Incorporar pruebas de integración con MariaDB en CI antes de afirmar cobertura funcional completa. |

## Revisión funcional por dominio

### Productos, categorías y proveedores
Los módulos existen y contemplan operaciones de gestión. Antes de extenderlos se debe verificar en detalle validación, protección CSRF, manejo de duplicados y dependencias referenciales. Las eliminaciones deben impedir pérdida accidental de datos relacionados; preferir desactivación lógica si el negocio requiere conservar historial.

### Entradas
El módulo registra encabezado, detalle y suma stock dentro de una transacción. Debe revisarse la protección CSRF del POST, validación de precios/cantidades y la consistencia entre proveedor y productos. Deben probarse rollback y doble envío.

### Ventas
El código consultado valida fecha, producto y cantidades, bloquea filas de producto, calcula precios desde la base de datos y descuenta existencias dentro de transacción. Debe añadirse prueba de integración para stock insuficiente, producto repetido, concurrencia y rollback. El total debe manejarse con precisión decimal.

### Reportes y alertas
Existen reportes de ventas, stock bajo, valoración y movimientos. Debe explicarse claramente que el valor de inventario se calcula con costo de compra registrado y que el KPI de costo vendido es una estimación según el precio de compra actual, no necesariamente el costo histórico de cada lote. Para exactitud contable se requiere conservar costo por lote/entrada.

## Hoja de ruta recomendada

1. **Bloque de seguridad y despliegue:** configuración estricta por entorno, secretos, credenciales locales, trazabilidad de imágenes y rollback.
2. **Integridad del inventario:** pruebas de integración de ventas/entradas, movimientos auditables y ajustes autorizados.
3. **Trazabilidad de costos y vencimientos:** lotes de entrada, fechas de vencimiento cuando aplique, costo histórico y alertas.
4. **Administración:** roles y permisos solo tras aprobación de una matriz de responsabilidades.
5. **Usabilidad y accesibilidad:** pruebas de teclado, etiquetas, contraste, zoom, responsive y tareas con usuarios nuevos.
6. **Documentación ICONIX:** contrastar casos de uso, diagramas y criterios de aceptación con el comportamiento real.

## Criterios de aceptación para futuras mejoras

- No se eliminan archivos ni bloques funcionales existentes sin una justificación explícita y aprobación.
- Cada cambio tiene una motivación de negocio y pruebas reproducibles.
- No se exponen secretos ni datos personales reales en commits, logs o fixtures.
- Las operaciones que modifican inventario son transaccionales y dejan trazabilidad.
- Las migraciones se ensayan sobre una copia de la base de datos y tienen rollback documentado.
- CI valida sintaxis PHP, pruebas JS/PHP y, cuando esté disponible, integración MariaDB.
- Los despliegues de Alwaysdata y Render se validan por separado; este PR no debe disparar despliegue productivo.
- Las limitaciones conocidas se documentan sin presentarlas como funcionalidades terminadas.

## Limitaciones de esta auditoría

Esta revisión es estática y parcial. No se dispuso de credenciales de administración, base de datos de prueba ni acceso a secretos de CI/CD; por tanto, no se ejecutaron ventas reales, migraciones, pruebas de carga, pruebas de accesibilidad automatizadas ni despliegues. Los hallazgos deben convertirse en tareas verificables y no en afirmaciones de cumplimiento.


## Hallazgo adicional: estado de productos y proveedores

En la revisión del CRUD se encontró que el módulo de productos utiliza la columna `productos.activo` para activar/desactivar, pero el esquema inicial y las migraciones anteriores no la crean. Se incorpora la migración aditiva `004_estado_productos.sql`, que añade la columna con valor predeterminado 1 para preservar los productos existentes. Cuando la columna está disponible, ventas y entradas filtran los productos inactivos. Para no bloquear despliegues sobre bases aún no migradas, ambos módulos detectan la ausencia de la columna y muestran temporalmente el catálogo completo; la opción de activar/desactivar queda deshabilitada hasta aplicar la migración. La migración se recomienda después de respaldar la base, pero su ausencia ya no impide operar los flujos de ventas y entradas.

También se corrigió el alta de proveedores para validar que la categoría opcional exista y guardar realmente su identificador; antes se recibía el campo pero siempre se insertaba `NULL`.


## Compatibilidad revisada de conexión a MariaDB y TiDB

El flujo de conexión respeta `DB_PORT`: MariaDB local/Alwaysdata conserva 3306 por defecto y hosts `*.tidbcloud.com` usan 4000 cuando no se configura otro puerto. Se acepta `DB_SSL_CA` y el contenedor propaga ambas variables. Para TiDB Cloud se conserva como alternativa el almacén CA del sistema. No se cambian workflows ni variables existentes; aun así, se debe confirmar que el puerto/host actuales coincidan con el panel Connect del clúster.

La revisión del workflow confirma que los despliegues se ejecutan solo al hacer push a `main`. Un PR abierto no publica imágenes ni actualiza Alwaysdata. El merge sí ejecutará ambos jobs; por eso no se debe integrar hasta haber aplicado y comprobado la migración de esquema en las dos bases de datos.


## Anexo de correcciones aplicadas en la rama de mejora

Esta sección complementa los hallazgos de la inspección inicial. La tabla anterior conserva el diagnóstico de la rama base; no debe interpretarse como el estado actual del código propuesto en el PR.

- **Puerto y TLS de base de datos:** `config.php` consume `DB_PORT` y `DB_SSL_CA`. El puerto predeterminado es 4000 cuando el host corresponde a TiDB Cloud y 3306 en los demás casos. Docker propaga ambas variables. Esto no confirma que los valores configurados en las cuentas reales sean correctos; deben compararse con los paneles de los proveedores.
- **Migración 004 y compatibilidad:** `productos.activo` se detecta antes de filtrar catálogos. Si la columna aún no existe, ventas y entradas continúan con el catálogo existente y el control de activar/desactivar permanece deshabilitado. Cuando existe, ventas y entradas vuelven a comprobar el estado del producto dentro de la transacción y con bloqueo de fila, evitando aceptar un producto que haya sido desactivado después de cargar el formulario.
- **Credenciales de Docker Compose:** se eliminó la contraseña fija del archivo Compose y ahora `MARIADB_ROOT_PASSWORD` es obligatoria. El README muestra cómo definirla sin incorporarla al repositorio.
- **Pruebas pendientes:** aún se requiere una prueba de integración en MariaDB y TiDB, incluyendo bases antes y después de la migración 004. No se ejecutaron migraciones ni pruebas contra las bases productivas.
- **Despliegues:** no se cambiaron los workflows de Alwaysdata ni Render. Un PR no activa esos despliegues; la integración en `main` sí podría activarlos según los workflows actuales, por lo que debe esperarse a la revisión y a la aprobación expresa.
