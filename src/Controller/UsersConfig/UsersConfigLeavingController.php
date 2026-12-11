<?php declare(strict_types=1);

namespace App\Controller\UsersConfig;

use App\Command\UsersConfig\UsersConfigLeavingCommand;
use App\Controller\BaseController;
use App\Form\Type\UsersConfig\UsersConfigLeavingType;
use App\Routing\AccessLevel;
use App\Routing\AccountsSubModule;
use App\Routing\SchemaRoute;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UsersConfigLeavingController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AccountsSubModule::Leaving,
    parent: 'users_config',
    path: '/users/config/leaving',
    name: 'users_config_leaving',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    if (!$config_service->get_bool(
      config_id: 'users.leaving.enabled',
      schema: $pp->schema_o(),
    ))
    {
      throw $this->createNotFoundException(
        'Leaving users not enabled.'
      );
    }

    $command = new UsersConfigLeavingCommand();

    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(
      type: UsersConfigLeavingType::class,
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
          key: 'users_config_leaving_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'users_config_leaving_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'users_config_leaving', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('users_config/users_config_leaving.html.twig', [
      'form'=>  $form->createView(),
    ]);
  }
}
