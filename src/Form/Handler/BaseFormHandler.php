<?php declare(strict_types=1);

namespace App\Form\Handler;

use App\Command\CommandInterface;
use App\Service\FlashService;
use App\Service\PageParamsService;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;

abstract class BaseFormHandler
{
  protected FormInterface|null $form = null;
  protected Request|null $request =  null;
  protected string|null $log_comment = null;
  /** form data object */
  protected mixed $data;

  public function __construct(
    protected readonly FormFactoryInterface $form_factory,
    protected readonly PageParamsService $pp,
    protected readonly FlashService $flash_service,
  )
  {
  }

  /** Classname of Form Type */
  abstract public function get_form_type():string;

  /** initial data for form */
  abstract public function get_data():CommandInterface;

  abstract public function get_log_comment_enabled():bool;

  abstract public function process_data():void;

  abstract public function process_submit():void;

  public function handle(
    Request $request,
  )
  {
    $this->request = $request;
    $options = [];
    if ($this->get_log_comment_enabled())
    {
      $options['log_comment_enabled'] = true;
    }
    $this->data = $this->get_data();
    $this->form = $this->form_factory->create(
      type: $this->get_form_type(),
      data: $this->data,
      options: $options,
    );
    $this->form->handleRequest($this->request);
    if ($this->form->isSubmitted()
      && $this->form->isValid()
    )
    {
      if ($this->get_log_comment_enabled())
      {
        $this->log_comment = $this->form->get('log_comment')->getData();        
      }

      $this->process_data();

      $this->process_submit();

      return true;
    }
    return false;
  }

  protected function add_flash_success(
    string|null $key = null,
    array $params = [],
    bool $is_raw = false,
    bool|null $is_self = null,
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
    $this->flash_service->add(
      type: 'success',
      key: $key,
      params: $params,
      is_raw: $is_raw,
      is_self: $is_self,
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
    $this->flash_service->add(
      type: 'warning',
      key: $key,
      params: $params,
      is_raw: $is_raw,
      is_self: $is_self,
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

  public function get_view(): FormView|null
  {
    if (isset($this->form))
    {
      return $this->form->createView();
    }

    return null;
  }
}