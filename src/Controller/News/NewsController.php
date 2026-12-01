<?php declare(strict_types=1);

namespace App\Controller\News;

use App\Repository\NewsRepository;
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
class NewsController extends AbstractController
{
  #[SchemaRoute(
    access_level: AccessLevel::Guest,
    module: AppModule::News,
    parent: 'home',
    path: '/news/{view}',
    name: 'news',
    methods: ['GET'],
    priority: 20,
    requirements: [
      'view'  => 'list|extended',
    ],
    defaults: [
      'view'  => 'extended',
    ]
  )]

  public function __invoke(
    string $view,
    Request $request,
    NewsRepository $news_repository,
    ConfigService $config_service,
    ItemAccessService $item_access_service,
    PageParamsService $pp,
  ):Response
  {
    $session = $request->getSession();

    $session->set(
      name: $pp->schema() . ':' . $pp->role_short() . ':news_view',
      value: $view,
    );

    $show_access = ($pp->is_user()
      && $config_service->get_intersystem_en(
        schema: $pp->schema_o(),
      ))
      || $pp->is_admin();

    $sort_asc = $config_service->get_bool(
      config_id: 'news.sort.asc',
      schema: $pp->schema_o(),
    );

    $visible_ary = $item_access_service->get_visible_ary_for_page();

    $news_items = $news_repository->get_all(
      event_at_asc_en: $sort_asc,
      visible_ary: $visible_ary,
      schema: $pp->schema_o(),
    );

    return $this->render('news/news_' . $view . '.html.twig', [
      'news_items'    => $news_items,
      'show_access'   => $show_access,
    ]);
  }
}
