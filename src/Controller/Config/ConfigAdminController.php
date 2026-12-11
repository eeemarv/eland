<?php declare(strict_types=1);

namespace App\Controller\Config;

use App\Command\Config\ConfigAdminCommand;
use App\Controller\BaseController;
use App\Form\Type\Config\ConfigAdminType;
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
class ConfigAdminController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Config,
    parent: 'config',
    path: '/config/admin',
    name: 'config_admin',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    $command = new ConfigAdminCommand();
    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(ConfigAdminType::class, $command);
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
          key: 'config_admin_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'config_admin_success',
        );
      }
      return $this->redirectToRoute(
        route: 'config_admin', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('config/config_admin.html.twig', [
      'form' => $form->createView(),
    ]);
  }
}
