<?php

if (isset($_GET['phpcheck'])) {
    require __DIR__ . '/check-php.php';
    exit;
}

require_once __DIR__ . '/../bootstrap/app.php';

// Load registered routes
$router = require BASE_PATH . '/routes/web.php';

// Dispatch the current request
$router->dispatch(
    $_SERVER['REQUEST_URI'],
    $_SERVER['REQUEST_METHOD']
);
