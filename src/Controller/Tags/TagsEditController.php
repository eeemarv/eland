<?php declare(strict_types=1);

namespace App\Controller\Tags;

use App\Command\Tags\TagsDefCommand;
use App\Controller\BaseController;
use App\Form\Type\Tags\TagsDefType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\TagRepository;
use App\Routing\AccessLevel;
use App\Routing\SchemaRoute;
use App\Routing\UsersSubModule;
use App\Service\ConfigService;
use App\Service\PageParamsService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class TagsEditController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: UsersSubModule::Tags,
    parent: 'users_tags',
    path: '/users/tags/{id}/edit',
    name: 'users_tags_edit',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    string $_module,
    ConfigService $config_service,
    TagRepository $tag_repository,
    PageParamsService $pp,
  ):Response
  {

    $tag = $tag_repository->get(
      id: $id,
      tag_type: $_module,
      schema: $pp->schema_o(),
    );

    if ($tag === false)
    {
      throw $this->createNotFoundException(
        'Tag with id ' . $id . ' not found'
      );
    }

    $command = new TagsDefCommand();
    $command->id = $id;
    $command->tag_type = $_module;
    $command->txt = $tag['txt'];
    $command->txt_color = $tag['txt_color'];
    $command->bg_color = $tag['bg_color'];
    $command->description = $tag['description'];
    $org_command = clone $command;

    $form = $this->createForm(
      type: TagsDefType::class,
      data: $command,
      options: [
        'tag_type'  => $_module,
        'ignore_txt'  => $tag['txt'],
      ],
    );
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $txt = $command->txt;
      $txt_color = $command->txt_color;
      $bg_color = $command->bg_color;
      $description = $command->description;
    
      $tag = $this->renderView('component/tag.html.twig', [
        'tag' => $command,
      ]);

      if ($org_command == $command)
      {
        $this->add_flash_warning(
          key: 'tags_edit_warning',
          is_raw: true,
          params: [
            'tag' => $tag,
          ],
        );
      } 
      else
      {
        $tag_repository->update(
          id: $id,
          tag_type: $_module,
          txt: $txt,
          txt_color: $txt_color,
          bg_color: $bg_color,
          description: $description,
          schema: $pp->schema_o(),
        );

        $this->add_flash_success(
          key: 'tags_edit_success',
          is_raw: true,
          params: [
            'tag' => $tag,
          ],
        );
      } 

      return $this->redirectToRoute(
        route: $_module . '_tags', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('tags/tags_edit.html.twig', [
      'form'      => $form->createView(),
      'tag_type'  => $_module,
    ]);
  }
}
