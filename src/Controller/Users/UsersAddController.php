<?php declare(strict_types=1);

namespace App\Controller\Users;

use App\Command\Users\UsersAddCommand;
use App\Controller\BaseController;
use App\Form\Type\Users\UsersAddType;
use App\Repository\UserLogRepository;
use App\Repository\UserRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UsersAddController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Users,
    parent: 'users',
    path: '/users/add',
    name: 'users_add',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    UserRepository $user_repository,
    UserLogRepository $user_log_repository,
    PageParamsService $pp,
    SessionUserService $su,
  ): Response 
  {
    $command = new UsersAddCommand();
    $form_options = [
      'log_comment_enabled' => true,
    ];

    $form = $this->createForm(
      type: UsersAddType::class,
      data: $command,
      options: $form_options,
    );

    $form->handleRequest($request);

    if (
      $form->isSubmitted()
      && $form->isValid()
    ) 
    {
      $command = $form->getData();
      $log_comment = $form->get('log_comment')->getData();

      $user_id = $user_repository->add(
        name: $command->name,
        email: $command->email,
        created_by: $su->id() ?: null,
        schema: $pp->schema_o(),
      );

      $user_log_repository->insert(
        user_id: $user_id,
        new_data: (array) $command,
        comment: $log_comment,
        created_by: $su->id() ?: null,
        route: $pp->route(),
        schema: $pp->schema_o(),
      );

      $this->add_flash_success(
        key:'users_add_success',
        name: $command->name,
        params: [
          'email' => $command->email,
        ],
      );

      return $this->redirectToRoute(
        route: 'users_show',
        parameters: [
          ...$pp->ary(),
          'id' => $user_id,
        ],
      );
    }

    return $this->render('users/users_add.html.twig', [
      'form' => $form->createView(),
    ]);
  }
}
