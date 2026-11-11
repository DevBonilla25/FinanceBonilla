<laravel-boost-guidelines>
=== reglas fundamentales ===

# Directrices de Laravel Boost

## Contexto fundamental

Esta aplicación utiliza Laravel sobre PHP 8.5. Usa siempre las API correspondientes a la versión principal instalada de cada paquete; no supongas versiones.

Antes de utilizar la API de un paquete, confirma su versión instalada:

- Paquetes PHP: ejecuta `composer show --direct` o `composer show <vendor/package>`.
- Paquetes JavaScript: revisa `package.json`.

## Activación de habilidades

El proyecto dispone de habilidades específicas en `**/skills/**`. Debes activar la habilidad pertinente siempre que trabajes en ese dominio.

## Convenciones

- Sigue las convenciones existentes. Antes de crear o editar un archivo, revisa archivos vecinos para respetar estructura, enfoque y nombres.
- Usa nombres descriptivos para variables y métodos; por ejemplo, `isRegisteredForDiscounts` en lugar de `discount()`.
- Reutiliza componentes existentes antes de crear otros nuevos.

## Verificación

- No crees scripts de verificación ni uses Tinker cuando las pruebas existentes cubran y demuestren el comportamiento. Prioriza pruebas unitarias y funcionales.

## Estructura y arquitectura

- Conserva la estructura de directorios existente y no crees carpetas base nuevas sin aprobación.
- No modifiques dependencias sin aprobación.

## Compilación del frontend

- Si un cambio visual no aparece o surge `Unable to locate file in Vite manifest`, ejecuta `npm run build` o solicita ejecutar `npm run dev` o `composer run dev`.

## Archivos de documentación

- Crea documentación únicamente cuando el usuario la solicite expresamente.
- Redacta en español los archivos Markdown propios del proyecto.

=== reglas de boost ===

# Laravel Boost

## Herramientas

- Prefiere las herramientas de Laravel Boost frente a alternativas manuales como comandos de consola o lecturas directas.
- Usa `database-query` para consultas de solo lectura en lugar de SQL desde Tinker.
- Usa `database-schema` para inspeccionar tablas antes de crear migraciones o modelos.
- Usa `get-absolute-url` antes de compartir una URL del proyecto.
- Usa `browser-logs` para errores recientes del navegador e ignora registros antiguos.

## Búsqueda de documentación

- Usa `search-docs` antes de cambios que dependan de API, comportamiento, configuración o sintaxis específica de versiones del ecosistema Laravel.
- Omítelo para cambios exclusivamente textuales donde la documentación técnica no sea relevante.
- Proporciona `packages` cuando conozcas los paquetes implicados.
- Realiza varias consultas amplias por tema, por ejemplo `['rate limiting', 'routing rate limiting', 'routing']`.
- No incluyas nombres de paquetes en el texto de la consulta porque ya se proporcionan por separado.

### Sintaxis de búsqueda

1. Palabras sueltas aplican lógica AND con derivación automática.
2. Usa comillas para frases exactas: `"infinite scroll"`.
3. Combina palabras y frases: `middleware "rate limit"`.
4. Usa varias consultas para lógica OR.

## Reglas del proyecto

- Si existe `.ai/rules`, antes de planificar o editar abre `.ai/rules/index.md`, lee cada regla cuyo patrón cubra las rutas implicadas y busca palabras clave dentro de `.ai/rules` para detectar reglas adicionales.
- No escribas código hasta haber leído y aplicado todas las reglas coincidentes.

## Artisan

- Ejecuta comandos Artisan directamente, por ejemplo `php artisan route:list`.
- Usa `php artisan list` para descubrir comandos y `php artisan [command] --help` para revisar opciones.
- Inspecciona rutas mediante `php artisan route:list` y sus filtros `--method`, `--name`, `--path`, `--except-vendor` y `--only-vendor`.
- Lee configuración mediante `php artisan config:show` con notación de puntos o desde los archivos de `config/`.

## Tinker

- Usa Tinker únicamente para depuración dentro del contexto de la aplicación.
- No crees modelos sin aprobación; prioriza pruebas con factories y comandos Artisan existentes.
- Usa comillas simples para evitar expansión del shell: `php artisan tinker --execute 'User::where("active", true)->count();'`.

=== reglas de php ===

# PHP

- Usa llaves en todas las estructuras de control, incluso cuando tengan una sola línea.
- Usa promoción de propiedades del constructor de PHP 8.
- No dejes constructores públicos vacíos sin parámetros, salvo que sean privados.
- Declara tipos de retorno y tipos de todos los parámetros.
- Usa claves `TitleCase` en enumeraciones.
- Prefiere bloques PHPDoc frente a comentarios en línea.
- Añade comentarios en línea solo para lógica excepcionalmente compleja.
- Documenta formas de arrays mediante PHPDoc.

=== reglas de despliegue ===

# Despliegue

- Laravel Cloud permite desplegar y escalar aplicaciones Laravel.
- Activa la habilidad `deploying-to-cloud` al desplegar, configurar recursos o diagnosticar Laravel Cloud.

=== reglas principales de laravel ===

# Trabajar al estilo Laravel

- Usa comandos `php artisan make:` para crear archivos compatibles con el framework.
- Para clases PHP genéricas usa `php artisan make:class`.
- Pasa `--no-interaction` a todos los comandos Artisan y utiliza las opciones correspondientes.

### Creación de modelos

- Al crear modelos, genera factories y seeders útiles. Consulta `php artisan make:model --help` para las opciones disponibles.

## API y recursos Eloquent

- Para API nuevas, usa por defecto recursos Eloquent y versionado, salvo que las rutas existentes sigan otra convención.

## Generación de URL

- Prefiere rutas con nombre y la función `route()` al enlazar páginas internas.

## Pruebas

- Usa factories al crear modelos en pruebas y revisa primero sus estados disponibles.
- Sigue la convención existente para `$this->faker` o `fake()`.
- Crea pruebas con `php artisan make:test --phpunit {name}` y usa `--unit` solo para pruebas unitarias. La mayoría deben ser funcionales.

=== reglas de pint ===

# Laravel Pint

- Si modificas PHP, ejecuta `vendor/bin/pint --dirty --format agent` antes de finalizar.
- No uses `vendor/bin/pint --test --format agent`; permite que Pint corrija el formato.

=== reglas de phpunit ===

# PHPUnit

- El proyecto usa PHPUnit.
- No incluyas el directorio de la suite en el nombre del comando; usa `SomeFeatureTest`, no `Feature/SomeFeatureTest`.
- Lee la habilidad `testing-best-practices` para cobertura, nombres, estructura, aislamiento y revisión.
- Ejecuta primero el conjunto mínimo relevante mediante `php artisan test --compact` con ruta o `--filter`.
- Vuelve a ejecutar cada prueba después de modificarla.
- También puedes invocar directamente `vendor/bin/phpunit` con los mismos filtros.

</laravel-boost-guidelines>
