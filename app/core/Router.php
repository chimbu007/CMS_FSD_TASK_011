<?php

namespace App\Core;

use App\Helpers\Response;

class Router {
    private $routes = [];

    public function get($uri, $handler, $middleware = []) {
        $this->addRoute('GET', $uri, $handler, $middleware);
    }

    public function post($uri, $handler, $middleware = []) {
        $this->addRoute('POST', $uri, $handler, $middleware);
    }

    public function put($uri, $handler, $middleware = []) {
        $this->addRoute('PUT', $uri, $handler, $middleware);
    }

    public function delete($uri, $handler, $middleware = []) {
        $this->addRoute('DELETE', $uri, $handler, $middleware);
    }

    private function addRoute($method, $uri, $handler, $middleware = []) {
        $this->routes[] = [
            'method' => $method,
            'uri' => $uri,
            'handler' => $handler,
            'middleware' => is_array($middleware) ? $middleware : [$middleware]
        ];
    }

    public function dispatch($requestUri, $requestMethod, &$request) {
        // Strip query string and trim trailing slashes
        $path = parse_url($requestUri, PHP_URL_PATH);
        
        // Remove script subfolder path if running directly in subfolder
        $scriptName = dirname($_SERVER['SCRIPT_NAME']);
        if ($scriptName !== '/' && $scriptName !== '\\' && strpos($path, $scriptName) === 0) {
            $path = substr($path, strlen($scriptName));
        }

        $path = '/' . trim($path, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($requestMethod)) {
                continue;
            }

            // Convert route pattern like /api/patients/{id} to regex pattern
            $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $route['uri']);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $path, $matches)) {
                array_shift($matches); // Remove full match string

                // Run route specific middleware
                foreach ($route['middleware'] as $mw) {
                    if (is_callable($mw)) {
                        call_user_func_array($mw, [&$request]);
                    } elseif (class_exists($mw) && method_exists($mw, 'handle')) {
                        call_user_func_array([$mw, 'handle'], [&$request]);
                    }
                }

                // Dispatch handler
                $handler = $route['handler'];

                if (is_callable($handler)) {
                    return call_user_func_array($handler, array_merge([$request], $matches));
                }

                if (is_array($handler) && count($handler) === 2) {
                    list($class, $method) = $handler;
                    if (class_exists($class)) {
                        $controller = new $class();
                        if (method_exists($controller, $method)) {
                            return call_user_func_array([$controller, $method], array_merge([$request], $matches));
                        }
                    }
                }

                Response::error("Controller method not found", 500);
            }
        }

        Response::error("Route not found: " . strtoupper($requestMethod) . " " . $path, 404);
    }
}
