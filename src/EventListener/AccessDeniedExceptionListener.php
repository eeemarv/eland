<?php declare(strict_types=1);

namespace App\EventListener;

use App\Service\PageParamsService;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[AsEventListener(
  event: ExceptionEvent::class,
  priority: 1000,
)]

class AccessDeniedExceptionListener
{
  public function __construct(
    private readonly UrlGeneratorInterface $url_generator,
    private readonly PageParamsService $pp,
  )
  {
  }

  public function __invoke(
    ExceptionEvent $event,
  )
  {
    $exception = $event->getThrowable();

    if ($exception instanceof AccessDeniedException)
    {
      $redirect_url = null;

      if ($this->pp->schema())
      {
        $request = $event->getRequest();

        if ($this->pp->org_schema())
        {
          $redirect_url = $this->url_generator->generate(
            'login',
            [
              'schema'    => $this->pp->org_schema(),
              'location'  => $request->getRequestUri(),
            ],
          );
        }
        else
        {
          $redirect_url = $this->url_generator->generate(
            'login',
            [
              'schema'    => $this->pp->schema(),
              'location'  => $request->getRequestUri(),
            ]
          );
        }
      }
      else
      {
        $redirect_url = $this->url_generator->generate('index');
      }
      $response = new RedirectResponse($redirect_url);
      $response->send();
    }
  }
}
