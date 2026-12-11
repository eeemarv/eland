<?php declare(strict_types=1);

namespace App\Controller\Users;

use App\Command\Users\UsersAccountLeavingCommand;
use App\Controller\BaseController;
use App\Form\Type\Users\UsersAccountLeavingType;
use App\Repository\AccountRepository;
use App\Repository\UserLogRepository;
use App\Repository\UserRepository;
use App\Routing\AccessLevel;
use App\Routing\AccountsSubModule;
use App\Routing\SchemaRoute;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use App\Service\UserCacheService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UsersAccountLeavingEditController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AccountsSubModule::Leaving,
    parent: 'users_show',
    is_self: false,
    path: '/users/{id}/account-leaving/edit',
    name: 'users_account_leaving_edit',
    methods: ['GET', 'POST'],
  )]

  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AccountsSubModule::Leaving,
    parent: 'users_show_self',
    is_self: true,
    path: '/users/self/account-leaving/edit',
    name: 'users_account_leaving_edit_self',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    bool $_is_self,
    UserRepository $user_repository,
    AccountRepository $account_repository,
    UserCacheService $user_cache_service,
    UserLogRepository $user_log_repository,
    PageParamsService $pp,
    SessionUserService $su,
    int|null $id = null,
  ): Response 
  {

    if (
      !$_is_self
      && $su->is_owner($id)
    ) {
      return $this->redirectToRoute(
        route: 'users_account_leaving_edit_self',
        parameters: $pp->ary()
      );
    }

    if ($_is_self) {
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
        'No account code set for this user, leaving status can not be edited.'
      );
    }

    if (!$user['is_active']) 
    {
      throw $this->createAccessDeniedException(
        'Leaving status can not be edited of inactive user account'
      );
    }

    if (isset($user['remote_schema']) || isset($user['remote_email'])) 
    {
      throw $this->createAccessDeniedException(
        'Leaving status can not be edited of intersystem account'
      );
    }

    $code = $user['code'];
    $is_leaving = $user['is_leaving'];

    $balance = $account_repository->get_balance(
      account_id: $id,
      schema: $pp->schema_o(),
    );

    $command = new UsersAccountLeavingCommand();

    $is_intersystem = isset($user['remote_schema']) || isset($user['remote_email']);

    $command->is_leaving = $is_leaving;

    $form = $this->createForm(
      type: UsersAccountLeavingType::class,
      data: $command,
      options: [
        'log_comment_enabled' => true,
      ]
    );

    $form->handleRequest($request);

    if (
      $form->isSubmitted()
      && $form->isValid()
    ) 
    {
      $log_comment = $form->get('log_comment')->getData();

      if ($is_leaving === $command->is_leaving) 
      {
        $this->add_flash_warning(
          key: 'users_account_leaving_edit_warning',
          value: $code,
        );
      } 
      else 
      {
        $user_repository->set_is_leaving(
          id: $id,
          is_leaving: $command->is_leaving,
          schema: $pp->schema_o(),
        );

        $user_cache_service->clear(
          id: $id,
          schema: $pp->schema(),
        );

        $user_log_repository->insert(
          user_id: $id,
          old_data: ['is_leaving' => $is_leaving],
          new_data: ['is_leaving' => $command->is_leaving],
          comment: $log_comment,
          created_by: $su->id() ?: null,
          route: $pp->route(),
          schema: $pp->schema_o(),
          meta_data: [
            'send_email' => $command->send_email,
            'send_email_cc' => $command->send_email_cc,
          ],
        );

        $this->add_flash_success(
          key: 'users_account_leaving_edit_success',
          value: $code,
          params: [
            'leaving' => $command->is_leaving ? 'yes' : 'no',
          ],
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

    return $this->render('users/users_account_leaving_edit.html.twig', [
      'form' => $form->createView(),
      'user' => $user,
      'id' => $id,
      'is_self' => $_is_self,
      'is_intersystem' => $is_intersystem,
      'balance' => $balance,
    ]);
  }
}
