<?php declare(strict_types=1);

namespace App\Form\Handler\UsersBulk;

use App\Command\UsersBulk\UsersBulkAccountLeavingCommand;
use App\Form\Type\UsersBulk\UsersBulkAccountLeavingType;
use App\Repository\UserLogRepository;
use App\Repository\UserRepository;
use App\Service\FlashService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use App\Service\UserCacheService;
use Symfony\Component\Form\FormFactoryInterface;

class UsersBulkAccountLeavingFormHandler extends UsersBulkBaseFormHandler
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
    return UsersBulkAccountLeavingType::class;
  }

  public function get_data():UsersBulkAccountLeavingCommand
  {
    return new UsersBulkAccountLeavingCommand();
  }

  public function get_log_comment_enabled(): bool
  {
    return true;
  }

  public function process_submit():void
  {
    $is_leaving = $this->data->is_leaving;
    $change_ary = [];
    $no_change_ary = [];
    $old_data = [];

    foreach($this->s_user_ary as $uid => $user)
    {
      if ($user['is_leaving'] === $is_leaving
        || !$user['is_active']
        || isset($user['remote_schema'])
        || isset($user['remote_email'])
      )
      {
        $no_change_ary[] = (int) $uid;
      }
      else
      {
        $change_ary[] = (int) $uid;
        $old_data[$uid] = [
          'is_leaving'  => !$is_leaving,
        ];
      }
    }

    if (count($change_ary))
    {
      $this->user_repository->set_bulk_leaving(
        is_leaving: $is_leaving,
        user_ids: $change_ary,
        schema: $this->pp->schema_o(),
      );

      /*
        $meta_data = (object) array_intersect_key((array) $bulk_leaving_command, [
          'send_email'  => true,
          'send_email_cc' => true,
        ]);
      */
      $meta_data = [];

      $this->user_log_repository->bulk_insert(
        users_old_data_ary: $old_data,
        new_data: ['is_leaving' => $is_leaving],
        comment: $this->log_comment,
        created_by: $this->su->id() ?: null,
        route: $this->pp->route(),
        action: 'active_edit',
        schema: $this->pp->schema_o(),
        meta_data: $meta_data,
      );

      foreach ($change_ary as $uid)
      {
        $this->user_cache_service->clear(
          id: $uid,
          schema: $this->pp->schema(),
        );
      }

      $this->add_flash_success(
        key: 'users_bulk_leaving_success',
        count: count($change_ary),
        params: [
          'leaving' => $is_leaving ?  'yes' : 'no',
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
        key: 'users_bulk_leaving_warning',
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

