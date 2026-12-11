<?php declare(strict_types=1);

namespace App\Form\Handler\UsersBulk;

use App\Command\UsersBulk\UsersBulkMaxLimitCommand;
use App\Form\Type\UsersBulk\UsersBulkMaxLimitType;
use App\Repository\AccountRepository;
use App\Repository\UserRepository;
use App\Service\ConfigService;
use App\Service\FlashService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\Form\FormFactoryInterface;

class UsersBulkMaxLimitFormHandler extends UsersBulkBaseFormHandler
{
  public function __construct(
    FormFactoryInterface $form_factory,
    PageParamsService $pp,
    FlashService $flash_service,
    UserRepository $user_repository,    
    private readonly SessionUserService $su,
    private readonly AccountRepository $account_repository,
    private readonly ConfigService $config_service,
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
    return UsersBulkMaxLimitType::class;
  }

  public function get_data():UsersBulkMaxLimitCommand
  {
    return new UsersBulkMaxLimitCommand();
  }

  public function get_log_comment_enabled(): bool
  {
    return false;
  }

  public function process_submit():void
  {
    $max_limit = $this->data->max_limit ?? null;
    $change_ary = [];
    $no_change_ary = [];

    foreach($this->s_user_ary as $uid => $user)
    {
      if ($user['max_limit'] === $max_limit)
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
      $this->account_repository->set_bulk_max_limit(
        account_ids: $change_ary,
        max_limit: $max_limit,
        created_by: $this->su->id() ?: null,
        schema: $this->pp->schema_o(),
      );

      $currency = $this->config_service->get_str(
        config_id: 'transactions.currency.name', 
        schema: $this->pp->schema_o(),
      );

      $this->add_flash_success(
        key: 'users_bulk_max_limit_success',
        count: count($change_ary),
        params: [
          'max_limit' => $max_limit,
          'currency' => $currency,
          'deleted' => isset($max_limit) ? 'no' : 'yes',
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
        key: 'users_bulk_max_limit_warning',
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
