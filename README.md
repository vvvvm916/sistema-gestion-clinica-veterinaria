# SGCV

Sistema de Gestión Clínica Veterinaria, construido con Laravel 13 y PHP 8.3 o superior.

## Instalación local

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

La siembra crea tres usuarios locales: `administrador@sgcv.test`,
`veterinario@sgcv.test` y `recepcionista@sgcv.test`. La contraseña inicial es
`password123`; cámbiala antes de utilizar el sistema fuera de desarrollo.

## Pruebas

```bash
php artisan test
```
