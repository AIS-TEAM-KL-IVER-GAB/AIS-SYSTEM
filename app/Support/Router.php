
<?php

class Router
{
    private array $routes = [];

    /**
     * Register GET route.
     */
    public function get(string $uri, callable $callback): void
    {
        $this->addRoute('GET', $uri, $callback);
    }

    /**
     * Register POST route.
     */
    public function post(string $uri, callable $callback): void
    {
        $this->addRoute('POST', $uri, $callback);
    }

    /**
     * Add route to the routes collection.
     */
    private function addRoute(
        string $method,
        string $uri,
        callable $callback
    ): void {
        $uri = $this->normalizeUri($uri);
        $method = strtoupper($method);

        $this->routes[$method][$uri] = $callback;
    }

    /**
     * Dispatch the current request.
     */
    public function dispatch(string $uri, string $method): void
    {
        // Validate request method.
        $method = strtoupper($method);

        if (!preg_match('/\A[A-Z]+\z/', $method)) {
            http_response_code(400);
            exit('Bad Request.');
        }

        // Extract URL path and ignore query parameters.
        $parsedPath = parse_url($uri, PHP_URL_PATH);

        if (
            !is_string($parsedPath) ||
            strlen($parsedPath) > 8192 ||
            preg_match('/[\x00-\x1F\x7F]/', $parsedPath)
        ) {
            http_response_code(400);
            exit('Bad Request.');
        }

        $uri = $parsedPath !== '' ? $parsedPath : '/';

        // Remove project folder and public directory prefixes.
        $prefixes = [
            '/AIS/public/index.php',
            '/AIS/public',
            '/AIS/index.php',
            '/AIS',
            '/public/index.php',
            '/public'
        ];

        foreach ($prefixes as $prefix) {
            if (
                $uri === $prefix ||
                str_starts_with($uri, $prefix . '/')
            ) {
                $uri = substr($uri, strlen($prefix));
                break;
            }
        }

        // Handle index.php as the home route.
        if ($uri === '/index.php' || $uri === '') {
            $uri = '/';
        }

        // Normalize request URI.
        $uri = $this->normalizeUri($uri);

        // Check if the requested route exists.
        if (isset($this->routes[$method][$uri])) {
            call_user_func($this->routes[$method][$uri]);
            return;
        }

        // Determine whether the URI exists under another method.
        $allowedMethods = [];

        foreach ($this->routes as $routeMethod => $routes) {
            if (isset($routes[$uri])) {
                $allowedMethods[] = $routeMethod;
            }
        }

        // Return 405 when the URI exists but the method is not allowed.
        if (!empty($allowedMethods)) {
            http_response_code(405);

            header(
                'Allow: ' . implode(', ', $allowedMethods)
            );

            exit('405 - Method Not Allowed.');
        }

        // Return a generic 404 without exposing registered routes.
        http_response_code(404);

        exit(
            '<!DOCTYPE html>' .
            '<html lang="en">' .
            '<head>' .
            '<meta charset="UTF-8">' .
            '<meta name="viewport" content="width=device-width, initial-scale=1.0">' .
            '<title>404 - Page Not Found</title>' .
            '</head>' .
            '<body>' .
            '<h2>404 - Page Not Found</h2>' .
            '<p>The requested page could not be found.</p>' .
            '</body>' .
            '</html>'
        );
    }

    /**
     * Normalize URI format.
     */
    private function normalizeUri(string $uri): string
    {
        $uri = '/' . trim($uri, '/');

        return $uri === '/' ? '/' : $uri;
    }
}
