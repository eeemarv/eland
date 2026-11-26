<?php declare(strict_types=1);

namespace App\Routing;

use App\Service\ConfigService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class RoutingFallbackService 
{
  private readonly string $dir;
  private array|null $cache;

  public function __construct(
    #[Autowire('%kernel.build_dir%')] 
    string $build_dir,
    #[Autowire('%kernel.cache_dir%')] 
    string $cache_dir,
    private readonly ConfigService $config_service,
    private readonly SessionUserService $su,
    private readonly PageParamsService $pp,
    private readonly UrlGeneratorInterface $url_generator,
  ) 
  {
    $this->dir = $build_dir ?: $cache_dir;
  }

  private function get_cache():array
  {
    return $this->cache ??= require $this->dir . '/routes_fallbacks.php';
  }

  public function get_fallback_url(
    string $current_route,
    array $current_params,
    string $target_role_short,
  ): string
  {
    $fallback = ($this->get_cache())[$current_route][$target_role_short] ?? null;

    if (!isset($fallback) || (is_array($fallback) && !$this->su->id()))
    {
			$default_route = $this->config_service->get_str(
        config_id: 'system.default_landing_page',
        schema: $this->pp->schema_o(),
      );
			$default_enabled = $this->config_service->get_bool(
        config_id: $default_route . '.enabled',
        schema: $this->pp->schema_o(),
      );
			$route_str = $default_enabled ? $default_route : 'users';
      return $this->url_generator->generate(
        name: $route_str, 
        parameters: [
          ...$this->pp->ary(),
          'role_short'  => $target_role_short,
        ]);     
    }

    $filtered_params = array_filter(
      array: $current_params,
      callback: fn($key) => !str_starts_with($key, '_'),
      mode: ARRAY_FILTER_USE_KEY,
    );

    if (is_string($fallback))
    {
      return $this->url_generator->generate(
        name: $fallback,
        parameters: [
          ...$filtered_params,
          'role_short'  => $target_role_short,
        ],
      );
    }

    return $this->url_generator->generate(
      name: $fallback['route'],
      parameters: [
        ...$filtered_params,
        'role_short'  => $target_role_short,
        $fallback['inject_user_id'] => $this->su->id(),
      ],
    );
  }
}
