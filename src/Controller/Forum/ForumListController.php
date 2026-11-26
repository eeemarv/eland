<?php declare(strict_types=1);

namespace App\Controller\Forum;

use App\Form\Type\Filter\QTextSearchFilterType;
use App\Repository\ForumRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\ConfigService;
use App\Service\ItemAccessService;
use App\Service\PageParamsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class ForumListController extends AbstractController
{
  #[SchemaRoute(
    access_level: AccessLevel::Guest,
    module: AppModule::Forum,
    parent: 'home',
    path: '/forum',
    name: 'forum',
    methods: ['GET'],
  )]

  public function __invoke(
    Request $request,
    ForumRepository $forum_repository,
    ConfigService $config_service,
    ItemAccessService $item_access_service,
    PageParamsService $pp,
  ):Response
  {

    $filter_form = $this->createForm(
      type: QTextSearchFilterType::class,
    );

    $filter_form->handleRequest($request);

    $visible_ary = $item_access_service->get_visible_ary_for_page($pp->schema());

    $topics = $forum_repository->get_topics_with_reply_count(
      visible_ary: $visible_ary,
      schema: $pp->schema_o(),
    );

    $show_access = (!$pp->is_guest()
      && $config_service->get_intersystem_en(
        schema: $pp->schema_o()))
      || $pp->is_admin();

    return $this->render('forum/forum_list.html.twig', [
      'topics'        => $topics,
      'show_access'   => $show_access,
      'filter_form'   => $filter_form->createView(),
    ]);
  }
}
