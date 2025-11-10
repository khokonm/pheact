<?php

/**
 * Router Class
 * 
 * Handles route registration and request dispatching for the API.
 * Provides Laravel-style routing with support for route parameters and middleware.
 */
class Router {
    /**
     * Registered routes organized by HTTP method
     * @var array
     */
    private static array $routes = [
        'GET' => [],
        'POST' => [],
        'PUT' => [],
        'PATCH' => [],
        'DELETE' => []
    ];

    /**
     * Register a GET route
     * 
     * @param string $path Route path pattern (e.g., '/items/{id}')
     * @param array $handler Controller and method [ControllerClass, methodName]
     * @param array $middleware Array of middleware names to apply
     */
    public static function get(string $path, array $handler, array $middleware = []): void {
        self::addRoute('GET', $path, $handler, $middleware);
    }

    /**
     * Register a POST route
     * 
     * @param string $path Route path pattern
     * @param array $handler Controller and method [ControllerClass, methodName]
     * @param array $middleware Array of middleware names to apply
     */
    public static function post(string $path, array $handler, array $middleware = []): void {
        self::addRoute('POST', $path, $handler, $middleware);
    }

    /**
     * Register a PUT route
     * 
     * @param string $path Route path pattern
     * @param array $handler Controller and method [ControllerClass, methodName]
     * @param array $middleware Array of middleware names to apply
     */
    public static function put(string $path, array $handler, array $middleware = []): void {
        self::addRoute('PUT', $path, $handler, $middleware);
    }

    /**
     * Register a PATCH route
     * 
     * @param string $path Route path pattern
     * @param array $handler Controller and method [ControllerClass, methodName]
     * @param array $middleware Array of middleware names to apply
     */
    public static function patch(string $path, array $handler, array $middleware = []): void {
        self::addRoute('PATCH', $path, $handler, $middleware);
    }

    /**
     * Register a DELETE route
     * 
     * @param string $path Route path pattern
     * @param array $handler Controller and method [ControllerClass, methodName]
     * @param array $middleware Array of middleware names to apply
     */
    public static function delete(string $path, array $handler, array $middleware = []): void {
        self::addRoute('DELETE', $path, $handler, $middleware);
    }

    /**
     * Add a route to the registry
     * 
     * @param string $method HTTP method
     * @param string $path Route path pattern
     * @param array $handler Controller and method
     * @param array $middleware Middleware to apply
     */
    private static function addRoute(string $method, string $path, array $handler, array $middleware): void {
        // Normalize path
        $path = rtrim($path, '/');
        if (empty($path)) {
            $path = '/';
        }

        // Compile route pattern to regex
        $regex = self::compileRoutePattern($path);
        
        // Extract parameter names
        $params = self::extractParameterNames($path);

        self::$routes[$method][] = [
            'pattern' => $path,
            'regex' => $regex,
            'handler' => $handler,
            'middleware' => $middleware,
            'params' => $params
        ];
    }

    /**
     * Compile route pattern to regex
     * 
     * Converts route patterns like '/items/{id}' to regex patterns
     * 
     * @param string $pattern Route pattern
     * @return string Compiled regex pattern
     */
    private static function compileRoutePattern(string $pattern): string {
        // Escape forward slashes for regex
        $regex = preg_quote($pattern, '#');
        
        // Replace parameter placeholders with regex patterns
        // {id} -> (\d+) for numeric IDs
        $regex = preg_replace('/\\\{id\\\}/', '(\d+)', $regex);
        
        // {slug} -> ([a-z0-9-]+) for slugs
        $regex = preg_replace('/\\\{slug\\\}/', '([a-z0-9-]+)', $regex);
        
        // {any} or any other parameter -> ([^/]+) for any value
        $regex = preg_replace('/\\\{[a-zA-Z_][a-zA-Z0-9_]*\\\}/', '([^/]+)', $regex);
        
        return '#^' . $regex . '$#';
    }

    /**
     * Extract parameter names from route pattern
     * 
     * @param string $pattern Route pattern
     * @return array Array of parameter names
     */
    private static function extractParameterNames(string $pattern): array {
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $pattern, $matches);
        return $matches[1] ?? [];
    }

    /**
     * Dispatch incoming request to matched route
     * 
     * @param string $method HTTP method
     * @param string $path Request path
     * @param array|null $body Request body
     * @return array|null Response array or null if no route matched
     * @throws Exception If middleware fails or controller errors occur
     */
    public static function dispatch(string $method, string $path, ?array $body): ?array {
        // Normalize path
        $path = rtrim($path, '/');
        if (empty($path)) {
            $path = '/';
        }

        // Find matching route
        $matchedRoute = self::matchRoute($method, $path);
        
        if ($matchedRoute === null) {
            return null; // No route found
        }

        // Execute middleware
        $user = self::executeMiddleware($matchedRoute['middleware']);

        // Extract controller and method
        [$controllerClass, $methodName] = $matchedRoute['handler'];

        // Instantiate controller
        if (!class_exists($controllerClass)) {
            throw new Exception("Controller {$controllerClass} not found", 500);
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $methodName)) {
            throw new Exception("Method {$methodName} not found in {$controllerClass}", 500);
        }

        // Build method arguments
        $args = [];
        
        // Add user ID if authenticated
        if ($user !== null) {
            $args[] = $user['id'];
        }
        
        // Add route parameters
        foreach ($matchedRoute['paramValues'] as $value) {
            $args[] = $value;
        }
        
        // Add request body for POST/PUT/PATCH
        if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
            $args[] = $body;
        }

        // Call controller method
        return call_user_func_array([$controller, $methodName], $args);
    }

    /**
     * Match request to registered route
     * 
     * @param string $method HTTP method
     * @param string $path Request path
     * @return array|null Matched route with extracted parameters or null
     */
    private static function matchRoute(string $method, string $path): ?array {
        if (!isset(self::$routes[$method])) {
            return null;
        }

        foreach (self::$routes[$method] as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                // Remove full match from matches array
                array_shift($matches);
                
                // Convert numeric strings to integers for ID parameters
                $paramValues = array_map(function($value) {
                    return is_numeric($value) ? (int)$value : $value;
                }, $matches);

                return [
                    'handler' => $route['handler'],
                    'middleware' => $route['middleware'],
                    'params' => $route['params'],
                    'paramValues' => $paramValues
                ];
            }
        }

        return null;
    }

    /**
     * Execute middleware chain
     * 
     * @param array $middleware Array of middleware names
     * @return array|null User data if authenticated, null otherwise
     * @throws Exception If middleware fails
     */
    private static function executeMiddleware(array $middleware): ?array {
        $user = null;
        
        foreach ($middleware as $middlewareName) {
            if ($middlewareName === 'auth') {
                // Execute auth middleware
                $user = AuthMiddleware::requireAuth();
            }
            // Additional middleware types can be added here
        }
        
        return $user;
    }

    /**
     * Get all registered routes (for debugging)
     * 
     * @return array All registered routes
     */
    public static function getRoutes(): array {
        return self::$routes;
    }

    /**
     * Clear all registered routes (useful for testing)
     */
    public static function clearRoutes(): void {
        self::$routes = [
            'GET' => [],
            'POST' => [],
            'PUT' => [],
            'PATCH' => [],
            'DELETE' => []
        ];
    }
}
