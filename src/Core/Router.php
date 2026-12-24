<?php
/**
 * Router para MVC
 */
namespace Marve\Ela\Core;

use App\Core\MainPage;
use App\Middleware\Middleware;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Throwable;

class Router
{
    protected $routes = [];

    /**
     * @param string $method
     * @param string $uri
     * @param string $controller
     * @return static
     */
    public function add($method, $uri, $controller)
    {
        if (
            !is_string($method) || $method === ''
            || !is_string($uri) || $uri === ''
            || !is_string($controller) || $controller === ''
        ) {
            throw new InvalidArgumentException('Method, URI and controller must be non-empty strings.');
        }

        $this->routes[] = [
            'uri' => $uri,
            'controller' => $controller,
            'method' => strtoupper($method),
            'middlewares' => [],
            'data' => [],
        ];

        return $this;
    }

    /**
     * @param string $uri
     * @param string $controller
     * @return Router
     */
    public function get($uri, $controller)
    {
        return $this->add('GET', $uri, $controller);
    }

    /**
     * @param string $uri
     * @param string $controller
     * @return Router
     */
    public function post($uri, $controller)
    {
        return $this->add('POST', $uri, $controller);
    }

    /**
     * @param string $uri
     * @param string $controller
     * @return Router
     */
    public function delete($uri, $controller)
    {
        return $this->add('DELETE', $uri, $controller);
    }

    public function patch($uri, $controller)
    {
        return $this->add('PATCH', $uri, $controller);
    }

    public function put($uri, $controller)
    {
        return $this->add('PUT', $uri, $controller);
    }

    /**
     * @param string $key
     * @param array $data
     * @return static
     */
    public function middleware($key, $data)
    {
        $index = array_key_last($this->routes);
        if ($index === null) {
            throw new LogicException('Register a route before attaching middleware.');
        }
        if (!is_string($key) || !is_array($data)) {
            throw new InvalidArgumentException('Middleware key must be a string and data must be an array.');
        }

        $this->routes[$index]['middlewares'][] = ['key' => $key, 'data' => $data];
        $this->routes[$index]['data'] = $data;

        return $this;
    }

    public function route(&$uri, $method)
    {
        if (!is_string($uri) || !is_string($method)) {
            throw new InvalidArgumentException('URI and HTTP method must be strings.');
        }

        $requestMethod = strtoupper($method);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }

            $routeParams = $this->matchPath($route['uri'], $uri);
            if ($routeParams === null) {
                continue;
            }

            $GLOBALS['params'] = $routeParams;

           $renderOwnPage = false;

            foreach ($route['middlewares'] as $middleware) 
            {
                if (!Middleware::resolve($middleware['key'], $middleware['data'])) 
                {
                    $this->abort(401);
                }

                if (
                    $middleware['key'] === 'pagina'
                    && ($middleware['data']['pagina'] ?? null) === 'propia'
                ) 
                {
                    $renderOwnPage = true;
                }
            }

            if ($renderOwnPage) 
            {
                return $this->includeControllerOutput($route['controller']);
            }

            if (class_exists(MainPage::class)) {
                $page = new MainPage($uri, $route['controller']);
                return $page->render();
            }

            return $this->includeControllerOutput($route['controller']);
        }

        $GLOBALS['params'] = [];
        $this->abort();
    }

    private function matchPath(string $routeUri, string $requestUri): ?array
    {
        $routeParts = $this->pathSegments($routeUri);
        $requestParts = $this->pathSegments($requestUri);

        if (count($routeParts) !== count($requestParts)) {
            return null;
        }

        $params = [];
        foreach ($routeParts as $index => $routePart) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/D', $routePart, $matches)) {
                $name = $matches[1];
                if (array_key_exists($name, $params)) {
                    throw new InvalidArgumentException("Duplicate route parameter: {$name}");
                }

                $params[$name] = $requestParts[$index];
                continue;
            }

            if ($routePart !== $requestParts[$index]) {
                return null;
            }
        }

        return $params;
    }

    private function pathSegments(string $uri): array
    {
        $path = trim($uri, '/');

        return $path === '' ? [] : explode('/', $path);
    }

    private function includeControllerOutput(string $file)
    {
        if (!is_file($file)) {
            throw new RuntimeException("Controller file not found: {$file}");
        }

        $bufferLevel = ob_get_level();
        if (!ob_start()) {
            throw new RuntimeException('Could not start output buffering for the controller.');
        }

        try {
            $returnValue = require $file;
            while (ob_get_level() > $bufferLevel + 1) {
                ob_end_flush();
            }
            $output = ob_get_level() > $bufferLevel ? ob_get_clean() : '';
        } catch (Throwable $exception) {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
            throw $exception;
        }

        if (is_string($output) && $output !== '') {
            return $output;
        }

        return $returnValue === 1 ? '' : $returnValue;
    }

    protected function abort($code = 404)
    {
        http_response_code($code);
        require ("App/Views/{$code}.php");
        die();
    }
}
