<?php declare(strict_types=1);

namespace App\Controller\Forum;

use App\Command\Forum\ForumTopicCommand;
use App\Controller\BaseController;
use App\Form\Type\Forum\ForumTopicType;
use App\Render\AccountRender;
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
class ForumEditTopicController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::User,
    module: AppModule::Forum,
    parent: 'forum_topic',
    path: '/forum/{id}/edit-topic',
    name: 'forum_edit_topic',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    ForumRepository $forum_repository,
    AccountRender $account_render,
    ItemAccessService $item_access_service,
    PageParamsService $pp,
    SessionUserService $su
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

    $command = new ForumTopicCommand;

    $command->subject = $forum_topic['subject'];
    $command->content = $forum_post['content'];
    $command->access = $forum_topic['access'];
    $org_command = clone $command;

    $form_options = [
      'validation_groups' => ['edit'],
    ];

    $form = $this->createForm(
      type: ForumTopicType::class,
      data: $command,
      options: $form_options,
    );
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $subject = $command->subject;
      $content = $command->content;
      $access = $command->access;

      if ($org_command == $command)
      {
        $this->add_flash_warning(
          key: 'forum_edit_topic_warning',
          name: $subject,
        );
      }
      else
      {
        $forum_repository->update_topic(
          topic_id: $id,
          subject: $subject,
          content: $content,
          access: $access,
          schema: $pp->schema_o(),
        );

        $this->add_flash_success(
          key: 'forum_edit_topic_success',
          name: $subject,
        );
      }

      return $this->redirectToRoute(
        route: 'forum_topic', 
        parameters: [
          ...$pp->ary(),
          'id' => $id,
        ],
      );
    }

    return $this->render('forum/forum_edit_topic.html.twig', [
      'form'          => $form->createView(),
      'forum_topic'   => $forum_topic,
    ]);
  }
}
