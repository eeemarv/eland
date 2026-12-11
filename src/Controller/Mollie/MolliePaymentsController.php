<?php declare(strict_types=1);

namespace App\Controller\Mollie;

use App\Command\Mollie\MollieFilterCommand;
use App\Controller\BaseController;
use App\Form\Handler\MollieBulk\MollieBulkCancelFormHandler;
use App\Form\Handler\MollieBulk\MollieBulkEmailFormHandler;
use App\Form\Type\Mollie\MollieFilterType;
use App\Repository\MollieRepository;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\UsersSubModule;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class MolliePaymentsController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Mollie,
    parent: 'users',
    path: '/mollie/payments',
    name: 'mollie_payments',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    MollieRepository $mollie_repository,
    ConfigService $config_service,
    PageParamsService $pp,
    MollieBulkCancelFormHandler $cancel_form_handler,
    MollieBulkEmailFormHandler $email_form_handler,
  ):Response
  {

    $no_apikey = false;
    $no_live_apikey = false;
    $mollie_apikey = $config_service->get_str(
      config_id: 'mollie.apikey',
      schema: $pp->schema_o(),
    );

    if (!$mollie_apikey ||
      !(str_starts_with($mollie_apikey, 'test_')
      || str_starts_with($mollie_apikey, 'live_')))
    {
      if ($request->isMethod('GET')){

        $this->add_flash_warning(
          key: 'mollie_no_apikey',
          is_raw: true,
          params: [
            'ao'  => '<a href="' . $this->generateUrl('mollie_config', $pp->ary()) . '">',
            'ac'  => '</a>',            
          ]
        );
      }

      $no_apikey = true;
    }
    else if (!str_starts_with($mollie_apikey, 'live_'))
    {
      if ($request->isMethod('GET')){
        $this->add_flash_warning(
          key: 'mollie_no_live_apikey',
          is_raw: true,
          params: [
            'ao'  => '<a href="' . $this->generateUrl('mollie_config', $pp->ary()) . '">',
            'ac'  => '</a>',
          ]
        );
      }
      $no_live_apikey = true;
    }

    $filter_command = new MollieFilterCommand();

    $filter_form = $this->createForm(
      type: MollieFilterType::class,
      data: $filter_command,
    );

    $filter_form->handleRequest($request);

    $filter_form_error = $filter_form->isSubmitted() && !$filter_form->isValid();

    $pag = $request->query->all('p');
    $sort = $request->query->all('s');

    $pag_params = [
      's'	=> [
        'order_by'	=> $sort['order_by'] ?? 'created_at',
        'asc'		=> $sort['asc'] ?? 0,
      ],
      'p'	=> [
        'start'		=> (int) ($pag['start'] ?? 0),
        'limit'		=> (int) ($pag['limit'] ?? 100),
      ],
    ];

    if ($email_form_handler->handle($request))
    {
      return $this->redirectToRoute(
        route: 'mollie_payments',
        parameters: $pp->ary(),
      );      
    }

    if ($cancel_form_handler->handle($request))
    {
      return $this->redirectToRoute(
        route: 'mollie_payments',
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

    $ret = $mollie_repository->get_filtered_payments(
      description: $filter_command->q ?? null,
      user_id: $filter_command->user ?? null,
      status_ary: $filter_command->status ?? null,
      from_date: $from_date,
      to_date: $to_date,
      start: $pag_params['p']['start'],
      limit: $pag_params['p']['limit'],
      order_by: $pag_params['s']['order_by'],
      asc: $pag_params['s']['asc'] ? true : false,
      schema: $pp->schema_o(),
    );

    $count_ary = $ret['count_ary'];
    $payments = $ret['payments'];

    $filtered = isset($filter_command->q)
      || isset($filter_command->user)
      || (isset($filter_command->status) && $filter_command->status)
      || isset($filter_command->from_date)
      || isset($filter_command->to_date);

    $filter_collapse = !($filtered || $filter_form_error);

    error_log('***** filter command ****');
    error_log(json_encode($filter_command));
    error_log('filtered ' . ($filtered ? 'true' : 'false'));
    error_log('filter_form_error ' . ($filter_form_error ? 'true' : 'false'));
    error_log('filter_collapse ' . ($filter_collapse ? 'true' : 'false'));

    return $this->render('mollie/mollie_payments.html.twig', [
      'sel'               => $sel,
      'row_count'         => $count_ary['rows'],
      'filtered'          => $filtered,
      'filter_collapse'   => $filter_collapse,
      'filter_form'       => $filter_form->createView(),
      'bulk_email_form'   => $email_form_handler->get_view(),
      'bulk_cancel_form'  => $cancel_form_handler->get_view(),
      'count_ary'         => $count_ary,
      'pag_params'        => $pag_params,
      'payments'          => $payments,
      'no_apikey'         => $no_apikey,
      'no_live_apikey'    => $no_live_apikey,
    ]);
  }
}
