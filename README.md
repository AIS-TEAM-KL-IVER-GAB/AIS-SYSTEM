# AIS – Academic Information System

Laravel-style folder layout (plain PHP MVC, no framework yet).

```
app/
  Http/
    Controllers/   Academic/ Auth/ Core/ Finance/ Grading/ Student/ + BaseController
    Middleware/    AuthMiddleware
  Models/
  Support/         Database (PDO), Router
bootstrap/app.php  paths + Composer + class autoloader
config/            config.php (DB), config.example.php
database/          migrations/, seeders/
public/            web root: index.php, .htaccess, assets/
resources/views/   all view files (layouts/main.php, students/, ...)
routes/web.php     route definitions
storage/           logs, cache
```

Setup: `composer install`, copy `config/config.example.php` to `config/config.php`.
Run: XAMPP at `http://localhost/AIS/`, or `php -S localhost:8000 server.php` then `http://localhost:8000/`.
