<?php
// Matches the URL (index.php?url=...) to a controller method.
// This is the demo's Router, plus one CSRF check on POST requests.
class Router
{
    private $routes = [];

    public function get($url, $controller, $method)
    {
        $this->routes['GET'][$url] = [
            'controller' => $controller,
            'method'     => $method,
        ];
    }

    public function post($url, $controller, $method)
    {
        $this->routes['POST'][$url] = [
            'controller' => $controller,
            'method'     => $method,
        ];
    }

    public function dispatch()
    {
        $url = $_GET['url'] ?? '';
        $requestMethod = $_SERVER['REQUEST_METHOD'];

        if (!isset($this->routes[$requestMethod][$url])) {
            http_response_code(404);
            echo "<h1>404 Page Not Found</h1>";
            return;
        }

        // Every form that changes something is a POST, so this one check protects them all.
        if ($requestMethod === 'POST' && !Csrf::check()) {
            http_response_code(403);
            echo "<h1>Your form expired</h1><p>Go back, reload the page and try again.</p>";
            return;
        }

        $controllerName = $this->routes[$requestMethod][$url]['controller'];
        $methodName     = $this->routes[$requestMethod][$url]['method'];

        $controller = new $controllerName();
        $controller->$methodName();
    }
}
