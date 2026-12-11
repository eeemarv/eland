<?php declare(strict_types=1);

namespace App\Controller\Forum;

use App\Command\Forum\ForumPostCommand;
use App\Controller\BaseController;
use App\Form\Type\Forum\ForumPostType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\ForumRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\ItemAccessService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class ForumEditPostController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::User,
    module: AppModule::Forum,
    parent: 'forum',
    path: '/forum/{id}/edit-post',
    name: 'forum_edit_post',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    ForumRepository $forum_repository,
    ItemAccessService $item_access_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {

    $forum_post = $forum_repository->get_post(
      post_id: $id,
      schema: $pp->schema_o(),
    );

    if ($forum_post === false)
    {
      throw $this->createNotFoundException(
        'Forum post ' . $id . ' not found.'
      );
		}

    $forum_topic = $forum_repository->get_topic(
      topic_id: $forum_post['topic_id'],
      schema: $pp->schema_o(),
    );

		if ($forum_topic === false)
		{
			throw $this->createNotFoundException(
        'Forum topic ' . $forum_post['topic_id'] . ' not found.'
      );
		}

    if (!$item_access_service->is_visible($forum_topic['access']))
    {
      throw $this->createAccessDeniedException(
        'Access denied for forum topic ' . $forum_topic['id']
      );
    }

    if (!($pp->is_admin() || $su->is_owner($forum_post['user_id'])))
    {
      throw $this->createAccessDeniedException(
        'No rights for this action.'
      );
    }

    $first_post_id = $forum_repository->get_first_post(
      topic_id: $forum_topic['id'],
      schema: $pp->schema_o(),
    );

    if ($first_post_id === $id)
    {
      throw $this->createAccessDeniedException(
        'Verkeerde route om eerste post aan te passen'
      );
    }

    $command = new ForumPostCommand();
    $command->content = $forum_post['content'];

    $org_command = clone $command;

    $form_options = [
      'validation_groups' => ['edit'],
    ];

    $form = $this->createForm(
      type: ForumPostType::class,
      data: $command,
      options: $form_options,
    );
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $content = $command->content;

      if ($org_command == $command)
      {
        $this->add_flash_warning(
          key: 'forum_edit_post_warning',
          name: $forum_topic['subject'],
        );      
      }
      else
      {
        $forum_repository->update_post(
          post_id: $id,
          content: $content,
          schema: $pp->schema_o(),
        );

        $this->add_flash_success(
          key: 'forum_edit_post_success',
          name: $forum_topic['subject'],
        );        
      }

      return $this->redirectToRoute(
        route: 'forum_topic', 
        parameters: [
          ...$pp->ary(),
          'id' => $forum_topic['id'],
        ],
      );
    }

    return $this->render('forum/forum_edit_post.html.twig', [
      'form'          => $form->createView(),
      'forum_topic'   => $forum_topic,
      'forum_post'    => $forum_post,
    ]);
  }
}
