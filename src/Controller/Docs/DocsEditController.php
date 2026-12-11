<?php declare(strict_types=1);

namespace App\Controller\Docs;

use App\Command\Docs\DocsCommand;
use App\Controller\BaseController;
use App\Form\Type\Docs\DocsEditType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\DocRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class DocsEditController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Docs,
    parent: 'docs',
    path: '/docs/{id}/edit',
    name: 'docs_edit',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    DocRepository $doc_repository,
    PageParamsService $pp,
    SessionUserService $su,
    string $env_s3_url,
  ):Response
  {

    $command = new DocsCommand();

    $doc = $doc_repository->get(
      id: $id,
      schema: $pp->schema_o(),
    );

    if ($doc === false)
    {
      throw $this->createNotFoundException(
        'Document with id ' . $id . ' not found'
      );
    }

    $command->file_location = $env_s3_url . $doc['filename'];
    $command->original_filename = $doc['original_filename'];
    $command->name = $doc['name'];
    $command->access = $doc['access'];

    if (isset($doc['map_id']))
    {
      $doc_map = $doc_repository->get_map(
        map_id: $doc['map_id'],
        schema: $pp->schema_o(),
      );

      if ($doc_map === false)
      {
        throw $this->createNotFoundException(
          'Document with id ' . $doc['map_id'] . ' not found'
        );
      }

      $command->map_name = $doc_map['name'];
    }

    $org_command = clone $command;

    $form_options = ['validation_groups' => ['edit']];

    $form = $this->createForm(
      type: DocsEditType::class,
      data: $command, 
      options: $form_options,
    );
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $name = $command->name ?? null;
      $map_name = $command->map_name;
      $access = $command->access;

      $update = [
        'access'    => $access,
        'name'      => $name,
      ];

      if (isset($doc['map_id']))
      {
        $map_doc_count = $doc_repository->get_count_for_map_id(
          map_id: $doc['map_id'],
          schema: $pp->schema_o(),
        );
      }
      else
      {
        $map_doc_count = 0;
      }

      if (isset($map_name) && strlen($map_name))
      {
        $map_id = $doc_repository->get_map_id_by_name(
          map_name: $map_name,
          schema: $pp->schema_o(),
        );

        if (!$map_id)
        {
          $map_id = $doc_repository->insert_map(
            map_name: $map_name,
            user_id: $su->id(),
            schema: $pp->schema_o(),
          );

          $this->add_flash_success(
            key: 'docs_map_add_success',
            name: $map_name,
          );
        }

        if ($map_doc_count === 1 && $map_id !== $doc['map_id'])
        {
          $delete_map = true;
        }
      }
      else if ($map_doc_count === 1)
      {
        $delete_map = true;
      }

      $update['map_id'] = $map_id ?? null;

      $doc_repository->update_doc(
        update_ary: $update,
        doc_id: $id,
        schema: $pp->schema_o(),
      );

      if (isset($delete_map)
        && $delete_map
        && isset($doc_map['name'])
      )
      {
        $doc_repository->del_map(
          map_id: $doc['map_id'],
          schema: $pp->schema_o(),
        );

        $this->add_flash_success(
          key: 'docs_map_del_success',
          name: $doc_map['name'],
        );
      }

      $doc_name = $name ?? $doc['original_filename'];

      if ($org_command == $command)
      {
        $this->add_flash_warning(
          key: 'docs_edit_warning',
          name: $doc_name,
        );
      }
      else
      {
        $this->add_flash_success(
          key: 'docs_edit_success',
          name: $doc_name,
        );
      }

      if (!isset($update['map_id']))
      {
        return $this->redirectToRoute(
          route: 'docs', 
          parameters: $pp->ary(),
        );
      }

      return $this->redirectToRoute('docs_map', [
        ...$pp->ary(),
        'id' => $update['map_id'],
      ]);
    }

    return $this->render('docs/docs_edit.html.twig', [
      'form'      => $form->createView(),
      'doc'       => $doc,
    ]);
  }
}
