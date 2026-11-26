<?php declare(strict_types=1);

namespace App\Twig;

use App\Routing\RoutingFallbackService;
use App\Service\VarRouteService;
use Twig\Attribute\AsTwigFilter;

class VarRouteExtension
{
	public function __construct(
		private readonly VarRouteService $vr,
    private readonly RoutingFallbackService $routing_fallback_service,
	)
	{
	}

  #[AsTwigFilter(name: 'fallback_route')]
	public function get_fallback(string $route, string $schema):string
	{
		return $this->vr->get_fallback_route($route, $schema);
	}

  #[AsTwigFilter(name: 'fallback_url', needsContext: true)]
	public function get_fallback_url(array $context, string $target_role_short):string
	{
    $params = $context['all_params'];
    $route = $context['route'];
		return $this->routing_fallback_service->get_fallback_url(
      current_route: $route,
      current_params: $params,
      target_role_short: $target_role_short,
    );
	}
}
