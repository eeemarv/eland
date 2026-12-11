<?php declare(strict_types=1);

namespace App\Service;

use App\DTO\FlashMessage;
use App\Service\PageParamsService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\TranslatableMessage;

class FlashService
{
	public function __construct(
		private readonly RequestStack $request_stack,
    private readonly PageParamsService $pp,
    private readonly UrlGeneratorInterface $url_generator,
	)
	{
	}

  public function add_success(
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
    string $domain = 'flash',    
  ):void
  {
    $this->add(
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
      domain: $domain,
    );
  }

  public function add_warning(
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
    string $domain = 'flash',    
  ):void
  {
    $this->add(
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
      domain: $domain,
    );
  }

	public function add(
    string $type,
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
    if (isset($user))
    {
      $key = 'user';
      $params['code'] = $user['code'] ?? '***';
      $params['name'] = $user['name'];
      $params['user_info'] = $user_info;
      if ($this->pp->is_admin() && isset($user['id']))
      {
        $ao = '<a href="';
        $ao .= $this->url_generator->generate('users_show', [
          ...$this->pp->ary(),
          'id'  => $user['id'],
        ]);
        $ao .= '">'; 
        $params['ao'] = $ao;
        $params['ac'] = '</a>';
        $is_raw = true;
      }
    }

    if (!isset($key))
    {
      throw new \Exception('translation key not set');
    }

    if (!in_array($type, ['success', 'warning', 'danger', 'info']))
    {
      throw new \Exception('type ' . $type . ' not allowed');
    }

    if (isset($count))
    {
      $params['count'] = $count;
    }

    if (isset($name))
    {
      $params['name'] = $name;
    }

    if (isset($value))
    {
      $params['value'] = $value;
    }

    if (isset($old_value))
    {
      $params['old_value'] = $old_value;
    }

    if (isset($new_value))
    {
      $params['new_value'] = $new_value;
    }

    if (isset($mode))
    {
      $params['mode'] = $mode;
    }

    if (isset($is_self))
    {
      $params['self'] = $is_self ? 'yes' : 'no';
    }

    if (isset($is_enabled))
    {
      $params['enabled'] = $is_enabled ? 'yes' : 'no';
    }

    /** @var Session $session */
    $session = $this->request_stack->getSession();
    $translatable = new TranslatableMessage($key, $params, $domain);
    $message = new FlashMessage(
      message: $translatable,
      is_raw: $is_raw,
    );
    $session->getFlashBag()->add($type, $message);
	}
}
