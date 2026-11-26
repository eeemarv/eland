<?php declare(strict_types=1);

namespace App\Controller\Transactions;

use App\Command\Transactions\TransactionsSystemLimitsCommand;
use App\Form\Type\Transactions\TransactionsSystemLimitsType;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\TransactionsSubModule;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class TransactionsSystemLimitsController extends AbstractController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: TransactionsSubModule::Limits,
    parent: 'transactions',
    path: '/transactions/system-limits',
    name: 'transactions_system_limits',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {

    $command = new TransactionsSystemLimitsCommand();
    $config_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(
      type: TransactionsSystemLimitsType::class,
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
        $this->addFlash(
          type: 'success',
          message: [
            'key' => 'transactions_system_limits.flash.change',
          ],
        );
      }
      else
      {
        $this->addFlash(
          type: 'warning',
          message: [
            'key' => 'flash.no_change',
          ],
        );
      }

      return $this->redirectToRoute(
        route: 'transactions_system_limits', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('transactions/transactions_system_limits.html.twig', [
      'form'  => $form->createView(),
    ]);
  }
}
