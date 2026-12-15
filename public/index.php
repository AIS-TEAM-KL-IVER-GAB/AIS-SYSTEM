<?php

declare(strict_types=1);

// Load application bootstrap.
require_once __DIR__ . '/../bootstrap/app.php';

// Restrict PHP diagnostic endpoint to local development.
if (isset($_GET['phpcheck'])) {

    $isProduction = getenv('AIS_ENV') === 'production';

    if ($isProduction) {
        http_response_code(404);
        exit('Not Found.');
    }

    require __DIR__ . '/check-php.php';
    exit;
}

// Validate request URI.
$requestUri = $_SERVER['REQUEST_URI'] ?? null;

if (
    !is_string($requestUri) ||
    $requestUri === '' ||
    strlen($requestUri) > 8192
) {
    http_response_code(400);
    exit('Bad Request.');
}

// Validate HTTP request method.
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? null;

if (
    !is_string($requestMethod) ||
    !preg_match('/\A[A-Z]+\z/', $requestMethod)
) {
    http_response_code(400);
    exit('Bad Request.');
}

// Load registered routes.
$router = require BASE_PATH . '/routes/web.php';

// Dispatch current request.
$router->dispatch(
    $requestUri,
    $requestMethod
);
