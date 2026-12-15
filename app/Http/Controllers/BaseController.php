
<?php

class BaseController
{
    protected function view(string $view, array $data = []): void
    {
        extract($data);

        // Convert dot notation into directory separators.
        $view = str_replace('.', DIRECTORY_SEPARATOR, $view);

        $viewPath = BASE_PATH . '/resources/views/' . $view . '.php';
        $layoutPath = BASE_PATH . '/resources/views/layouts/main.php';

        if (!file_exists($viewPath)) {
            http_response_code(404);
            echo "View not found: " . htmlspecialchars($view);
            return;
        }

        if (!file_exists($layoutPath)) {
            http_response_code(500);
            echo "Main layout file not found.";
            return;
        }

        // Capture view content
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        // Load main layout
        require $layoutPath;
    }
}
