<?php declare(strict_types=1);

namespace App\Service;

use App\Service\PageParamsService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;

class ViewService
{
  /** for each route, first view in the array is the default */
  const VIEWS = [
    'messages'  => ['extended', 'list'],
    'news'  => ['extended', 'list'],
    'users'  => ['list', 'tiles', 'map'],
  ];

	public function __construct(
		private readonly RequestStack $request_stack,
    private readonly PageParamsService $pp,
	)
	{
	}

  /**
   * Call in the corresponding controller
   */
	public function set(
    string $view,
  ):void
	{
    $route = $this->pp->route();
    if (!isset(self::VIEWS[$route]))
    {
      throw new \Exception(
        sprintf('unsupported route %s', $route)
      );
    }
    if (!in_array($view, self::VIEWS[$route]))
    {
      throw new \Exception(
        sprintf('unsupported view %s for route $s', $view, $route)
      );
    }
    $key = sprintf('view:%s:%s:%s', 
      $this->pp->schema(),
      $this->pp->role_short(),
      $this->pp->route(),
    );
    /** @var Session $session */
    $session = $this->request_stack->getSession();
    $session->set($key, $view);
	}

  /** get view parameter to create links */
  public function get(
    string $route,
  ):string
  {
    if (!isset(self::VIEWS[$route]))
    {
      throw new \Exception(
        sprintf('unsupported route %s', $route)
      );
    }
    $key = sprintf('view:%s:%s:%s', 
      $this->pp->schema(),
      $this->pp->role_short(),
      $route,
    );
    /** @var Session $session */
    $session = $this->request_stack->getSession();
    return $session->get($key, self::VIEWS[$route][0]);
  }
}
