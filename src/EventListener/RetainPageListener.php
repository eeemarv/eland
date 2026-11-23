<?php declare(strict_types=1);

namespace App\EventListener;

use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::CONTROLLER)]
class RetainPageListener
{
  public function __construct(
    private readonly PageParamsService $pp,
    private readonly SessionUserService $su,
  )
  {
  }

  public function __invoke(
    ControllerEvent $event,
  ):void
  {
    if (!$event->isMainRequest())
    {
      return;
    }

    $request = $event->getRequest();

    if (!$request->isMethod('GET'))
    {
      return;
    }

    if ($request->isXmlHttpRequest())
    {
      return;
    }

    if ($request->getRequestFormat() !== 'html') 
    {
      return;
    }

    if ($request->headers->has('Sec-Fetch-Mode') 
      && $request->headers->get('Sec-Fetch-Mode') !== 'navigate') 
    {
      return;
    }

    if (!$request->attributes->has('schema'))
    {
      return;
    }

    if (!$this->pp->schema())
    {
      return;
    }

    if ($this->pp->is_anonymous())
    {
      return;
    }

    if (!$this->su->is_system_self())
    {
      return;
    }

    if ($this->pp->is_guest())
    {
      return;
    }

    $session = $request->getSession();

    $session->set(
      name: $this->pp->schema() . ':last',
      value: [
        'path'  => $request->getRequestUri(),
        'route' => $this->pp->route(),
        'role_short'  => $this->pp->role_short(),
      ],
    );
  }
}
