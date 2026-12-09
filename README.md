<div align="center">

# S.R.C. · Sistema de Reservas de Computadores

### Universidad de Pamplona

Gestión centralizada de reservas, computadores, aulas y seguimiento de préstamos.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white)
![Database](https://img.shields.io/badge/Base%20de%20datos-MySQL%20%7C%20SQLite-4479A1?logo=mysql&logoColor=white)

</div>

---

## Acerca del sistema

S.R.C. es una aplicación web desarrollada con Laravel para consultar disponibilidad y gestionar el préstamo de computadores y aulas de cómputo. Incluye controles de acceso por roles, registro de entregas y devoluciones, notificaciones y trazabilidad del estado de los recursos.

## Funcionalidades

| Módulo | Descripción |
| --- | --- |
| **Disponibilidad y reservas** | Consulta de computadores y aulas, selección de bloques horarios y gestión del ciclo de reserva. |
| **Tickets con QR** | Ticket de reserva imprimible y validación pública mediante enlace firmado. |
| **Entregas y devoluciones** | Registro de entrega y devolución por personal autorizado, con revisión de componentes y novedades. |
| **Informes de uso** | Historial vinculado a la reserva con responsable, recurso, revisión física y observaciones; incluye presentación para impresión. |
| **Inventario** | Administración de computadores, aulas y bloques horarios. |
| **Notificaciones y recordatorios** | Avisos relacionados con los cambios de estado de las reservas y recordatorios programados. |
| **Usuarios y seguridad** | Roles y permisos, verificación en dos pasos y suspensión temporal o definitiva de cuentas. |
| **Estadísticas y reportes** | Dashboard y reportes de ocupación, con opciones de exportación. |

### Roles principales

El acceso se controla con permisos asociados a los roles **Estudiante**, **Docente**, **Celador** y **Administración**. Las acciones disponibles dependen del permiso asignado.

## Tecnologías

- **Servidor:** PHP 8.1+, Laravel 11, Composer y Eloquent ORM.
- **Interfaz:** Blade, HTML, Sass/CSS, JavaScript, Laravel-AdminLTE y Bootstrap.
- **Base de datos:** MySQL para la aplicación; SQLite está configurado para pruebas.
- **Componentes:** Spatie Laravel Permission, Laravel Sanctum, SweetAlert2 y Chart.js.
- **Integraciones:** generación de QR, PDF y exportación a Excel.
- **Herramientas:** Vite y Laravel Mix están declarados en el proyecto; PHPUnit y Laravel Pint.

## Requisitos

- PHP 8.1 o superior y extensiones requeridas por Laravel.
- Composer.
- Node.js y npm.
- MySQL (o una conexión compatible configurada en Laravel).

## Instalación local

1. Clona el repositorio y entra al directorio:

   ```bash
   git clone <URL_DEL_REPOSITORIO>
   cd sistema-computadores
   ```

2. Instala las dependencias:

   ```bash
   composer install
   npm install
   ```

3. Configura el entorno. Copia `.env.example` a `.env`, crea una base de datos y completa las variables `DB_*` y de correo según tu entorno.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Ejecuta las migraciones y, si necesitas datos de ejemplo, los seeders:

   ```bash
   php artisan migrate --seed
   ```

5. Compila los recursos y levanta la aplicación:

   ```bash
   npm run build
   php artisan serve
   ```

   Para trabajar con recarga de recursos durante el desarrollo, usa `npm run dev` en otra terminal.

> En Windows puedes copiar `.env.example` manualmente o ejecutar `Copy-Item .env.example .env` en PowerShell.

## Recordatorios programados

El comando `reservas:recordatorios` está programado para ejecutarse cada minuto. En desarrollo local puede mantenerse activo con:

```bash
php artisan schedule:work
```

En producción, configura el scheduler de Laravel en el entorno de despliegue para que ejecute las tareas programadas.

## Pruebas y formato

```bash
php artisan test
vendor/bin/pint --test
```

Las pruebas usan la configuración de base de datos de `phpunit.xml`; SQLite está disponible para ese propósito.

## Estructura del proyecto

```text
app/                 Controladores, modelos, servicios, middleware y notificaciones
database/            Migraciones, seeders y factories
resources/views/     Vistas Blade, correos y recursos de interfaz
routes/              Rutas web y de consola
tests/               Pruebas automatizadas
```

---

<div align="center">
Desarrollado para apoyar la gestión de recursos tecnológicos de la Universidad de Pamplona.
</div>
