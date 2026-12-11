<?php declare(strict_types=1);

namespace App\Controller\Docs;

use App\Command\Docs\DocsMapCommand;
use App\Controller\BaseController;
use App\Form\Type\Docs\DocsMapType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\DocRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\PageParamsService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class DocsMapEditController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Docs,
    parent: 'docs',
    path: '/docs/map/{id}/edit',
    name: 'docs_map_edit',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    DocRepository $doc_repository,
    PageParamsService $pp,
  ):Response
  {

    $doc_map = $doc_repository->get_map(
      map_id: $id,
      schema: $pp->schema_o(),
    );

    if ($doc_map === false)
    {
      throw $this->createNotFoundException(
        'Document with id ' . $id . ' not found'
      );
    }

    $command = new DocsMapCommand();
    $command->id = $id;
    $command->name = $doc_map['name'];

    $org_command = clone $command;

    $form_options = [
      'validation_groups' => ['edit'],
      'ignore_name' => $doc_map['name'],
    ];

    $form = $this->createForm(
      type: DocsMapType::class,
      data: $command,
      options: $form_options,
    );
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      if ($org_command == $command)
      {
        $this->add_flash_warning(
          key: 'docs_map_edit_warning',
          name: $command->name,
        );
      }
      else
      {
        $doc_repository->update_map_name(
          name: $command->name,
          map_id: $id,
          schema: $pp->schema_o(),
        );

        $this->add_flash_success(
          key: 'docs_map_edit_success',
          new_value: $command->name,
          old_value: $org_command->name,
        );
      }

      return $this->redirectToRoute(
        route: 'docs_map', 
        parameters: [
          ...$pp->ary(),
          'id' => $id,
        ],
      );
    }

    return $this->render('docs/docs_map_edit.html.twig', [
      'form'      => $form->createView(),
      'doc_map'   => $doc_map,
    ]);
  }
}
