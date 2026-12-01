<?php declare(strict_types=1);

namespace App\Controller\Users;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Command\Users\UsersColsCommand;
use App\Form\Handler\UsersBulk\UsersBulkAccountLeavingFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkActiveFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkAdminCommentsFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkCommentsFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkEmailFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkFullNameAccessFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkMaxLimitFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkMinLimitFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkTagsAddFormHandler;
use App\Form\Handler\UsersBulk\UsersBulkTagsDelFormHandler;
use App\Form\Type\Filter\QTextSearchFilterType;
use App\Form\Type\Users\UsersColsType;
use App\Repository\AccountRepository;
use App\Repository\ContactRepository;
use App\Repository\LoginRepository;
use App\Repository\MessageRepository;
use App\Repository\MollieRepository;
use App\Repository\TagRepository;
use App\Repository\TransactionRepository;
use App\Repository\UserRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\ConfigService;
use App\Service\ItemAccessService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\Form\Form;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsController]
class UsersController extends AbstractController
{
  #[SchemaRoute(
    access_level: AccessLevel::Guest,
    module: AppModule::Users,
    parent: 'home',
    path: '/users/{view}/{status}',
    name: 'users',
    methods: ['GET', 'POST'],
    priority: 20,
    requirements: [
      'status'  => '%assert.account.status2%',
      'view'    => 'list|tiles|map',
    ],
    defaults: [
      'status'  => 'active',
      'view'    => 'list',
    ],
  )]

  public function __invoke(
    Request $request,
    string $status,
    string $view,
    AccountRepository $account_repository,
    UserRepository $user_repository,
    ContactRepository $contact_repository,
    MollieRepository $mollie_repository,
    TagRepository $tag_repository,
    MessageRepository $message_repository,
    TransactionRepository $transaction_repository,
    LoginRepository $login_repository,
    ConfigService $config_service,
    ItemAccessService $item_access_service,
    PageParamsService $pp,
    SessionUserService $su,
    UrlGeneratorInterface $url_generator,
    UsersBulkCommentsFormHandler $comments_form_handler,
    UsersBulkAdminCommentsFormHandler $admin_comments_form_handler,
    UsersBulkTagsAddFormHandler $tags_add_form_handler,
    UsersBulkTagsDelFormHandler $tags_del_form_handler,
    UsersBulkFullNameAccessFormHandler $full_name_access_form_handler,
    UsersBulkMinLimitFormHandler $min_limit_form_handler,
    UsersBulkMaxLimitFormHandler $max_limit_form_handler,
    UsersBulkActiveFormHandler $active_form_handler,
    UsersBulkAccountLeavingFormHandler $account_leaving_form_handler,
    UsersBulkEmailFormHandler $email_form_handler,
  ):Response
  {
    $is_list = $view === 'list';
    $is_map = $view === 'map';
    $is_tiles = $view === 'tiles';
    $session = $request->getSession();

    if ($is_map 
      && !$config_service->get_bool(
        config_id: 'users.view.map.enabled',
        schema: $pp->schema_o()
      )
    )
    {
      return $this->redirectToRoute(
        route: 'users', 
        parameters: [
          ...$pp->ary(),
          'view'  => 'list',
          'status'  => $status,
        ],
      );
    }

    if ($is_tiles 
      && !$config_service->get_bool(
        config_id: 'users.view.tiles.enabled',
        schema: $pp->schema_o()
      )
    )
    {
      return $this->redirectToRoute(
        route: 'users', 
        parameters: [
          ...$pp->ary(),
          'view'  => 'list',
          'status'  => $status,
        ],
      );
    }

    if (
      !$pp->is_admin() 
      && !in_array($status, ['active', 'new', 'leaving', 'intersystem'])
    )
    {
      return $this->redirectToRoute(
        route: 'users', 
        parameters: [
          ...$pp->ary(),
          'status'  => 'active',
          'view'  => $view,
        ],
      );
    }

    if (!$request->isMethod('GET') && !$pp->is_admin())
    {
      throw new BadRequestHttpException(
        'POST not allowed'
      );
    }

    $session->set(
      name: $pp->schema() . ':' . $pp->role_short() . ':users_view',
      value: $view,
    );

    $full_name_enabled = $config_service->get_bool(
      config_id: 'users.fields.full_name.enabled',
      schema: $pp->schema_o(),
    );
    $postcode_enabled = $config_service->get_bool(
      config_id: 'users.fields.postcode.enabled',
      schema: $pp->schema_o(),
    );
    $birthdate_enabled = $config_service->get_bool(
      config_id: 'users.fields.birthdate.enabled',
      schema: $pp->schema_o(),
    );
    $hobbies_enabled = $config_service->get_bool(
      config_id: 'users.fields.hobbies.enabled',
      schema: $pp->schema_o(),
    );
    $comments_enabled = $config_service->get_bool(
      config_id: 'users.fields.comments.enabled',
      schema: $pp->schema_o(),
    );
    $admin_comments_enabled = $config_service->get_bool(
      config_id: 'users.fields.admin_comments.enabled',
      schema: $pp->schema_o(),
    );
    $periodic_mail_enabled = $config_service->get_bool(
      config_id: 'periodic_mail.enabled',
      schema: $pp->schema_o(),
    );
    $tags_enabled = $config_service->get_bool(
      config_id: 'users.tags.enabled',
      schema: $pp->schema_o(),
    );

    $mollie_enabled = $config_service->get_bool(
      config_id: 'mollie.enabled',
      schema: $pp->schema_o(),
    );
    $messages_enabled = $config_service->get_bool(
      config_id: 'messages.enabled',
      schema: $pp->schema_o(),
    );
    $transactions_enabled = $config_service->get_bool(
      config_id: 'transactions.enabled',
      schema: $pp->schema_o(),
    );
    $limits_enabled = $config_service->get_bool(
      config_id: 'accounts.limits.enabled',
      schema: $pp->schema_o(),
    );

    /** 
     * Map 
     * */

    if ($is_map)
    {
      $map_markers = [];

      $users_adr_ary = $user_repository->get_all_active_with_addresses(
        current_user_id: $su->id(),
        current_user_schema: $su->schema_o(),
        schema: $pp->schema_o(),
      );

      $users = [];
      $no_address_ary = [];
      $not_geocoded_ary = [];
      $hidden_ary = [];

      foreach ($users_adr_ary as $user_id => $u_ary)
      {
        $username = $u_ary[0]['code'] ?? '***';
        $username .= ' ';
        $username .= $u_ary[0]['name'] ?? '***';

        $users[$user_id] = [
          ...$u_ary,
          'username'  => $username,
        ];

        foreach ($u_ary as $u)
        {
          if (!isset($u['address']))
          {
            $no_address_ary[] = $user_id;
            continue;
          }

          if (!$item_access_service->is_visible($u['access']))
          {
            if (!isset($hidden_ary[$user_id]))
            {
              $hidden_ary[$user_id] = 0;
            }
            $hidden_ary[$user_id]++;
            continue;
          }

          if (!isset($u['latitude']) || !isset($u['longitude']))
          {
            if (!isset($not_geocoded_ary[$user_id]))
            {
              $not_geocoded_ary[$user_id] = 0;
            }
            $not_geocoded_ary[$user_id]++;
            continue;
          }

          $map_markers[] = [
            'lat' => $u['latitude'],
            'lng' => $u['longitude'],
            'distance'  => $u['distance'],
            'address'  => $u['address'],
            'username'  => $username,
            'url'  => $url_generator->generate(
              'users_show', [
                ...$pp->ary(),
                'id'  => $user_id,
              ],
              UrlGeneratorInterface::ABSOLUTE_URL),
          ];
        }
      }

      return $this->render('users/users_map.html.twig', [
        'no_address_ary'  => $no_address_ary,
        'hidden_ary'      => $hidden_ary,
        'not_geocoded_ary'  => $not_geocoded_ary,
        'users'     => $users,
        'no_address_count'  => count($no_address_ary),
        'hidden_count'      => array_sum($hidden_ary),
        'not_geocoded_count'=> array_sum($not_geocoded_ary),
        'map_markers'  => $map_markers,
      ]);
    }

    /**
     * End Map
     */

    $filter_form = $this->createForm(QTextSearchFilterType::class);
    $filter_form->handleRequest($request);

    /**
     * Begin bulk POST for admin in list view
     */

    if ($pp->is_admin() && $is_list)
    {
      $redirect = $this->redirectToRoute(
        route: 'users',
        parameters: [
          ...$pp->ary(),
          'view'  => $view,
          'status'  => $status, 
        ],
      );    

      if ($email_form_handler->handle($request))
      {
        return $redirect;        
      }

      if ($full_name_enabled
        && $full_name_access_form_handler->handle($request)
      )
      {
        return $redirect;
      }

      if ($comments_enabled
        && $comments_form_handler->handle($request)
      )
      {
        return $redirect;        
      }

      if ($admin_comments_enabled
        && $admin_comments_form_handler->handle($request)
      )
      {
        return $redirect;        
      }

      if ($transactions_enabled
        && $limits_enabled
      )
      {
        if ($min_limit_form_handler->handle($request))
        {
          return $redirect;   
        }

        if ($max_limit_form_handler->handle($request))
        {
          return $redirect;   
        }
      }

      if ($active_form_handler->handle($request))
      {
        return $redirect;           
      }

      if ($transactions_enabled
        && in_array($status, ['active', 'new', 'leaving', 'all'])
      )
      {
        if ($account_leaving_form_handler->handle($request))
        {
          return $redirect;           
        }
      }
      
      if ($tags_enabled)
      {
        if ($tags_add_form_handler->handle($request))
        {
          return $redirect;        
        }

        if ($tags_del_form_handler->handle($request))
        {
          return $redirect;        
        }      
      }      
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

    /**
     * End bulk POST
     */

    /**
     * Columns select form
     */
    $cols_session_key = 'users_list.cols.' . $pp->role();
    $cols_session_ary = $session->get($cols_session_key, []);

    $cols_session_checked_ary = array_filter($cols_session_ary, fn($v) => $v === true);

    if (empty($cols_session_checked_ary))
    {
      $cols_session_ary['code'] = true;
      $cols_session_ary['name'] = true;
      $cols_session_ary['postcode'] = true;
      $cols_session_ary['balance'] = true;
    }

    if (!isset($cols_session_ary['transactions_days'])){
      $cols_session_ary['transactions_days'] = 365;
    }

    $contact_types = $contact_repository->get_all_contact_types(
      schema: $pp->schema_o(),
    );
    $ct_abbrev_key_ary = [];
    foreach ($contact_types as $ct)
    {
      $ct_abbrev_key_ary[$ct['abbrev']] = true;
    }

    $cols_command = new UsersColsCommand();
    $cols_command->populate_from_array($cols_session_ary);

    $cols_form = $this->createForm(
      type: UsersColsType::class,
      data: $cols_command,
      options: [
        'contact_types' => $contact_types,
      ]
    );
    $cols_form->handleRequest($request);

    if ($cols_form->isSubmitted()
      && $cols_form->isValid())
    {
      $cols_s_ary = [];
      /** @var Form $cols_form */
      $submit_btn_name = $cols_form->getClickedButton()->getName();
      if ($submit_btn_name === 'submit')
      {
        $cols_command = $cols_form->getData();
        $cols_s_ary = $cols_command->get_clean_array();
        $session->set($cols_session_key, $cols_s_ary);
      }
      else if ($submit_btn_name === 'reset')
      {
        // recreate command and form.
        $cols_command = new UsersColsCommand();
        $cols_command->code = true;
        $cols_command->name = true;
        $cols_command->postcode = true;
        $cols_command->balance = true;
        $cols_command->transactions_days = 365;
        $cols_form = $this->createForm(
          type: UsersColsType::class,
          data: $cols_command,
          options: [
            'contact_types' => $contact_types,
          ]
        );
        $cols_s_ary = $cols_command->get_clean_array();
        $session->set($cols_session_key, $cols_s_ary);
      }
    }

    /* begin remove columns disabled by configuration */

    if (!$full_name_enabled)
    {
      $cols_command->full_name = false;
      $cols_command->full_name_access = false;
    }

    if (!$postcode_enabled)
    {
      $cols_command->postcode = false;
    }

    if (!$comments_enabled)
    {
      $cols_command->comments = false;
    }

    if (!$hobbies_enabled)
    {
      $cols_command->hobbies = false;
    }

    if (!$birthdate_enabled)
    {
      $cols_command->birthdate = false;
    }

    if (!$admin_comments_enabled)
    {
      $cols_command->admin_comments = false;
    }

    if (!$periodic_mail_enabled)
    {
      $cols_command->periodic_overview = false;
    }

    if ($pp->is_guest())
    {
      $cols_command->distance = false;
    }

    if (!$tags_enabled || !$pp->is_admin())
    {
      $cols_command->tags = false;
    }

    if (!$mollie_enabled)
    {
      $cols_command->mollie = false;
    }

    if (!$transactions_enabled)
    {
      $cols_command->balance = false;
      $cols_command->balance_on_date = false;
      $cols_command->min_limit = false;
      $cols_command->max_limit = false;
      $cols_command->transactions_in = false;
      $cols_command->transactions_out = false;
      $cols_command->transactions_total = false;
      $cols_command->amount_in = false;
      $cols_command->amount_out = false;
      $cols_command->amount_total = false;
    }

    if (!$limits_enabled)
    {
      $cols_command->min_limit = false;
      $cols_command->max_limit = false;
    }

    if (!$messages_enabled)
    {
      $cols_command->wants = false;
      $cols_command->offers = false;
      $cols_command->offers_and_wants = false;
    }

    $checked_contacts_ary = $cols_command->contacts ?? [];

    foreach($checked_contacts_ary as $abbrev_key => $ch)
    {
      if (!isset($ct_abbrev_key_ary[$abbrev_key]))
      {
        unset($cols_command->contacts[$abbrev_key]);
      }
    }

    if (!$pp->is_admin())
    {
      $cols_command->admin_comments = false;
      $cols_command->created_at = false;
      $cols_command->activated_at = false;
      $cols_command->last_edit_at = false;
      $cols_command->last_login_at = false;
      $cols_command->periodic_overview = false;
      $cols_command->mollie = false;
    }

    /**
     * end remove columns disabled by configuration
     */

    /**
     * End columns form
     */

    /**
     * Fetch data
     */

    $users = $user_repository->get_all_by_status(
      status: $status,
      schema: $pp->schema_o(),
    );

    $user_ids = array_keys($users);

    /** @var UsersColsCommand $cols_command */
    if (isset($cols_command->balance_on_date)
      && $cols_command->balance_on_date)
    {
      if (isset($cols_command->balance_date)
        && $cols_command->balance_date !== '')
      {
        $datetime = new \DateTimeImmutable($cols_command->balance_date, new \DateTimeZone('UTC'));

        $balance_on_date_ary = $account_repository->get_balance_ary_on_date(
          datetime: $datetime,
          schema: $pp->schema_o(),
        );
      }
    }

    if (isset($cols_command->last_login_at)
      && $cols_command->last_login_at)
    {
      $last_login_ary = $login_repository->get_last_login_ary(
        schema: $pp->schema_o(),
      );
    }

    if (isset($cols_command->tags)
      && $cols_command->tags
      && $pp->is_admin()
    )
    {
      $tags_ary = $tag_repository->get_all_active_for_users(
        user_ids: $user_ids,
        schema: $pp->schema_o(),
      );
    }

    if ((isset($cols_command->contacts)
      && $cols_command->contacts)
      || (isset($cols_command->distance)
      && $cols_command->distance))
    {
      $contacts_ary = $user_repository->get_contacts_ary(
        current_user_id: $su->id(),
        current_user_schema: $su->schema_o(),
        schema: $pp->schema_o(),
      );

      if (isset($cols_command->distance) 
        && $cols_command->distance)
      {
        $distance_ary = [];
        foreach ($contacts_ary as $uid => $c_ary)
        {
          foreach ($c_ary as $c_abbrev => $adr_ary)
          {
            if ($c_abbrev !== 'adr')
            {
              continue;
            }
            foreach ($adr_ary as $adr)
            {
              if (!isset($adr['distance']))
              {
                continue;
              }
              if (!$item_access_service->is_visible($adr['access']))
              {
                $distance_ary[$uid] = 'hidden';
                continue;
              }
              // distance in meters to last edited address of each user
              $distance_ary[$uid] = (int) $adr['distance'];
            }
          }
        }
      }
    }

    if (isset($cols_command->mollie)
      && $cols_command->mollie
      && $pp->is_admin())
    {
      $mollie_ary = $mollie_repository->get_last_status_ary(
        schema: $pp->schema_o(),
      );
    }

    if ((isset($cols_command->offers) && $cols_command->offers)
      || (isset($cols_command->wants) && $cols_command->wants)
      || (isset($cols_command->offers_and_wants) && $cols_command->offers_and_wants)
    )
    {
      $messages_ary = $message_repository->get_counts_for_each_user(
        schema: $pp->schema_o(),
      );
    }

    if ((isset($cols_command->transactions_days) && $cols_command->transactions_days)
      && ((isset($cols_command->transactions_in) && $cols_command->transactions_in)
        || (isset($cols_command->transactions_out) && $cols_command->transactions_out)
        || (isset($cols_command->transactions_total) && $cols_command->transactions_total)
        || (isset($cols_command->amount_in) && $cols_command->amount_in)
        || (isset($cols_command->amount_out) && $cols_command->amount_out)
        || (isset($cols_command->amount_total) && $cols_command->amount_total)
      )
    )
    {
      $since_unix = time() - ($cols_command->transactions_days * 86400);
      $since = \DateTimeImmutable::createFromFormat('U', (string) $since_unix);
      $transactions_from_date = $since->format('Y-m-d H:i:s');
      $transactions_ary = $transaction_repository->get_activity_for_each_user(
        since: $since,
        exclude_account_id: $cols_command->transactions_exclude_code,
        schema: $pp->schema_o(),
      );
    }

    return $this->render('users/users_' . $view . '.html.twig', [
      'sel'               => $sel,
      'users'             => $users,
      'cols'              => $cols_command,
      'balance_on_date_ary' => $balance_on_date_ary ?? [],
      'last_login_ary'    => $last_login_ary ?? [],
      'contacts_ary'      => $contacts_ary ?? [],
      'distance_ary'      => $distance_ary ?? [],
      'ref_geo'           => $ref_geo ?? null,
      'mollie_ary'        => $mollie_ary ?? [],
      'tags_ary'          => $tags_ary ?? [],
      'messages_ary'      => $messages_ary ?? [],
      'transactions_ary'         => $transactions_ary ?? [],
      'transactions_from_date'  => $transactions_from_date ?? null,
      'filter_form'       => $filter_form->createView(),
      'row_count'         => count($users),
      'bulk_email_form'   => $email_form_handler->get_view(),
      'bulk_full_name_access_form' => $full_name_access_form_handler->get_view(),
      'bulk_admin_comments_form' => $admin_comments_form_handler->get_view(),
      'bulk_min_limit_form'     => $min_limit_form_handler->get_view(),
      'bulk_max_limit_form'     => $max_limit_form_handler->get_view(),
      'bulk_active_form'     => $active_form_handler->get_view(),
      'bulk_leaving_form'     => $account_leaving_form_handler->get_view(),
      'bulk_comments_form'     => $comments_form_handler->get_view(),
      'bulk_tags_add_form'     => $tags_add_form_handler->get_view(),
      'bulk_tags_del_form'     => $tags_del_form_handler->get_view(),
      'cols_form'   => $cols_form->createView(),
    ]);
  }
}
