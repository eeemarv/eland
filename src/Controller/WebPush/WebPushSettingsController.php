<?php declare(strict_types=1);

namespace App\Controller\WebPush;

use App\Command\UsersConfig\UsersConfigLeavingCommand;
use App\Controller\BaseController;
use App\Form\Type\UsersConfig\UsersConfigLeavingType;
use App\Routing\AccessLevel;
use App\Routing\NotificationsSubModule;
use App\Routing\SchemaRoute;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class WebPushSettingsController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::User,
    module: NotificationsSubModule::WebPush,
    parent: 'notifications',
    path: '/webpush-settings',
    name: 'webpush_settings',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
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
          key: 'webpush_settings_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'webpush_settings_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'webpush_settings', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('webpush/webpush_settings.html.twig', [
      'form'=>  $form->createView(),
    ]);
  }
}
