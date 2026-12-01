<?php declare(strict_types=1);

namespace App\Form\Handler\UsersBulk;

use App\Repository\UserRepository;
use App\Service\PageParamsService;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;

abstract class UsersBulkBaseFormHandler
{
  protected FormInterface|null $form = null;
  protected Request|null $request =  null;
  protected string|null $log_comment = null;
  /** form data object */
  protected mixed $data;
  /** selected user ids */
  protected array $s_user_ids = [];
  /** data of selected users */
  protected array $s_user_ary = [];

  public function __construct(
    protected readonly FormFactoryInterface $form_factory,
    protected readonly UserRepository $user_repository,
    protected readonly PageParamsService $pp,
  )
  {
  }

  /** Classname of Form Type */
  abstract public function get_form_type():string;

  /** initial data for form */
  abstract public function get_data():mixed;

  abstract public function get_log_comment_enabled():bool;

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
      $selected = $this->data->selected;
      $select_ary = explode(',', $selected);
      foreach ($select_ary as $sel_id)
      {
        $this->s_user_ids[] = (int) trim($sel_id);
      }
      $this->s_user_ary = $this->user_repository->get_selected(
        user_ids: $this->s_user_ids,
        schema: $this->pp->schema_o(),
      );

      $this->process_submit();

      return true;
    }
    return false;
  }

  protected function add_flash_no_change_for(
    int $count,
  ):void
  {
    $this->add_flash_warning(
      key: 'flash.no_change_for',
      params: [
        'count' => $count,
      ],
    );
  }

  protected function add_flash_warning(
    string|null $key = null,
    array $params = [],
    array|null $user = null,
    bool $is_raw = false,
  ):void
  {
    $this->add_flash(
      type: 'warning',
      key: $key,
      params: $params,
      user: $user,
      is_raw: $is_raw,
    );
  }

  protected function add_flash_success(
    string|null $key = null,
    array $params = [],
    array|null $user = null,
    bool $is_raw = false,
  ):void
  {
    $this->add_flash(
      type: 'success',
      key: $key,
      params: $params,
      user: $user,
      is_raw: $is_raw,
    );
  }

  protected function add_flash(
    string $type, 
    string|null $key = null,
    array $params = [],
    array|null $user = null,
    bool $is_raw = false,
  ):void
  {
    $message = [];
    if (isset($user))
    {
      $message['user'] = $user;
    }
    if (isset($key))
    {
      $message['key'] = $key;
    }
    if ($params)
    {
      $message['params'] = $params;
    }
    if ($is_raw)
    {
      $message['is_raw'] = true;
    }
    /** @var Session $session */
    $session = $this->request->getSession();
    $session->getFlashBag()->add(
      type: $type, 
      message: $message,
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