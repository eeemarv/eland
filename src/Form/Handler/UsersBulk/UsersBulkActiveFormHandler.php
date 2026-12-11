<?php declare(strict_types=1);

namespace App\Form\Handler\UsersBulk;

use App\Command\UsersBulk\UsersBulkActiveCommand;
use App\Form\Type\UsersBulk\UsersBulkActiveType;
use App\Repository\UserLogRepository;
use App\Repository\UserRepository;
use App\Service\FlashService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use App\Service\UserCacheService;
use Symfony\Component\Form\FormFactoryInterface;

class UsersBulkActiveFormHandler extends UsersBulkBaseFormHandler
{
  public function __construct(
    FormFactoryInterface $form_factory,
    PageParamsService $pp,
    FlashService $flash_service,
    UserRepository $user_repository,    
    private readonly UserLogRepository $user_log_repository,    
    private readonly UserCacheService $user_cache_service,
    private readonly SessionUserService $su,
  )
  {
    parent::__construct(
      form_factory: $form_factory,
      pp: $pp,
      flash_service: $flash_service,
      user_repository: $user_repository,      
    );
  }

  public function get_form_type():string
  {
    return UsersBulkActiveType::class;
  }

  public function get_data():UsersBulkActiveCommand
  {
    return new UsersBulkActiveCommand();
  }

  public function get_log_comment_enabled(): bool
  {
    return true;
  }

  public function process_submit():void
  {
    $is_active = $this->data->is_active;
    $change_ary = [];
    $no_change_ary = [];
    $old_data = [];

    foreach($this->s_user_ary as $uid => $user)
    {
      if ($user['is_active'] === $is_active)
      {
        $no_change_ary[] = (int) $uid;
      }
      else
      {
        $change_ary[] = (int) $uid;
        $old_data[(int) $uid] = [
          'is_active' => !$is_active,
        ];
      }
    }

    if (count($change_ary))
    {
      $this->user_repository->set_bulk_active(
        is_active: $is_active,
        user_ids: $change_ary,
        schema: $this->pp->schema_o(),
      );

      $this->user_log_repository->bulk_insert(
        users_old_data_ary: $old_data,
        new_data: ['is_active' => $is_active],
        comment: $this->log_comment,
        created_by: $this->su->id() ?: null,
        route: $this->pp->route(),
        action: 'active_edit',
        schema: $this->pp->schema_o(),
      );

      foreach ($change_ary as $uid)
      {
        $this->user_cache_service->clear(
          id: $uid,
          schema: $this->pp->schema(),
        );
      }

      $this->add_flash_success(
        key: 'users_bulk_active_success',
        count: count($change_ary),
        params: [
          'activated' => $is_active ?  'yes' : 'no',
        ],
      );

      foreach ($change_ary as $uid)
      {
        $this->add_flash_success(
          user: $this->s_user_ary[$uid],
        );
      }
    }

    if (count($no_change_ary))
    {
      $this->add_flash_warning(
        key: 'users_bulk_active_warning',
        count: count($no_change_ary),
      );

      foreach ($no_change_ary as $uid)
      {
        $this->add_flash_warning(
          user: $this->s_user_ary[$uid],
        );
      }
    }
  }
}

