<?php declare(strict_types=1);

namespace App\Controller\Transactions;

use App\Command\Transactions\TransactionsModulesCommand;
use App\Controller\BaseController;
use App\Form\Type\Transactions\TransactionsModulesType;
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
class TransactionsModulesController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Transactions,
    parent: 'transactions',
    path: '/transactions/modules',
    name: 'transactions_modules',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    $command = new TransactionsModulesCommand();
    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(
      type: TransactionsModulesType::class,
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
          key: 'transactions_modules_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'transactions_modules_warning',
        );
      }

      return $this->redirectToRoute(
        route: 'transactions_modules', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('transactions/transactions_modules.html.twig', [
      'form'  => $form->createView(),
    ]);
  }
}
