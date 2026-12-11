<?php declare(strict_types=1);

namespace App\Controller\Config;

use App\Controller\BaseController;
use App\Form\Type\Del\DelType;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

#[AsController]
class ConfigLogoDelController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Config,
    parent: 'config_logo',
    path: '/logo/del',
    name: 'config_logo_del',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    $logo = $config_service->get_str(
      config_id: 'system.logo',
      schema: $pp->schema_o(),
    );

    if (!$logo)
    {
      throw new ConflictHttpException('No logo is configured for this system.');
    }

    $form = $this->createForm(DelType::class);
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $changed = $config_service->set_str(
        config_id: 'system.logo',
        value: '',
        route: $pp->route(),
        user_id: $su->id() ?: null,
        schema: $pp->schema_o(),
      );

      if ($changed)
      {
        $this->add_flash_success(
          key: 'config_logo_del_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'config_logo_del_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'config_logo', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('config/config_logo_del.html.twig', [
      'form'          => $form->createView(),
    ]);
  }
}
