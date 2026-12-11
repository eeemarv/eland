<?php declare(strict_types=1);

namespace App\Twig;

use App\Service\ViewService;
use Twig\Attribute\AsTwigFilter;

class ViewExtension
{
	public function __construct(
    private readonly ViewService $view_service,
	)
	{
	}

  #[AsTwigFilter(name: 'view_param')]
	public function get(string $route):string
	{
		return $this->view_service->get($route);
	}
}
