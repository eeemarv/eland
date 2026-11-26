<?php declare(strict_types=1);

namespace App\Controller\Transactions;

use App\Command\Transactions\TransactionsEditServiceStuffCommand;
use App\Form\Type\Transactions\TransactionsEditServiceStuffType;
use App\Repository\TransactionLogRepository;
use App\Repository\TransactionRepository;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\TransactionsSubModule;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class TransactionsEditServiceStuffController extends AbstractController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: TransactionsSubModule::ServiceStuff,
    parent: 'transactions_show',
    path: '/transactions/{id}/edit-service-stuff',
    name: 'transactions_edit_service_stuff',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    TransactionRepository $transaction_repository,
    TransactionLogRepository $transaction_log_repository,
    PageParamsService $pp,
    SessionUserService $su,
  ): Response 
  {

    $transaction = $transaction_repository->get_with_prev_next(
      id: $id,
      schema: $pp->schema_o(),
    );

    $description = $transaction['description'];
    $from_account_id = $transaction['id_from'];
    $to_account_id = $transaction['id_to'];
    $service_stuff = $transaction['service_stuff'];
    $amount = $transaction['amount'];

    $command = new TransactionsEditServiceStuffCommand();
    $command->description = $description;
    $command->from_account_id = $from_account_id;
    $command->to_account_id = $to_account_id;
    $command->service_stuff = $service_stuff ?? 'null_service_stuff';
    $command->amount = $amount;
    $old_service_stuff = $service_stuff;

    $form = $this->createForm(
      type: TransactionsEditServiceStuffType::class,
      data: $command,
      options: [
        'log_comment_enabled' => true,
      ],
    );
    $form->handleRequest($request);

    if (
      $form->isSubmitted()
      && $form->isValid()
    )
    {
      $service_stuff = $command->service_stuff;
    
      $new_service_stuff = $service_stuff === 'null_service_stuff' ? null : $service_stuff;
      if ($old_service_stuff === $new_service_stuff)
      {
         $this->addFlash(
          type: 'warning',
          message: [
            'key' => 'flash.no_change',
          ]
        );

        return $this->redirectToRoute(
          route: 'transactions_show', 
          parameters: [
          ...$pp->ary(),
          'id'  => $id,
          ],
        );
      }

      $log_comment = $form->get('log_comment')->getData();

      $transaction_repository->update_service_stuff(
        id: $id,
        service_stuff: $new_service_stuff,
        schema: $pp->schema_o(),
      );

      $transaction_log_repository->insert(
        transaction_id: $id,
        new_data: ['service_stuff' => $new_service_stuff],
        comment: $log_comment,
        created_by: $su->id() ?: null,
        route: $pp->route(),
        schema: $pp->schema_o(),
        old_data: ['service_stuff' => $old_service_stuff],
      );

      $this->addFlash(
        type: 'success',
        message: [
          'key' => 'transactions_edit_service_stuff.flash.success',
          'params' => [
            'old_service_stuff' => $old_service_stuff,
            'new_service_stuff' => $new_service_stuff,
          ],
        ],
      );

      return $this->redirectToRoute(
        route: 'transactions_show',
        parameters: [
          'id'  => $id,
          ...$pp->ary(),
        ],
      );
    }

    return $this->render('transactions/transactions_edit_service_stuff.html.twig', [
      'form' => $form->createView(),
      'id'  => $id,
      'transaction' => $transaction,
      'prev_id' => $transaction['prev_id'],
      'next_id' => $transaction['next_id'],
    ]);
  }
}
