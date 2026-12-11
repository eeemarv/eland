<?php declare(strict_types=1);

namespace App\Controller\Config;

use App\Command\Config\ConfigLandingPageCommand;
use App\Controller\BaseController;
use App\Form\Type\Config\ConfigLandingPageType;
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
class ConfigLandingPageController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Config,
    parent: 'config',
    path: '/config/landing-page',
    name: 'config_landing_page',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    $command = new ConfigLandingPageCommand();
    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(ConfigLandingPageType::class, $command);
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
          key: 'config_landing_page_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'config_landing_page_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'config_landing_page', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('config/config_landing_page.html.twig', [
      'form'  => $form->createView(),
    ]);
  }
}
