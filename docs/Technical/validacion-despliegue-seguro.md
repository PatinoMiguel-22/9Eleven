# Lista de validación y despliegue seguro — 9Eleven

Esta guía complementa el README y debe seguirse antes de integrar cambios en `main` o desplegar en Alwaysdata/Render.

## Antes de integrar un Pull Request

- [ ] Revisar el diff completo y confirmar que no se eliminó código o documentación existente sin autorización.
- [ ] Ejecutar `composer validate --no-check-publish`.
- [ ] Ejecutar `find . -path ./vendor -prune -o -name "*.php" -exec php -l {} +`.
- [ ] Ejecutar `node --test tests/*.test.js`.
- [ ] Ejecutar `php tests/recuperacionContrasenaTest.php`.
- [ ] Ejecutar pruebas de integración contra una base MariaDB desechable.
- [ ] Verificar CSRF, autorización y validación de datos en cada POST que modifique datos.
- [ ] Revisar que ningún secreto, token, contraseña o dato personal real se haya agregado al diff.
- [ ] Confirmar que los cambios SQL se puedan aplicar sobre una copia de una base existente.

## Preparación de base de datos

1. Crear respaldo consistente de la base de datos y conservarlo fuera del repositorio.
2. Registrar versión/fecha del respaldo y confirmar que puede restaurarse.
3. Aplicar migraciones en una copia de ensayo.
4. Comparar estructura y conteos de tablas antes/después.
5. Ejecutar pruebas de ventas, entradas, reportes, autenticación y recuperación.
6. Definir procedimiento de reversión antes de producción.

No ejecutar scripts de inicialización sobre una base de datos que ya contiene información. Los scripts de inicialización de Docker suelen ejecutarse únicamente cuando el volumen está vacío; recrear el volumen puede destruir datos.

## Alwaysdata

- [ ] Confirmar PHP 8.3 y extensiones PDO MySQL requeridas.
- [ ] Confirmar que `config.local.php` existe en el servidor y no está versionado.
- [ ] Confirmar permisos restringidos del archivo de configuración.
- [ ] Confirmar variables SMTP y URL base sin imprimir secretos en logs.
- [ ] Confirmar que el checkout del servidor usa la rama/commit aprobado.
- [ ] Ejecutar Composer con dependencias de producción.
- [ ] Probar login, CRUD, ventas, entradas, reportes, recuperación de contraseña y cierre de sesión.
- [ ] Tener identificado el commit anterior para rollback de código.

## Render

- [ ] Confirmar que las variables de entorno DB y SMTP están configuradas en Render.
- [ ] Confirmar conectividad TLS con el proveedor MySQL compatible.
- [ ] Confirmar que el puerto dinámico se configura correctamente.
- [ ] Construir y probar localmente la imagen Docker con configuración de prueba.
- [ ] Preferir una imagen etiquetada con SHA del commit para trazabilidad.
- [ ] Confirmar que el volumen/base de datos persistente no se recrea accidentalmente.
- [ ] Probar health check y operaciones principales después del deploy.
- [ ] Mantener disponible la imagen anterior para rollback.

## Pruebas funcionales mínimas después del despliegue

1. Iniciar sesión y cerrar sesión.
2. Crear un producto de prueba con stock inicial conocido.
3. Registrar una entrada y verificar el incremento exacto.
4. Registrar una venta válida y verificar el descuento exacto.
5. Intentar vender más unidades de las disponibles y confirmar que no cambia ningún dato.
6. Provocar un error controlado durante una transacción en ambiente de prueba y comprobar rollback.
7. Confirmar que alerta de stock bajo coincide con stock actual y mínimo.
8. Confirmar que los reportes reflejan los movimientos de prueba.
9. Probar formularios en móvil, zoom y navegación por teclado.

## Regla de publicación

Un Pull Request aprobado no equivale a autorización automática para desplegar. La integración en `main` y la publicación en producción deben ser acciones explícitas del responsable del repositorio, después de revisar CI, migraciones y respaldo.
