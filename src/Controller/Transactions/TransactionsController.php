<?php declare(strict_types=1);

namespace App\Controller\Transactions;

use App\Command\Transactions\TransactionsBulkServiceStuffCommand;
use App\Command\Transactions\TransactionsFilterCommand;
use App\Form\Type\Transactions\TransactionsBulkServiceStuffType;
use App\Form\Type\Transactions\TransactionsFilterType;
use App\Repository\TransactionLogRepository;
use App\Repository\TransactionRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[AsController]
class TransactionsController extends AbstractController
{
  #[SchemaRoute(
    access_level: AccessLevel::Guest,
    module: AppModule::Transactions,
    parent: 'home',
    is_self: false,
    path: '/transactions',
    name: 'transactions',
    methods: ['GET', 'POST'],
    priority: 10,
  )]

  #[SchemaRoute(
    access_level: AccessLevel::User,
    module: AppModule::Transactions,
    parent: 'transactions',
    alt_self_route: 'transactions_user',
    alt_self_id: 'user_id',
    is_self: true,
    path: '/transactions/self',
    name: 'transactions_self',
    methods: ['GET', 'POST'],
    priority: 20,
  )]

  #[SchemaRoute(
    access_level: AccessLevel::Guest,
    module: AppModule::Transactions,
    parent: 'transactions',
    is_self: false,
    path: '/transactions/user/{user_id}',
    name: 'transactions_user',
    methods: ['GET', 'POST'],
    requirements: [
      'user_id' => '%assert.id%',
    ]
  )]

  public function __invoke(
    Request $request,
    bool $_is_self,
    TransactionRepository $transaction_repository,
    TransactionLogRepository $transaction_log_repository,
    ConfigService $config_service,
    PageParamsService $pp,
    SessionUserService $su,
    int|null $user_id = null,
  ):Response
  {
    if (!$request->isMethod('GET') && !$pp->is_admin())
    {
      throw new BadRequestHttpException(
        'POST not allowed'
      );
    }

    $service_stuff_enabled = $config_service->get_bool(
      config_id: 'transactions.fields.service_stuff.enabled',
      schema: $pp->schema_o(),
    );

    $filter_command = new TransactionsFilterCommand();

    if ($request->query->has('uid'))
    {
      $uid = (int) $request->query->get('uid');
    }

    if ($_is_self)
    {
      $uid = $su->id();
    }

    if (isset($uid))
    {
      $filter_command->from_account = $uid;
      $filter_command->to_account = $uid;
      $filter_command->account_logic = 'or';
    }

    $filter_form = $this->createForm(
      type: TransactionsFilterType::class,
      data: $filter_command,
    );
    $filter_form->handleRequest($request);

    $pag = $request->query->all('p');
    $sort = $request->query->all('s');

    $pag_start = (int) ($pag['start'] ?? 0);
    $pag_limit = (int) ($pag['limit'] ?? 25);
    $sort_order_by = $sort['order_by'] ?? 'created_at';
    $sort_asc = isset($sort['asc']) && $sort['asc'] ? true : false;

    $pag_params = [
      's'	=> [
        'order_by'	=> $sort_order_by,
        'asc'		=> $sort_asc,
      ],
      'p'	=> [
        'start'		=> $pag_start,
        'limit'		=> $pag_limit,
      ],
    ];

    $bulk_service_stuff_form = null;

    if ($pp->is_admin()
      && $service_stuff_enabled)
    {
      $bulk_service_stuff_command = new TransactionsBulkServiceStuffCommand();
      $bulk_service_stuff_form = $this->createForm(
        type: TransactionsBulkServiceStuffType::class,
        data: $bulk_service_stuff_command,
        options: [
          'log_comment_enabled' => true,
        ]
      );
      $bulk_service_stuff_form->handleRequest($request);
    }

    if (isset($bulk_service_stuff_form)
      && $bulk_service_stuff_form->isSubmitted()
      && $bulk_service_stuff_form->isValid()
    )
    {
      $bulk_service_stuff_command = $bulk_service_stuff_form->getData();
      $selected = $bulk_service_stuff_command->selected;
      $service_stuff = $bulk_service_stuff_command->service_stuff;
      $log_comment = $bulk_service_stuff_form->get('log_comment')->getData();
      $service_stuff = $service_stuff === 'null_service_stuff' ? null : $service_stuff;
      $select_ary = explode(',', $selected);
      $s_transaction_ids = [];
      foreach ($select_ary as $sel_id)
      {
        $s_transaction_ids[] = (int) trim($sel_id);
      }

      $u_transactions = $transaction_repository->get_all_by_ids(
        transaction_ids: $s_transaction_ids,
        schema: $pp->schema_o(),
      );

      $transactions_old_data_ary = [];
      $changed_ary = [];
      $not_changed_ary = [];

      foreach ($u_transactions as $tid => $t)
      {
        if ($t['service_stuff'] === $service_stuff)
        {
          $not_changed_ary[] = $tid;
          continue;
        }
        $transactions_old_data_ary[$tid] = [
          'service_stuff' => $t['service_stuff'],
        ];
        $changed_ary[] = $tid;
      }

      if (count($changed_ary))
      {
        $transaction_repository->set_bulk_service_stuff(
          service_stuff: $service_stuff,
          transaction_ids: $changed_ary,
          schema: $pp->schema_o(),
        );

        $transaction_log_repository->bulk_insert(
          transactions_old_data_ary: $transactions_old_data_ary,
          new_data: ['service_stuff' => $service_stuff],
          comment: $log_comment,
          created_by: $su->id() ?: null,
          route: $pp->route(),
          action: 'edit_service_stuff',
          schema: $pp->schema_o(),
        );

        $this->addFlash(
          type: 'success',
          message: [
            'key' => 'transactions.bulk.service_stuff.flash.success',
            'params'  => [
              'count' => count($changed_ary),
            ],
          ],
        );        
      }

      if (count($not_changed_ary))
      {
        $this->addFlash(
          type: 'warning',
          message: [
            'key' => 'transactions.bulk.service_stuff.flash.warning',
            'params'  => [
              'count' => count($not_changed_ary),
            ],
          ],
        );        
      }

      return $this->redirectToRoute(
        route: 'transactions',
        parameters: $pp->ary(),
      );
    }

    /**
     * restore checkboxes after form error
     */
    $sel = [];

    if ($request->isMethod('POST'))
    {
      $all_posted = $request->request->all();
      foreach ($all_posted as $form_data)
      {
        if (is_array($form_data) && isset($form_data['selected']))
        {
          $sel_ids = array_filter(explode(',', $form_data['selected']));
          $sel = array_fill_keys($sel_ids, true);
          break;
        }
      }
    }

    $from_date = null;
    $to_date = null;

    if (isset($filter_command->from_date))
    {
      $from_date = \DateTimeImmutable::createFromFormat('U', (string) strtotime($filter_command->from_date . ' UTC'));
    }

    if (isset($filter_command->to_date))
    {
      $to_date = \DateTimeImmutable::createFromFormat('U', (string) strtotime($filter_command->to_date . ' UTC'));
    }

    $fetched_data = $transaction_repository->get_filtered_transactions(
      description: $filter_command->q ?? null,
      from_account_id: $filter_command->from_account ?? null,
      to_account_id: $filter_command->to_account ?? null,
      account_logic: $filter_command->account_logic ?? null,
      from_date: $from_date, 
      to_date: $to_date,
      service_stuff_ary: $filter_command->srvc ?? null,
      start: $pag_start,
      limit: $pag_limit,
      order_by: $sort_order_by,
      asc: $sort_asc,
      schema: $pp->schema_o(),
    );

    $filtered = !isset($uid) && (
      isset($filter_command->q)
      || isset($filter_command->from_account)
      || isset($filter_command->to_account)
      || isset($filter_command->from_date)
      || isset($filter_command->to_date)
      || (isset($filter_command->srvc)
        && $filter_command->srvc)
    );

    $filter_collapse = !$filtered;

    $transactions = $fetched_data['transactions'];
    $count_ary = $fetched_data['count_ary'];

    if ($_is_self)
    {
      $guest_fallback = [
        'route' =>  'transactions',
        'params'  => [
          'schema'  => $pp->schema(),
          'role_short'  => 'g',
          'uid' => $su->id(),
        ]  
      ];
    }

    return $this->render('transactions/transactions_list.html.twig', [
      'sel'                   => $sel,
      'filter_form'           => $filter_form->createView(),
      'filtered'              => $filtered,
      'filter_collapse'       => $filter_collapse,
      'row_count'             => $count_ary['row_count'],
      'is_self'               => $_is_self,
      'uid'                   => $uid ?? null,
      'bulk_service_stuff_form' => $bulk_service_stuff_form ?? null,
      'bulk_actions_enabled' => isset($bulk_service_stuff_form),
      'pag_params'            => $pag_params,
      'transactions'          => $transactions,
      'count_ary'             => $count_ary,
      'guest_fallback'        => $guest_fallback ?? null, 
    ]);
  }
}
