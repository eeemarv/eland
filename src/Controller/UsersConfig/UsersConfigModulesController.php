<?php declare(strict_types=1);

namespace App\Controller\UsersConfig;

use App\Command\UsersConfig\UsersConfigModulesCommand;
use App\Controller\BaseController;
use App\Form\Type\UsersConfig\UsersConfigModulesType;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UsersConfigModulesController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Users,
    parent: 'users',
    path: '/users/config',
    name: 'users_config',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    $command = new UsersConfigModulesCommand();
    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(
      type: UsersConfigModulesType::class,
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
          key: 'users_config_modules_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'users_config_modules_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'users_config', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('users_config/users_config_modules.html.twig', [
      'form'  => $form->createView(),
    ]);
  }
}
