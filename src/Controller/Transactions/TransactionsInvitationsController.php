<?php declare(strict_types=1);

namespace App\Controller\Transactions;

use App\Command\Transactions\TransactionsInvitationsConfigCommand;
use App\Controller\BaseController;
use App\Form\Type\Transactions\TransactionsInvitationsConfigType;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\TransactionsSubModule;
use App\Service\FeaturesService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class TransactionsInvitationsController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::User,
    module: TransactionsSubModule::Invitations,
    parent: 'transactions',
    path: '/transactions/invitations',
    name: 'transactions_invitations',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    FeaturesService $features_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {

    $command = new TransactionsInvitationsConfigCommand();

    $features_service->load_command(
      command: $command,
      schema: $pp->schema_o(),
    );

    $form = $this->createForm(
      type: TransactionsInvitationsConfigType::class,
      data: $command,
    );
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $changed = $features_service->store_command(
        command: $command,
        route: $pp->route(),
        user_id: $su->id() ?: null,
        schema: $pp->schema_o(),
      );

      if ($changed)
      {
        $this->add_flash_success(
          key: 'transactions_invitations_config_success',
        );
      }
      else
      {
        $this->add_flash_warning(
          key: 'transactions_invitations_config_warning',
        );        
      }

      return $this->redirectToRoute(
        route: 'transactions', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('transactions/transactions_invitations_config.html.twig', [
      'content'   => '',
      'form'  => $form->createView(),
    ]);
  }
}
