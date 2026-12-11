<?php declare(strict_types=1);

namespace App\Controller;

use App\Service\FlashService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[AsController]
class BaseController extends AbstractController
{

  protected function add_flash_success(
    string|null $key = null,
    array $params = [],
    bool $is_raw = false,
    bool|null $is_self = null,
    bool|null $is_enabled = null,
    array|null $user = null, 
    string|null $user_info = null,
    int|null $count = null,
    string|null $name = null,
    string|int|null $value = null,
    string|int|null $old_value = null,
    string|int|null $new_value = null,
    string|null $mode = null,
    string $domain = 'flash',    
  ):void
  {
    /** @var FlashService $flash_service */
    $flash_service = $this->container->get(FlashService::class);
    $flash_service->add(
      type: 'success',
      key: $key,
      params: $params,
      is_raw: $is_raw,
      is_self: $is_self,
      is_enabled: $is_enabled,
      user: $user,
      user_info: $user_info,
      count: $count,
      name: $name,
      value: $value,
      old_value: $old_value,
      new_value: $new_value,
      mode: $mode,
      domain: $domain,
    );
  }

  protected function add_flash_warning(
    string|null $key = null,
    array $params = [],
    bool $is_raw = false, 
    bool|null $is_self = null,
    bool|null $is_enabled = null,
    array|null $user = null, 
    string|null $user_info = null,
    int|null $count = null,
    string|null $name = null,
    string|int|null $value = null,
    string|int|null $old_value = null,
    string|int|null $new_value = null,
    string|null $mode = null,
    string $domain = 'flash',    
  ):void
  {
    /** @var FlashService $flash_service */
    $flash_service = $this->container->get(FlashService::class);
    $flash_service->add(
      type: 'warning',
      key: $key,
      params: $params,
      is_raw: $is_raw,
      is_self: $is_self,
      is_enabled: $is_enabled,
      user: $user,
      user_info: $user_info,
      count: $count,
      name: $name,
      value: $value,
      old_value: $old_value,
      new_value: $new_value,
      mode: $mode,
      domain: $domain,
    );
  }

  protected function add_flash_error(
    string|null $key = null,
    array $params = [],
    bool $is_raw = false,
    bool|null $is_self = null,
    bool|null $is_enabled = null,
    array|null $user = null, 
    string|null $user_info = null,
    int|null $count = null,
    string|null $name = null,
    string|int|null $value = null,
    string|int|null $old_value = null,
    string|int|null $new_value = null, 
    string|null $mode = null,
    string $domain = 'flash',    
  ):void
  {
    /** @var FlashService $flash_service */
    $flash_service = $this->container->get(FlashService::class);
    $flash_service->add(
      type: 'error',
      key: $key,
      params: $params,
      is_raw: $is_raw,
      is_self: $is_self,
      is_enabled: $is_enabled,
      user: $user,
      user_info: $user_info,
      count: $count,
      name: $name,
      value: $value,
      old_value: $old_value,
      new_value: $new_value,
      mode: $mode, 
      domain: $domain,
    );
  }

  public static function getSubscribedServices(): array
  {
    return [
      ...parent::getSubscribedServices(), 
      FlashService::class => FlashService::class,
    ];
  }
}
