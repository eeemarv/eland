<?php declare(strict_types=1);

namespace App\Controller\Forum;

use App\Command\Forum\ForumPostCommand;
use App\Controller\BaseController;
use App\Form\Type\Forum\ForumPostType;
use App\Repository\ForumRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\ConfigService;
use App\Service\ItemAccessService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class ForumTopicController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Guest,
    module: AppModule::Forum,
    parent: 'forum',
    path: '/forum/{id}',
    name: 'forum_topic',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    ForumRepository $forum_repository,
    ConfigService $config_service,
    ItemAccessService $item_access_service,
    PageParamsService $pp,
    SessionUserService $su,
  ):Response
  {

    $visible_ary = $item_access_service->get_visible_ary_for_page();

    $topic = $forum_repository->get_topic_with_prev_next(
      topic_id: $id,
      visible_ary: $visible_ary,
      schema: $pp->schema_o(),
    );

		if ($topic === false)
		{
			throw $this->createNotFoundException(
        'Forum topic ' . $id . ' not found.'
      );
		}

    $command = new ForumPostCommand();

    $form_options = [
      'validation_groups' => ['add'],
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

      $forum_repository->insert_post(
        content: $content,
        user_id: $su->id(),
        topic_id: $id,
        schema: $pp->schema_o(),
      );

      $this->add_flash_success(
        key: 'forum_add_post_success',
        name: $topic['subject'],
      );

      return $this->redirectToRoute(
        route: 'forum_topic', 
        parameters: [
          ...$pp->ary(),
          'id' => $id,
        ],
      );
    }

    $posts = $forum_repository->get_topic_posts(
      topic_id: $id,
      schema: $pp->schema_o(),
    );

    $show_access = ($pp->is_user()
      && $config_service->get_intersystem_en(
        schema: $pp->schema_o()))
      || $pp->is_admin();

    return $this->render('forum/forum_topic.html.twig', [
      'topic'         => $topic,
      'show_access'   => $show_access,
      'posts'         => $posts,
      'id'            => $id,
      'prev_id'       => $topic['prev_id'],
      'next_id'       => $topic['next_id'],
      'form'          => $form->createView(),
    ]);
  }
}
