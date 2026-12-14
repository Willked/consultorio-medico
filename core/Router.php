<?php
declare(strict_types=1);

namespace App\Core;

use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Enrutador de la aplicación.
 *
 * Resolución de rutas:
 *  1. Rutas registradas manualmente con get()/post()/add().
 *  2. Convención: /controlador/metodo/parametro1/parametro2
 *     Ejemplos: /                   -> HomeController::index()
 *               /home/status        -> HomeController::status()
 *               /pacientes/ver/15   -> PacientesController::ver('15')
 */
final class Router
{
    private const CONTROLLER_NAMESPACE = 'App\\Controllers\\';
    private const DEFAULT_CONTROLLER   = 'HomeController';
    private const DEFAULT_METHOD       = 'index';

    /** @var array<int, array{method: string, pattern: string, controller: string, action: string}> */
    private array $routes = [];

    public function get(string $pattern, array $action): self
    {
        return $this->add('GET', $pattern, $action);
    }

    public function post(string $pattern, array $action): self
    {
        return $this->add('POST', $pattern, $action);
    }

    /**
     * Registra una ruta explícita.
     *
     * @param array{0: string, 1: string} $action [Controlador, metodo]
     */
    public function add(string $httpMethod, string $pattern, array $action): self
    {
        $this->routes[] = [
            'method'     => strtoupper($httpMethod),
            'pattern'    => '/' . trim($pattern, '/'),
            'controller' => $action[0],
            'action'     => $action[1],
        ];

        return $this;
    }

    /**
     * Resuelve la petición actual y ejecuta el controlador correspondiente.
     */
    public function dispatch(): void
    {
        $httpMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path       = $this->currentPath();
        $params     = [];

        $matched = $this->matchRegisteredRoutes($httpMethod, $path, $params);

        if ($matched !== null) {
            [$controller, $action] = $matched;
        } elseif ($path === '') {
            $controller = self::DEFAULT_CONTROLLER;
            $action     = self::DEFAULT_METHOD;
        } else {
            [$controller, $action, $params] = $this->resolveByConvention($path);
        }

        if ($controller === null || $action === null) {
            $this->abortNotFound();
            return;
        }

        $this->run($controller, $action, $params);
    }

    /**
     * Devuelve la ruta solicitada, sin barras iniciales ni finales.
     */
    private function currentPath(): string
    {
        if (isset($_GET['url']) && is_string($_GET['url'])) {
            return trim($_GET['url'], '/');
        }

        $uriPath  = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
        $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        if ($basePath !== '' && str_starts_with($uriPath, $basePath)) {
            $uriPath = substr($uriPath, strlen($basePath));
        }

        return trim($uriPath, '/');
    }

    /**
     * Busca coincidencias en las rutas registradas explícitamente.
     *
     * @param array<int, string> $params
     * @return array{0: string, 1: string}|null
     */
    private function matchRegisteredRoutes(string $httpMethod, string $path, array &$params): ?array
    {
        $requestPath = '/' . $path;

        foreach ($this->routes as $route) {
            if ($route['method'] !== $httpMethod) {
                continue;
            }

            $regex = $this->compilePattern($route['pattern']);

            if (preg_match($regex, $requestPath, $matches) === 1) {
                $params = array_values(array_filter(
                    $matches,
                    static fn (string|int $key): bool => is_string($key),
                    ARRAY_FILTER_USE_KEY
                ));

                return [$route['controller'], $route['action']];
            }
        }

        return null;
    }

    /**
     * Convierte un patrón tipo /pacientes/{id} en una expresión regular
     * con grupos nombrados.
     */
    private function compilePattern(string $pattern): string
    {
        $regex  = '';
        $length = strlen($pattern);

        for ($i = 0; $i < $length; $i++) {
            if ($pattern[$i] === '{') {
                $end = strpos($pattern, '}', $i);

                if ($end !== false) {
                    $name  = substr($pattern, $i + 1, $end - $i - 1);
                    $regex .= '(?P<' . $name . '>[^/]+)';
                    $i      = $end;
                    continue;
                }
            }

            $regex .= preg_quote($pattern[$i], '#');
        }

        return '#^' . $regex . '$#u';
    }

    /**
     * Resuelve controlador, método y parámetros siguiendo la convención de URL.
     *
     * @return array{0: ?string, 1: ?string, 2: array<int, string>}
     */
    private function resolveByConvention(string $path): array
    {
        $segments = array_values(array_filter(
            explode('/', $path),
            static fn (string $segment): bool => $segment !== ''
        ));

        if ($segments === []) {
            return [null, null, []];
        }

        $controller = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $segments[0]))) . 'Controller';
        $action     = $segments[1] ?? self::DEFAULT_METHOD;
        $params     = array_map('urldecode', array_slice($segments, 2));

        return [$controller, $action, $params];
    }

    /**
     * Instancia el controlador y ejecuta la acción solicitada.
     *
     * @param array<int, string> $params
     */
    private function run(string $controllerName, string $action, array $params): void
    {
        $class = str_contains($controllerName, '\\')
            ? $controllerName
            : self::CONTROLLER_NAMESPACE . $controllerName;

        if (!class_exists($class)) {
            $this->abortNotFound();
            return;
        }

        $reflection = new ReflectionClass($class);

        if (!$reflection->isInstantiable() || !$reflection->hasMethod($action)) {
            $this->abortNotFound();
            return;
        }

        $method = $reflection->getMethod($action);

        if (!$method->isPublic() || $method->isStatic() || str_starts_with($action, '__')) {
            $this->abortNotFound();
            return;
        }

        $params = $this->castParams($method, $params);

        $controller = $reflection->newInstance();
        $controller->{$action}(...$params);
    }

    /**
     * Convierte los parámetros de la URL al tipo declarado en el método
     * (int, float o bool), de modo que los controladores puedan tipar sus
     * parámetros sin conversiones manuales.
     *
     * @param array<int, string> $params
     * @return array<int, mixed>
     */
    private function castParams(ReflectionMethod $method, array $params): array
    {
        $reflectionParams = $method->getParameters();

        foreach ($params as $index => $value) {
            if (!isset($reflectionParams[$index])) {
                break;
            }

            $type = $reflectionParams[$index]->getType();

            if (!$type instanceof ReflectionNamedType || !$type->isBuiltin()) {
                continue;
            }

            $params[$index] = match ($type->getName()) {
                'int'   => (int) $value,
                'float' => (float) $value,
                'bool'  => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                default => $value,
            };
        }

        return $params;
    }

    /**
     * Respuesta HTTP 404 delegando en ErrorController cuando está disponible.
     */
    private function abortNotFound(): void
    {
        http_response_code(404);

        $errorController = self::CONTROLLER_NAMESPACE . 'ErrorController';

        if (class_exists($errorController)) {
            $instance = new $errorController();

            if (method_exists($instance, 'notFound')) {
                $instance->notFound();
                return;
            }
        }

        echo '<h1>404 - Página no encontrada</h1>';
    }
}
