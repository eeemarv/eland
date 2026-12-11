<?php declare(strict_types=1);

namespace App\Controller\Forum;

use App\Command\Forum\ForumTopicCommand;
use App\Controller\BaseController;
use App\Form\Type\Forum\ForumTopicDelType;
use App\Repository\ForumRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\ItemAccessService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class ForumDelTopicController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::User,
    module: AppModule::Forum,
    parent: 'forum_topic',
    path: '/forum/{id}/del-topic',
    name: 'forum_del_topic',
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

    $forum_topic = $forum_repository->get_topic(
      topic_id: $id,
      schema: $pp->schema_o(),
    );

		if ($forum_topic === false)
		{
			throw $this->createNotFoundException(
        'Forum topic ' . $id . ' not found.'
      );
		}

    if (!$item_access_service->is_visible($forum_topic['access']))
    {
      throw $this->createAccessDeniedException(
        'Access denied (1) for forum topic with id ' . $id
      );
    }

    if (!($su->is_owner($forum_topic['user_id']) || $pp->is_admin()))
    {
      throw $this->createAccessDeniedException(
        'Access Denied (2) for forum topic with id ' . $id
      );
    }

    $forum_post = $forum_repository->get_first_post(
      topic_id: $id,
      schema: $pp->schema_o(),
    );

    if (!($su->is_owner($forum_post['user_id']) || $pp->is_admin()))
    {
      throw $this->createAccessDeniedException(
        'Access denied (3) forum forum post'
      );
    }

    $command = new ForumTopicCommand();

    $command->subject = $forum_topic['subject'];
    $command->content = $forum_post['content'];
    $command->access = $forum_topic['access'];

    $form_options = [
      'validation_groups'     => 'del',
    ];

    $form = $this->createForm(
      type: ForumTopicDelType::class,
      data: $command,
      options: $form_options,
    );

    $form->handleRequest($request);

    if ($form->isSubmitted()
        && $form->isValid())
    {
      $forum_repository->del_topic(
        topic_id: $id,
        schema: $pp->schema_o(),
      );

      $topic_subject = $forum_topic['subject'];

      $this->add_flash_success(
        key: 'forum_del_topic_success',
        name: $topic_subject,
      );

      return $this->redirectToRoute(
        route: 'forum', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('forum/forum_del_topic.html.twig', [
      'form'              => $form->createView(),
      'forum_topic'       => $forum_topic,
    ]);
  }
}
