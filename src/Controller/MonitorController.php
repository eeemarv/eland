<?php declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;

#[AsController]
class MonitorController extends BaseController
{
  const EXPECTED_WORKERS = ['schedule', 'worker', 'images'];

  #[Route(
    '/monitor',
    name: 'monitor',
    methods: ['GET'],
    priority: 40,
  )]

  public function __invoke(
    CacheInterface $cache,
  ):JsonResponse
  {
    $status_ary = [];
    $has_error = false;

    foreach (self::EXPECTED_WORKERS as $worker_id) 
    {
      $key = 'worker_last_seen.' . $worker_id;
      $last_seen = $cache->get($key, fn () => null);

      if (isset($last_seen)) 
      {
        $status_ary[$worker_id] = [
          'status' => 'ONLINE',
          'last_seen' => date('Y-m-d H:i:s', $last_seen),
        ];

        continue;
      }

      $status_ary[$worker_id] = 'OFFLINE';
      $has_error = true;        
    }

    if ($has_error) 
    {
      return $this->json(
        data: [
          'status'  => 'unhealty',
          'workers' => $status_ary,
        ], 
        status: 503,
      );
    }

    return $this->json(
      data: [
        'status' => 'healthy',
        'workers' => $status_ary,
      ], 
      status: 200,
    );
  }
}
