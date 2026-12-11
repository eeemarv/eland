<?php declare(strict_types=1);

namespace App\Controller\Docs;

use App\Command\Docs\DocsCommand;
use App\Controller\BaseController;
use App\Form\Type\Docs\DocsDelType;
use App\Repository\DocRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\PageParamsService;
use App\Service\S3Service;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class DocsDelController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Docs,
    parent: 'docs',
    path: '/docs/{id}/del',
    name: 'docs_del',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    DocRepository $doc_repository,
    S3Service $s3_service,
    PageParamsService $pp,
    string $env_s3_url,
  ): Response {

    $command = new DocsCommand();

    $doc = $doc_repository->get(
      id: $id,
      schema: $pp->schema_o(),
    );

    if ($doc === false) {
      throw $this->createNotFoundException(
        'Document with id ' . $id . ' not found'
      );
    }

    $command->file_location = $env_s3_url . $doc['filename'];
    $command->original_filename = $doc['original_filename'];
    $command->name = $doc['name'];
    $command->access = $doc['access'];

    if (isset($doc['map_id'])) {
      $doc_map = $doc_repository->get_map(
        map_id: $doc['map_id'],
        schema: $pp->schema_o(),
      );

      if ($doc_map === false) {
        throw $this->createNotFoundException(
          'Document with id ' . $doc['map_id'] . ' not found'
        );
      }

      $command->map_name = $doc_map['name'];
    }

    $form = $this->createForm(
      type: DocsDelType::class,
      data: $command,
    );
    $form->handleRequest($request);

    if (
      $form->isSubmitted()
      && $form->isValid()
    ) 
    {
      $doc_repository->del(
        id: $id,
        schema: $pp->schema_o(),
      );

      $s3_service->del($doc['filename']);

      $name = $doc['name'] ?? $doc['original_filename'];

      $this->add_flash_success(
        key: 'docs_del_success',
        name: $name,
      );

      if (isset($doc['map_id'])) 
      {
        $map_doc_count = $doc_repository->get_count_for_map_id(
          map_id: $doc['map_id'],
          schema: $pp->schema_o(),
        );

        if ($map_doc_count === 0 && isset($doc_map)) 
        {
          $doc_repository->del_map(
            map_id: $doc['map_id'],
            schema: $pp->schema_o(),
          );
          unset($doc['map_id']);

          $this->add_flash_success(
            key: 'docs_map_del_success',
            name: $doc_map['name'],
          );
        }
      }

      if (!isset($doc['map_id'])) {
        return $this->redirectToRoute(
          route: 'docs', 
          parameters: $pp->ary(),
        );
      }

      return $this->redirectToRoute(
        route: 'docs_map', 
        parameters: [
          ...$pp->ary(),
          'id' => $doc['map_id'],
        ],
      );
    }

    return $this->render('docs/docs_del.html.twig', [
      'form' => $form->createView(),
      'doc' => $doc,
    ]);
  }
}
