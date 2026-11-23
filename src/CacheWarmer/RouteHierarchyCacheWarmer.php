<?php declare(strict_types=1);

namespace App\CacheWarmer;

use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;

class RouteHierarchyCacheWarmer implements CacheWarmerInterface
{
  public function __construct(
    private readonly RouterInterface $router,
  ) 
  {
  }

  public function isOptional(): bool
  {
    return false;
  }

  public function warmUp(
    string $cacheDir, 
    string|null $buildDir = null,
  ): array
  {
    $routes = $this->router->getRouteCollection();
    $cache = [];

    foreach ($routes as $name => $route) 
    {
      $breadcrumbs = [];
      $current_name = $name;

      while ($current_name && ($current_route = $routes->get($current_name))) 
      {
        $breadcrumbs[] = $current_name;
        $current_name = $current_route->getDefault('_parent_route');
      }

      $fallbacks = [];
      foreach (['a', 'u', 'g'] as $role) 
      {
        $fallbacks[$role] = $this->find_closest_route_for_role($name, $role, $routes);
      }

      $cache[$name] = [
        'breadcrumbs' => array_reverse($breadcrumbs),
        'fallbacks' => $fallbacks,
      ];
    }

    $file = ($buildDir ?? $cacheDir) . '/route_hierarchy.php';
    file_put_contents($file, '<?php return ' . var_export($cache, true) . ';');
    return [];
  }

  private function find_closest_route_for_role(
    string $route_name, 
    string $target_role, 
    RouteCollection $routes,
  ): string|null
  {
    $route = $routes->get($route_name);

    if (!$route) 
    {
      return null;
    }

    $access_allowed = $route->getDefault('_access_allowed') ?? [];

    if (in_array(
      needle: $target_role, 
      haystack: $access_allowed, 
      strict: true,
    )) 
    {
      return $route_name;
    }

    $parent_route_name = $route->getDefault('_parent_route');

    if ($parent_route_name) 
    {
      return $this->find_closest_route_for_role(
        route_name: $parent_route_name, 
        target_role: $target_role, 
        routes: $routes,
      );
    }

    return null;
  }
}
