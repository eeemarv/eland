<?php declare(strict_types=1);

namespace App\Controller\News;

use App\Command\News\NewsCommand;
use App\Controller\BaseController;
use App\Form\Type\News\NewsType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\NewsRepository;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class NewsAddController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::News,
    parent: 'news',
    path: '/news/add',
    name: 'news_add',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    NewsRepository $news_repository,
    PageParamsService $pp,
    SessionUserService $su
  ):Response
  {

    $command = new NewsCommand();

    $form_options = [
      'validation_groups' => ['add'],
    ];

    $form = $this->createForm(
      type: NewsType::class,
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
      $location = $command->location;
      $event_at = $command->event_at;

      if (isset($event_at))
      {
        $utc = new \DateTimeZone('UTC');
        $event_at = new \DateTimeImmutable($event_at, $utc);
      }

      $id = $news_repository->insert(
        subject: $subject,
        content: $content,
        access: $access,
        location: $location,
        event_at: $event_at,
        user_id: $su->id(),
        schema: $pp->schema_o(),
      );

      $this->add_flash_success(
        key: 'news_add_success',
        name: $subject, 
      );

      return $this->redirectToRoute(
        route: 'news_show', 
        parameters: [
          ...$pp->ary(),
          'id' => $id,
        ],
      );
    }

    return $this->render('news/news_add.html.twig', [
      'form'      => $form->createView(),
    ]);
  }
}
