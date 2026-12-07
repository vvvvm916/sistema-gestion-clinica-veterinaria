# SGCV

Sistema de Gestión Clínica Veterinaria para administrar la operación de una clínica veterinaria. Está desarrollado con Laravel 13 y requiere PHP 8.3 o superior.

## Funcionalidades

- **Usuarios y roles:** administración de cuentas con permisos para administración, veterinaria y recepción.
- **Clientes y mascotas:** gestión de dueños y sus mascotas.
- **Agenda:** programación y seguimiento de citas, con prevención de cruces de horario por veterinario.
- **Historias clínicas:** registro de consultas, hospitalizaciones, diagnósticos, tratamientos, vacunas y productos utilizados.
- **Inventario:** productos, existencias y alertas de bajo stock o vencimiento.
- **Comprobantes internos:** emisión y seguimiento de saldos y abonos. No son comprobantes fiscales ni pagos en línea.
- **Reportes:** resumen de citas, cobros e inventario por rango de fechas. Se pueden descargar en PDF; cada generación registra el usuario, el período y la fecha.

## Puesta en marcha local

1. Instala las dependencias de PHP:

   ```bash
   composer install
   ```

2. Crea la configuración local y genera la clave de la aplicación:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Configura la conexión a la base de datos en `.env`. Para SQLite, crea el archivo indicado en `DB_DATABASE`; luego ejecuta las migraciones:

   ```bash
   php artisan migrate
   ```

4. Inicia el servidor de desarrollo:

   ```bash
   php artisan serve
   ```

La aplicación estará disponible en `http://127.0.0.1:8000`. Crea o configura las cuentas de usuario según las necesidades del entorno; no se publican credenciales de acceso en esta guía.

## Pruebas y formato

```bash
php artisan test
vendor/bin/pint
```
