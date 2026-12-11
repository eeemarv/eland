<?php declare(strict_types=1);

namespace App\Form\Handler\UsersBulk;

use App\Command\UsersBulk\UsersBulkFullNameAccessCommand;
use App\Form\Type\UsersBulk\UsersBulkFullNameAccessType;
use App\Repository\UserRepository;
use App\Service\FlashService;
use App\Service\PageParamsService;
use App\Service\UserCacheService;
use Symfony\Component\Form\FormFactoryInterface;

class UsersBulkFullNameAccessFormHandler extends UsersBulkBaseFormHandler
{
  public function __construct(
    FormFactoryInterface $form_factory,
    PageParamsService $pp,
    FlashService $flash_service,
    UserRepository $user_repository,
    private readonly UserCacheService $user_cache_service,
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
    return UsersBulkFullNameAccessType::class;
  }

  public function get_data():UsersBulkFullNameAccessCommand
  {
    return new UsersBulkFullNameAccessCommand();
  }

  public function get_log_comment_enabled(): bool
  {
    return false;
  }

  public function process_submit():void
  {
    $access = $this->data->access;
    $change_ary = [];
    $no_change_ary = [];

    foreach($this->s_user_ary as $uid => $user)
    {
      if ($user['full_name_access'] === $access)
      {
        $no_change_ary[] = (int) $uid;
      }
      else
      {
        $change_ary[] = (int) $uid;
      }
    }

    if (count($change_ary))
    {
      $this->user_repository->set_bulk_full_name_access(
        full_name_access: $access,
        user_ids: $change_ary,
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
        key: 'users_bulk_full_name_access_success',
        count: count($change_ary),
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
        key: 'users_bulk_full_name_access_warning',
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
