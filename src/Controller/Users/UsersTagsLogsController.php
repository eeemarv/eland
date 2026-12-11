<?php declare(strict_types=1);

namespace App\Controller\Users;

use App\Command\Users\UsersTagsCommand;
use App\Controller\BaseController;
use App\Form\Type\Users\UsersTagsType;
use App\Repository\TagRepository;
use App\Repository\UserRepository;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\UsersSubModule;
use App\Service\ConfigService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UsersTagsLogsController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Tags,
    parent: 'users_show',
    path: '/users/{id}/tags/logs',
    name: 'users_tags_logs',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    UserRepository $user_repository,
    TagRepository $tag_repository,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    if (!$config_service->get_bool(
      config_id: 'users.tags.enabled',
      schema: $pp->schema_o(),
    ))
    {
      throw $this->createAccessDeniedException(
        'Tags submodule not enabled.'
      );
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

    $is_intersystem = isset($user['remote_schema']) || isset($user['remote_email']);

    $tags = $tag_repository->get_id_ary_for_user(
      user_id: $id,
      schema: $pp->schema_o(),
      active_only: true,
    );

    $command = new UsersTagsCommand();

    $command->tags = $tags;

    $form = $this->createForm(
      type: UsersTagsType::class,
      data: $command,
      options: [
        'log_comment_enabled' => true,
      ],
    );
    $form->handleRequest($request);

    return $this->render('users/users_tags_logs.html.twig', [
      'form'              => $form->createView(),
      'user'              => $user,
      'id'                => $id,
      'is_intersystem'    => $is_intersystem,
    ]);
  }
}
