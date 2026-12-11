<?php declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\Event\WorkerStartedEvent;
use Symfony\Contracts\Cache\CacheInterface;

class MessengerWorkerListener
{
  public function __construct(
    private readonly CacheInterface $cache,
    #[Autowire(env: 'default::WORKER_ID')]
    private readonly string $worker_id,
  )
  {
  }

  #[AsEventListener(event: WorkerStartedEvent::class)]
  public function on_worker_started(
    WorkerStartedEvent $event,
  ):void
  {
    $this->update_worker_status();
  }

  #[AsEventListener(event: WorkerRunningEvent::class)]
  public function on_worker_running(
    WorkerRunningEvent $event,
  ):void
  {
    $this->update_worker_status();
  }

  private function update_worker_status():void
  {
    $worker_name = $this->worker_id ?: 'unknown';
    $key = 'worker_last_seen.' . $worker_name;

    $this->cache->get($key, function ($item) {
      $item->expiresAfter(300);
      return time();
    });    
  }
}
