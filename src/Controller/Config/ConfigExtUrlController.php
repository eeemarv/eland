<?php declare(strict_types=1);

namespace App\Controller\Config;

use App\Command\Config\ConfigExtUrlCommand;
use App\Controller\BaseController;
use App\Form\Type\Config\ConfigExtUrlType;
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
class ConfigExtUrlController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Config,
    parent: 'config',
    path: '/config/ext-url',
    name: 'config_ext_url',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    $command = new ConfigExtUrlCommand();
    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(ConfigExtUrlType::class, $command);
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
          key: 'config_ext_url_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'config_ext_url_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'config_ext_url', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('config/config_ext_url.html.twig', [
      'form'  => $form->createView(),
    ]);
  }
}
