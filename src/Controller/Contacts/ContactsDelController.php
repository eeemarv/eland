<?php declare(strict_types=1);

namespace App\Controller\Contacts;

use App\Command\Contacts\ContactsCommand;
use App\Controller\BaseController;
use App\Form\Type\Contacts\ContactsDelType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use App\Repository\ContactRepository;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\UsersSubModule;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use App\Service\UserCacheService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class ContactsDelController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Contacts,
    parent: 'contacts',
    is_self: false,
    path: '/contacts/{id}/del',
    name: 'contacts_del_admin',
    methods: ['GET', 'POST'],
  )]

  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Contacts,
    parent: 'contacts',
    is_self: false,
    path: '/users/{user_id}/contacts/{contact_id}/del',
    name: 'users_contacts_del_admin',
    methods: ['GET', 'POST'],
    requirements: [
      'user_id'       => '%assert.id%',
      'contact_id'    => '%assert.id%',
    ],
  )]

  #[SchemaRoute(
    access_level: AccessLevel::User,
    module: UsersSubModule::Contacts,
    parent: 'contacts',
    is_self: true,
    path: '/users/contacts/{contact_id}/del',
    name: 'users_contacts_del',
    methods: ['GET', 'POST'],
    requirements: [
      'contact_id'    => '%assert.id%',
    ],
  )]

  public function __invoke(
    Request $request,
    bool $_is_self,
    ContactRepository $contact_repository,
    UserCacheService $user_cache_service,
    PageParamsService $pp,
    SessionUserService $su,
    int|null $user_id = null,
    int|null $contact_id = null,
    int|null $id = null,    
  ):Response
  {
    $redirect_contacts = $pp->route() === 'contacts_del_admin';

    $id = $contact_id ?? $id;

    $contact = $contact_repository->get(
      id: $id,
      schema: $pp->schema_o(),
    );

    $contact_type = $contact_repository->get_contact_type(
      id: $contact['id_type_contact'],
      schema: $pp->schema_o(),
    );

    if ($_is_self)
    {
      $user_id = $su->id();
    }
    else if ($redirect_contacts)
    {
      $user_id = $contact['user_id'];
    }

    if (!$user_id)
    {
      throw new BadRequestHttpException('No user_id');
    }

    if ($user_id !== $contact['user_id'])
    {
      throw new BadRequestHttpException(
        'Contact ' . $id . ' does not belong to user ' . $user_id);
    }

    $command = new ContactsCommand();
    $command->id = $id;
    $command->user_id = $contact['user_id'];
    $command->contact_type_id = $contact_type['name'];
    $command->value = $contact['value'];
    $command->comments = $contact['comments'];
    $command->access = $contact['access'];

    $form_options = [
      'contact_type_abbrev'   => $contact_type['abbrev'],
      'validation_groups'     => ['del'],
    ];

    $form = $this->createForm(ContactsDelType::class, $command, $form_options);
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $contact_repository->del(
        id: $id,
        schema: $pp->schema_o(),
      );

      $this->add_flash_success(
        key: 'contacts_del_success',
        name: $contact['value'],
      );

      if ($redirect_contacts)
      {
        return $this->redirectToRoute(
          route: 'contacts', 
          parameters: $pp->ary(),
        );
      }

      return $this->redirectToRoute(
        route: 'users_show', 
        parameters: [
          ...$pp->ary(),
          'id' => $user_id,
        ],
      );
    }

    if ($contact_type['abbrev'] === 'mail'
      && $user_cache_service->is_active_user($user_id, $pp->schema()))
    {
      $mail_count = $contact_repository->get_mail_count_for_user(
        user_id: $user_id,
        schema: $pp->schema_o(),
      );

      if ($mail_count === 1)
      {
        if ($pp->is_admin())
        {
          $this->addFlash('warning',
            'Waarschuwing: dit is het enige E-mail adres
            van een actieve gebruiker');
        }
        else
        {
          $this->addFlash('warning',
            'Waarschuwing: dit is je enige E-mail adres.');
        }
      }
    }

    return $this->render('contacts/contacts_del.html.twig', [
      'form'              => $form->createView(),
      'contact'           => $contact,
      'contact_type'      => $contact_type,
      'is_self'           => $_is_self,
      'user_id'           => $user_id,
      'redirect_contacts' => $redirect_contacts,
    ]);
  }
}
