<?php declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::RESPONSE)]
class CorsListener
{
  public function __construct(
    private readonly string $env_s3_url
  )
  {
  }

  public function __invoke(
    ResponseEvent $event,
  ):void
  {
    $response = $event->getResponse();

    $allow_origin = rtrim($this->env_s3_url, '/');
    $response->headers->set('Access-Control-Allow-Origin', $allow_origin);
  }
}
