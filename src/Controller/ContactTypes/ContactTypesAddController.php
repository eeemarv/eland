<?php declare(strict_types=1);

namespace App\Controller\ContactTypes;

use App\Command\ContactTypes\ContactTypesCommand;
use App\Controller\BaseController;
use App\Form\Type\ContactTypes\ContactTypesType;
use App\Repository\ContactRepository;
use App\Routing\AccessLevel;
use App\Routing\ContactsSubModule;
use App\Routing\SchemaRoute;
use App\Service\PageParamsService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class ContactTypesAddController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: ContactsSubModule::ContactTypes,
    parent: 'contact_types',
    path: '/contact-types/add',
    name: 'contact_types_add',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    ContactRepository $contact_repository,
    PageParamsService $pp,
  ):Response
  {
    $command = new ContactTypesCommand();

    $form_options = [
      'validation_groups' => ['add'],
    ];

    $form = $this->createForm(
      type: ContactTypesType::class,
      data: $command,
      options: $form_options,
    );

    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $contact_repository->insert_contact_type(
        abbrev: $command->abbrev,
        name: $command->name,
        schema: $pp->schema_o(),
      );

      $this->add_flash_success(
        key: 'contact_types_add_success',
        name: $command->name,
      );
  
      return $this->redirectToRoute(
        route: 'contact_types', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('contact_types/contact_types_add.html.twig', [
      'form'  => $form->createView(),
    ]);
  }
}
