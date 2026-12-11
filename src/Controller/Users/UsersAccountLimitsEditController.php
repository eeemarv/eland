<?php declare(strict_types=1);

namespace App\Controller\Users;

use App\Command\Users\UsersAccountLimitsCommand;
use App\Controller\BaseController;
use App\Form\Type\Users\UsersAccountLimitsType;
use App\Repository\AccountRepository;
use App\Repository\UserLogRepository;
use App\Repository\UserRepository;
use App\Routing\AccessLevel;
use App\Routing\AccountsSubModule;
use App\Routing\SchemaRoute;
use App\Service\ConfigService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UsersAccountLimitsEditController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AccountsSubModule::Limits,
    parent: 'users_show',
    is_self: false,
    path: '/users/{id}/account-limits/edit',
    name: 'users_account_limits_edit',
    methods: ['GET', 'POST'],
  )]

  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AccountsSubModule::Limits,
    parent: 'users_show_self',
    is_self: true,
    path: '/users/self/account-limits/edit',
    name: 'users_account_limits_edit_self',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    bool $_is_self,
    UserRepository $user_repository,
    UserLogRepository $user_log_repository,
    AccountRepository $account_repository,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
    int|null $id = null,
  ):Response
  {

    if (!$_is_self
      && $su->is_owner($id))
    {
      return $this->redirectToRoute(
        route: 'users_account_limits_edit_self',
        parameters: $pp->ary(),
      );
    }

    if ($_is_self)
    {
      $id = $su->id();
    }

    $user = $user_repository->get(
      id: $id,
      schema: $pp->schema_o(),
    );

    if ($user === false)
    {
      throw $this->createNotFoundException(
        'User with id ' . $id . ' not found'
      );
    }

    if (!isset($user['code']) || $user['code'] === '')
    {
      throw $this->createAccessDeniedException(
        'No account code set for this user, limits can not be edited.'
      );
    }

    $currency = $config_service->get_str(
      config_id: 'transactions.currency.name',
      schema: $pp->schema_o(),
    );

    $command = new UsersAccountLimitsCommand();

    $is_intersystem = isset($user['remote_schema']) || isset($user['remote_email']);

    $min_limit = $account_repository->get_min_limit(
      account_id: $id,
      schema: $pp->schema_o(),
    );
    $max_limit = $account_repository->get_max_limit(
      account_id: $id,
      schema: $pp->schema_o(),
    );

    $command->min_limit = $min_limit;
    $command->max_limit = $max_limit;
    $org_command = clone $command;

    $form = $this->createForm(
      type: UsersAccountLimitsType::class,
      data: $command,
      options: [
        'log_comment_enabled' => true,
      ]
    );

    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $log_comment = $form->get('log_comment')->getData();

      $changed = false;

      if ($command->min_limit === $min_limit)
      {
        $this->add_flash_warning(
          key: 'users_account_limits_edit_min_warning',
          name: $user['code'],
        );
      }
      else
      {
        $account_repository->set_min_limit(
          account_id: $id,
          min_limit: $command->min_limit,
          created_by: $su->id(),
          schema: $pp->schema_o(),
        );

        $changed = true;
        $min_limit_action = 'edit';

        if ($command->min_limit === null)
        {
          $min_limit_action = 'del';
        }
        else if ($min_limit === null)
        {
          $min_limit_action = 'add';
        }

        $this->add_flash_success(
          key: 'users_account_limits_edit_min_success',
          old_value: $min_limit,
          new_value: $command->min_limit,
          mode: $min_limit_action,
          name: $user['code'],
          params: [
            'currency'  => $currency,
          ],
        );
      }

      if ($command->max_limit === $max_limit)
      {
        $this->add_flash_warning(
          key: 'users_account_limits_edit_max_warning',
          name: $user['code'],
        );
      }
      else
      {
        $account_repository->set_max_limit(
          account_id: $id,
          max_limit: $command->max_limit,
          created_by: $su->id(),
          schema: $pp->schema_o(),
        );

        $changed = true;
        $max_limit_action = 'edit';

        if ($command->max_limit === null)
        {
          $max_limit_action = 'del';
        }
        else if ($max_limit === null)
        {
          $max_limit_action = 'add';
        }

        $this->add_flash_success(
          key: 'users_account_limits_edit_max_success',
          old_value: $max_limit,
          new_value: $command->max_limit,
          mode: $max_limit_action,
          name: $user['code'],
          params: [
            'currency'  => $currency,
          ],
        );
      }

      if ($changed)
      {
        $user_log_repository->insert(
          user_id: $id,
          old_data: (array) $org_command,
          new_data: (array) $command,
          comment: $log_comment,
          created_by: $su->id() ?: null,
          route: $pp->route(),
          schema: $pp->schema_o(),
        );
      }

      if ($_is_self)
      {
        return $this->redirectToRoute(
          route: 'users_show_self',
          parameters: $pp->ary(),
        );
      }

      return $this->redirectToRoute(
        route: 'users_show',
        parameters: [
          ... $pp->ary(),
          'id' => $id,
        ],
      );
    }

    return $this->render('users/users_account_limits_edit.html.twig', [
      'form'              => $form->createView(),
      'user'              => $user,
      'id'                => $id,
      'is_self'           => $_is_self,
      'is_intersystem'    => $is_intersystem,
    ]);
  }
}
