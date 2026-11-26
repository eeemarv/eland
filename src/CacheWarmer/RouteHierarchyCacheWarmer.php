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
    $cache_breadcrumbs = [];
    $cache_fallbacks = [];

    foreach ($routes as $name => $route) 
    {
      $breadcrumbs = [];
      $fallbacks = [];      
      $current_name = $name;

      while ($current_name && ($current_route = $routes->get($current_name))) 
      {
        $breadcrumbs[] = $current_name;
        $current_name = $current_route->getDefault('_parent');
      }

      foreach (['a', 'u', 'g'] as $role_short) 
      {
        $fallback = $this->find_closest_route_for_role(
          route_name: $name, 
          target_role_short: $role_short, 
          routes: $routes,
        );

        if (isset($fallback))
        {
          $fallbacks[$role_short] = $fallback;
        }
      }

      $cache_breadcrumbs[$name] = array_reverse($breadcrumbs);
      if (count($fallbacks))
      {
        $cache_fallbacks[$name] = $fallbacks;        
      }
    }

    $dir = $buildDir ?? $cacheDir;
    $file_breadcrumbs = $dir . '/routes_breadcrumbs.php';
    $breadcrumbs_content = '<?php return ' . var_export($cache_breadcrumbs, true) . ';';
    file_put_contents($file_breadcrumbs, $breadcrumbs_content);
    $file_fallbacks = $dir . '/routes_fallbacks.php';
    $fallbacks_content = '<?php return ' . var_export($cache_fallbacks, true) . ';';
    file_put_contents($file_fallbacks, $fallbacks_content);
    return [];
  }

  private function find_closest_route_for_role(
    string $route_name, 
    string $target_role_short, 
    RouteCollection $routes,
  ): array|string|null
  {
    $route = $routes->get($route_name);

    if (!$route) 
    {
      return null;
    }

    $access_allowed = $route->getDefault('_access_allowed') ?? [];

    if (in_array(
      needle: $target_role_short, 
      haystack: $access_allowed, 
      strict: true,
    )) 
    {
      return $route_name;
    }

    /** */

    $alt_self_route = $route->getDefault('_alt_self_route');
  
    if (isset($alt_self_route)) 
    {
      $alt_route = $routes->get($alt_self_route);
      if ($alt_route) 
      {
        $alt_allowed_roles = $alt_route->getDefault('_access_allowed') ?? [];

        if (in_array(
          needle: $target_role_short, 
          haystack: $alt_allowed_roles, 
          strict: true,
        )) 
        {
          return [
            'route' => $alt_self_route, 
            'inject_user_id' => $route->getDefault('_alt_self_id') ?? 'id',
          ];
        }
      }
    }

    /**  */

    $parent_route_name = $route->getDefault('_parent');

    if ($parent_route_name) 
    {
      return $this->find_closest_route_for_role(
        route_name: $parent_route_name, 
        target_role_short: $target_role_short, 
        routes: $routes,
      );
    }

    return null;
  }
}
