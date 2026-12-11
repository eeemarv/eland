<?php declare(strict_types=1);

namespace App\Controller\Users;

use App\Command\Users\UsersAccountCodeCommand;
use App\Controller\BaseController;
use App\Form\Type\Users\UsersAccountCodeType;
use App\Repository\UserLogRepository;
use App\Repository\UserRepository;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\UsersSubModule;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use App\Service\UserCacheService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UsersAccountCodeEditController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Accounts,
    parent: 'users_show',
    is_self: false,
    mode: 'edit',
    path: '/users/{id}/account-code/edit',
    name: 'users_account_code_edit',
    methods: ['GET', 'POST'],
  )]

  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Accounts,
    parent: 'users_show_self',
    is_self: true,
    mode: 'edit',
    path: '/users/self/account-code/edit',
    name: 'users_account_code_edit_self',
    methods: ['GET', 'POST'],
  )]

  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Accounts,
    parent: 'users_show',
    is_self: false,
    mode: 'add',
    path: '/users/{id}/account-code/add',
    name: 'users_account_code_add',
    methods: ['GET', 'POST'],
  )]

  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Accounts,
    parent: 'users_show_self',
    is_self: true,
    mode: 'add',
    path: '/users/self/account-code/add',
    name: 'users_account_code_add_self',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    bool $_is_self,
    string $_mode,
    UserCacheService $user_cache_service,
    UserRepository $user_repository,
    UserLogRepository $user_log_repository,
    PageParamsService $pp,
    SessionUserService $su,
    int|null $id = null,
  ): Response 
  {
    if (
      !$_is_self
      && $su->is_owner($id)
    ) 
    {
      return $this->redirectToRoute(
        route: 'users_account_edit_self',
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

    $code_set_previously = false;

    if (isset($user['code']) && $user['code'] !== '') 
    {
      $code_set_previously = true;
    }

    if ($code_set_previously) 
    {
      if ($_mode === 'add') {
        throw $this->createAccessDeniedException(
          'Wrong route: account already exists (use edit route instead)'
        );
      }
    } 
    else 
    {
      if ($_mode === 'edit') {
        throw $this->createAccessDeniedException(
          'Wrong route: can not edit non-existing account (use add route instead)'
        );
      }
    }

    $form_options = [
      'log_comment_enabled' => true,
      'ignore_code' => $user['code'],
    ];

    $command = new UsersAccountCodeCommand();

    $is_intersystem = isset($user['remote_schema']) || isset($user['remote_email']);

    $command->user_id = $id;
    $command->code = $user['code'];
    $org_command = clone $command;

    $form = $this->createForm(
      type: UsersAccountCodeType::class,
      data: $command,
      options: $form_options,
    );

    $form->handleRequest($request);

    if (
      $form->isSubmitted()
      && $form->isValid()
    ) 
    {
      $log_comment = $form->get('log_comment')->getData();

      if ($org_command == $command) 
      {
        $this->add_flash_warning(
          key: 'users_account_code_edit_warning',
          mode: $_mode,
        );
      } 
      else 
      {
        $user_repository->set_code(
          id: $id,
          code: $command->code,
          schema: $pp->schema_o(),
        );

        $user_cache_service->clear(
          id: $id,
          schema: $pp->schema(),
        );

        $user_log_repository->insert(
          user_id: $id,
          old_data: (array) $org_command,
          new_data: (array) $command,
          comment: $log_comment,
          created_by: $su->id() ?: null,
          route: $pp->route(),
          schema: $pp->schema_o(),
        );

        $this->add_flash_success(
          key: 'users_account_code_edit_success',
          old_value: $org_command->code,
          new_value: $command->code,
          value: $command->code,
          mode: $_mode,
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
          ...$pp->ary(),
          'id' => $id,
        ],
      );
    }

    return $this->render('users/users_account_code_edit.html.twig', [
      'form' => $form->createView(),
      'user' => $user,
      'id' => $id,
      'is_self' => $_is_self,
      'mode' => $_mode,
      'is_intersystem' => $is_intersystem,
    ]);
  }
}
