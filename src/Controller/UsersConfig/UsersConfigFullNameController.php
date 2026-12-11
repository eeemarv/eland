<?php declare(strict_types=1);

namespace App\Controller\UsersConfig;

use App\Command\UsersConfig\UsersConfigFullNameCommand;
use App\Controller\BaseController;
use App\Form\Type\UsersConfig\UsersConfigFullNameType;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\UsersSubModule;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UsersConfigFullNameController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::FullName,
    parent: 'users_config',
    path: '/users/config/full-name',
    name: 'users_config_full_name',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {

    $command = new UsersConfigFullNameCommand();
    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(
      type: UsersConfigFullNameType::class,
      data: $command,
    );
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {

      $changed = $config_service->store_command(
        command: $command,
        route: $pp->route(),
        user_id: $su->id() ?: null,
        schema: $pp->schema_o(),
      );

      if ($changed)
      {
        $this->add_flash_success(
          key: 'users_config_full_name_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'users_config_full_name_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'users_config_full_name', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('users_config/users_config_full_name.html.twig', [
      'form'  => $form->createView(),
    ]);
  }
}
