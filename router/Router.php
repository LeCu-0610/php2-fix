<?php

class Router
{
    private $routes = [];
    private $middlewares = [];
    private $globalMiddlewares = [];
    
    public function get($path, $handler, $middlewares = [], $name = null)
    {
        $this->addRoute('GET', $path, $handler, $middlewares, $name);
    }
    
    public function post($path, $handler, $middlewares = [], $name = null)
    {
        $this->addRoute('POST', $path, $handler, $middlewares, $name);
    }
    
    public function put($path, $handler, $middlewares = [], $name = null)
    {
        $this->addRoute('PUT', $path, $handler, $middlewares, $name);
    }
    
    public function delete($path, $handler, $middlewares = [], $name = null)
    {
        $this->addRoute('DELETE', $path, $handler, $middlewares, $name);
    }
    
    public function group($prefix, $middlewares, $callback)
    {
        $previousMiddlewares = $this->middlewares;
        $this->middlewares = array_merge($this->middlewares, $middlewares);
        
        $callback($this);
        
        $this->middlewares = $previousMiddlewares;
    }
    
    private function addRoute($method, $path, $handler, $middlewares = [], $name = null)
    {
        $routeKey = $method . ':' . $path;
        $this->routes[$routeKey] = [
            'handler' => $handler,
            'middlewares' => array_merge($this->middlewares, $middlewares),
            'name' => $name
        ];
    }
    
    public function addMiddleware($middleware)
    {
        $this->globalMiddlewares[] = $middleware;
    }
    
    public function dispatch()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remove base path if exists
        $basePath = dirname($_SERVER['SCRIPT_NAME']);
        if ($basePath !== '/') {
            $path = str_replace($basePath, '', $path);
        }
        
        // Remove trailing slash
        $path = rtrim($path, '/');
        if (empty($path)) {
            $path = '/';
        }

        $routeKey = $method . ':' . $path;
        
        if (isset($this->routes[$routeKey])) {
            $route = $this->routes[$routeKey];
            
            // Apply global middlewares
            foreach ($this->globalMiddlewares as $middleware) {
                $this->executeMiddleware($middleware);
            }
            
            // Apply route-specific middlewares
            foreach ($route['middlewares'] as $middleware) {
                $this->executeMiddleware($middleware);
            }
            
            // Execute the handler
            $handler = $route['handler'];
            if (is_callable($handler)) {
                return call_user_func($handler);
            } elseif (is_array($handler)) {
                // Handle [Controller::class, 'method'] format
                if (count($handler) === 2 && class_exists($handler[0])) {
                    $controller = new $handler[0]();
                    $methodName = $handler[1];
                    if (method_exists($controller, $methodName)) {
                        return $controller->$methodName();
                    }
                }
            }
        }
        
        // Route not found
        http_response_code(404);
        if (class_exists('BladeServiceProvider')) {
            try {
                BladeServiceProvider::render('errors/404', ['error' => 'Page not found'], '404 Not Found');
            } catch (Exception $e) {
                echo "<h1>404 Not Found</h1>";
                echo "<p>The requested page could not be found.</p>";
            }
        } else {
            echo "<h1>404 Not Found</h1>";
            echo "<p>The requested page could not be found.</p>";
        }
    }
    
    private function executeMiddleware($middleware)
    {
        if (function_exists($middleware)) {
            call_user_func($middleware);
        }
    }
}
