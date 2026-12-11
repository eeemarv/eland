<?php declare(strict_types=1);

namespace App\Controller\Docs;

use App\Command\Docs\DocsCommand;
use App\Controller\BaseController;
use App\Form\Type\Docs\DocsAddType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\DocRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\PageParamsService;
use App\Service\S3Service;
use App\Service\SessionUserService;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class DocsAddController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Docs,
    parent: 'docs',
    path: '/docs/add',
    name: 'docs_add',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    DocRepository $doc_repository,
    LoggerInterface $logger,
    S3Service $s3_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {
    $command = new DocsCommand();

    if ($request->query->has('map_id'))
    {
      $map_id = (int) $request->query->get('map_id');
      $doc_map = $doc_repository->get_map(
        map_id: $map_id,
        schema: $pp->schema_o(),
      );

      if ($doc_map === false)
      {
        throw $this->createNotFoundException(
          'Document with id ' . $map_id . ' not found'
        );
      }

      $map_name = $doc_map['name'];
      $command->map_name = $map_name;
    }

    $form_options = ['validation_groups' => ['add']];

    $form = $this->createForm(
      type: DocsAddType::class,
      data: $command,
      options: $form_options,
    );
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $file = $command->file;
      $name = $command->name ?? null;
      $map_name = $command->map_name ?? null;
      $access = $command->access;

      $ext = $file->getClientOriginalExtension();
      $original_filename = $file->getClientOriginalName();
      $tmpfile = $file->getRealPath();

      $doc_id = substr(sha1(random_bytes(16)), 0, 24);
      $filename = $pp->schema() . '_d_' . $doc_id . '.' . $ext;
      $error = $s3_service->doc_upload($filename, $tmpfile);

      if ($error)
      {
        $errors[] = '';
        $logger->error('doc upload fail: ' . $error,
          ['schema' => $pp->schema()]);

        $this->add_flash_error(
          key: 'docs_add_error',
        );

        return $this->redirectToRoute(
          route: 'docs_add', 
          parameters: $pp->ary(),
        );
      }

      $doc = [
        'filename'		    => $filename,
        'original_filename' => $original_filename,
        'access'		    => $access,
        'user_id'		    => $su->id(),
      ];

      if ($name)
      {
        $doc['name'] = $name;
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

        $doc['map_id'] = $map_id;
      }

      $this->add_flash_success(
        key: 'docs_add_success',
        name: $name ?? $original_filename,
      );
  
      $doc_repository->insert_doc(
        doc_ary: $doc,
        schema: $pp->schema_o(),
      );

      if (isset($doc['map_id']))
      {
        return $this->redirectToRoute(
          route: 'docs_map', 
          parameters: [
            ...$pp->ary(),
            'id' => $map_id,
          ],
        );
      }

      return $this->redirectToRoute(
        route: 'docs', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('docs/docs_add.html.twig', [
      'form'  => $form->createView(),
    ]);
  }
}
