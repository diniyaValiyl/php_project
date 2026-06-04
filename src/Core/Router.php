<?php

declare(strict_types=1);

namespace App\Core;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Server\MiddlewareInterface;
use App\Exceptions\NotFoundException;

class Router implements RequestHandlerInterface
{
    private array $routes = [];
    private array $middlewares = [];
    
    public function register(array $controllers): void
    {
        foreach ($controllers as $controllerClass) {
            $reflectionClass = new \ReflectionClass($controllerClass);
            
            foreach ($reflectionClass->getMethods() as $method) {
                $attributes = $method->getAttributes(\App\Attributes\Route::class);
                
                foreach ($attributes as $attribute) {
                    $route = $attribute->newInstance();
                    $path = $route->path;
                    $httpMethods = $route->methods;
                    
                    foreach ($httpMethods as $httpMethod) {
                        $httpMethod = strtoupper($httpMethod);
                        
                        if (!isset($this->routes[$httpMethod])) {
                            $this->routes[$httpMethod] = [];
                        }
                        
                        $this->routes[$httpMethod][$path] = [
                            'controller' => $controllerClass,
                            'action' => $method->getName()
                        ];
                    }
                }
            }
        }
    }
    
    public function addMiddleware(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
    }
    
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $method = $request->getMethod();
        $path = $request->getUri()->getPath();
        
        $params = $request->getQueryParams();
        
        if (isset($this->routes[$method][$path])) {
            $route = $this->routes[$method][$path];
            $controller = new $route['controller']($request, new Response());
            $action = $route['action'];
            
            if ($method === 'POST') {
                $params = array_merge($params, $request->getParsedBody() ?? []);
            }
            
            return $controller->$action($request, new Response(), $params);
        }
        
        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $routePath => $route) {
                $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([0-9a-zA-Z_-]+)', $routePath);
                $pattern = '#^' . $pattern . '$#';
                
                if (preg_match($pattern, $path, $matches)) {
                    array_shift($matches);
                    preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $routePath, $paramNames);
                    
                    foreach ($paramNames[1] as $index => $name) {
                        $params[$name] = $matches[$index] ?? null;
                    }
                    
                    if ($method === 'POST') {
                        $params = array_merge($params, $request->getParsedBody() ?? []);
                    }
                    
                    $controller = new $route['controller']($request, new Response());
                    $action = $route['action'];
                    return $controller->$action($request, new Response(), $params);
                }
            }
        }
        
        throw new NotFoundException("Страница не найдена: " . $path);
    }
    
    public function dispatch(ServerRequestInterface $request): ResponseInterface
    {
        $handler = $this;
        
        for ($i = count($this->middlewares) - 1; $i >= 0; $i--) {
            $middleware = $this->middlewares[$i];
            $next = $handler;
            $handler = new class($middleware, $next) implements RequestHandlerInterface {
                private $middleware;
                private $next;
                
                public function __construct($middleware, $next)
                {
                    $this->middleware = $middleware;
                    $this->next = $next;
                }
                
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    return $this->middleware->process($request, $this->next);
                }
            };
        }
        
        return $handler->handle($request);
    }
}