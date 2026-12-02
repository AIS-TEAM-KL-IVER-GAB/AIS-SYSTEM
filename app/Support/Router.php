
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
        // Extract URL path and ignore query parameters.
        $uri = parse_url($uri, PHP_URL_PATH) ?: '/';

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

        // Normalize request method and URI.
        $uri = $this->normalizeUri($uri);
        $method = strtoupper($method);

        // Check if route exists.
        if (isset($this->routes[$method][$uri])) {
            call_user_func($this->routes[$method][$uri]);
            return;
        }

        // Return 404 if route does not exist.
        http_response_code(404);

        echo '<!DOCTYPE html>';
        echo '<html lang="en">';
        echo '<head>';
        echo '<meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        echo '<title>404 - Route Not Found</title>';
        echo '</head>';
        echo '<body>';

        echo '<h2>Route Not Found</h2>';

        echo '<p>Requested Method: '
            . htmlspecialchars($method, ENT_QUOTES, 'UTF-8')
            . '</p>';

        echo '<p>Requested URI: '
            . htmlspecialchars($uri, ENT_QUOTES, 'UTF-8')
            . '</p>';

        echo '<h3>Registered Routes:</h3>';
        echo '<ul>';

        foreach ($this->routes as $routeMethod => $routes) {
            foreach ($routes as $routeUri => $callback) {
                echo '<li>'
                    . htmlspecialchars(
                        $routeMethod . ' ' . $routeUri,
                        ENT_QUOTES,
                        'UTF-8'
                    )
                    . '</li>';
            }
        }

        echo '</ul>';
        echo '</body>';
        echo '</html>';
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
