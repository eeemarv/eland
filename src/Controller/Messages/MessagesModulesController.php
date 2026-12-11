<?php declare(strict_types=1);

namespace App\Controller\Messages;

use App\Command\Messages\MessagesModulesCommand;
use App\Controller\BaseController;
use App\Form\Type\Messages\MessagesModulesType;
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
class MessagesModulesController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Messages,
    parent: 'messages',
    path: '/messages/modules',
    name: 'messages_modules',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {

    $command = new MessagesModulesCommand();
    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(
      type: MessagesModulesType::class,
      data: $command,
    );

    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $command = $form->getData();
      $changed = $config_service->store_command(
        command: $command,
        route: $pp->route(),
        user_id: $su->id() ?: null,
        schema: $pp->schema_o(),
      );

      if ($changed)
      {
        $this->add_flash_success(
          key: 'messages_modules_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'messages_modules_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'messages_modules', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('messages/messages_modules.html.twig', [
      'form'          => $form->createView(),
    ]);
  }
}
