<?php
/**
 * Simple Router
 */

namespace Greenstone\Core;

class Router
{
    private static array $routes = [];
    private static array $middleware = [];

    /**
     * Register a GET route
     */
    public static function get(string $path, callable|array $handler, array $middleware = []): void
    {
        self::addRoute('GET', $path, $handler, $middleware);
    }

    /**
     * Register a POST route
     */
    public static function post(string $path, callable|array $handler, array $middleware = []): void
    {
        self::addRoute('POST', $path, $handler, $middleware);
    }

    /**
     * Register a PUT route
     */
    public static function put(string $path, callable|array $handler, array $middleware = []): void
    {
        self::addRoute('PUT', $path, $handler, $middleware);
    }

    /**
     * Register a DELETE route
     */
    public static function delete(string $path, callable|array $handler, array $middleware = []): void
    {
        self::addRoute('DELETE', $path, $handler, $middleware);
    }

    /**
     * Add a route
     */
    private static function addRoute(string $method, string $path, callable|array $handler, array $middleware): void
    {
        // Convert path parameters to regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = "#^" . $pattern . "$#";

        self::$routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware
        ];
    }

    /**
     * Register global middleware
     */
    public static function middleware(callable $middleware): void
    {
        self::$middleware[] = $middleware;
    }

    /**
     * Dispatch the current request
     */
    public static function dispatch(): void
    {
        $method = Request::method();
        $path = Request::path();

        // Handle CORS preflight
        if ($method === 'OPTIONS') {
            self::handleCors();
            exit;
        }

        // Apply CORS headers
        self::handleCors();

        // Find matching route
        foreach (self::$routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $path, $matches)) {
                // Extract parameters
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Run global middleware
                foreach (self::$middleware as $middleware) {
                    $result = call_user_func($middleware);
                    if ($result === false) {
                        return;
                    }
                }

                // Run route middleware
                foreach ($route['middleware'] as $middleware) {
                    $result = call_user_func($middleware);
                    if ($result === false) {
                        return;
                    }
                }

                // Call handler
                $handler = $route['handler'];
                
                if (is_array($handler)) {
                    [$class, $method] = $handler;
                    $instance = new $class();
                    call_user_func_array([$instance, $method], array_values($params));
                } else {
                    call_user_func_array($handler, array_values($params));
                }

                return;
            }
        }

        // No route found
        Response::notFound('Route not found');
    }

    /**
     * Handle CORS headers
     */
    private static function handleCors(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        
        if (CORS_ALLOWED_ORIGINS === '*' || strpos(CORS_ALLOWED_ORIGINS, $origin) !== false) {
            header("Access-Control-Allow-Origin: $origin");
        }
        
        header('Access-Control-Allow-Methods: ' . CORS_ALLOWED_METHODS);
        header('Access-Control-Allow-Headers: ' . CORS_ALLOWED_HEADERS);
        header('Access-Control-Max-Age: ' . CORS_MAX_AGE);
        header('Access-Control-Allow-Credentials: true');
    }
}

