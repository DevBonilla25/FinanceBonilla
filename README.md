# Finance Bonilla

Plataforma web financiera para la gestión de cartera y cobranza de varias empresas conectadas a Morfeus.

## Funcionalidades principales

- Consulta de cartera vigente directamente desde Morfeus en modo de solo lectura.
- Separación de información por empresa y conexión independiente.
- Filtros por cliente, fechas, zona, vencimiento y empresa.
- Generación de cortes históricos de cartera.
- Registro de gestiones de cobranza y seguimientos.
- Administración de promesas de pago.
- Registro, respaldo, validación y confirmación de cobros.
- Indicadores por empresa, gestor, día, semana y mes.
- Administración de usuarios, roles y permisos.

## Tecnologías

- PHP 8.5.
- Laravel 13.
- Filament 5.
- PostgreSQL para la base de datos de la aplicación.
- SQL Server para las conexiones de lectura a Morfeus.
- Spatie Laravel Permission y Filament Shield para roles y permisos.

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

Configura en `.env` la base PostgreSQL y las conexiones Morfeus antes de iniciar la aplicación.

## Ejecución local

```bash
composer run dev
```

## Pruebas

```bash
php artisan test --compact
```

## Conexiones Morfeus

Las cuentas de SQL Server utilizadas por la aplicación deben tener únicamente permisos de lectura. Cada empresa guarda el nombre de su conexión configurada, mientras las credenciales permanecen exclusivamente en `.env`.

Actualmente se contemplan:

- `company-1`: conexión `morfeus_company_1`.
- `company-2`: conexión `morfeus_company_2`.

## Seguridad

- No guardar credenciales dentro del código ni en la base de datos de la aplicación.
- El acceso a módulos y operaciones depende de los permisos asignados mediante roles.
- Los usuarios solo pueden consultar las empresas que tengan asignadas.
- Los documentos de Morfeus se consultan sin realizar modificaciones sobre sus bases de datos.
