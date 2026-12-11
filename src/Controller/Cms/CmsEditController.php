<?php declare(strict_types=1);

namespace App\Controller\Cms;

use App\Command\Cms\CmsEditCommand;
use App\Controller\BaseController;
use App\Form\Type\Cms\CmsEditType;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use App\Service\StaticContentService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[AsController]
class CmsEditController extends BaseController
{
  const EMPTY_ARTEFACTS = [
    '<p><br></p>'   => true,
    '<br>'          => true,
    '<br/>'         => true,
    '<p></p>'       => true,
  ];

  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: AppModule::Cms,
    path: '/cms-edit',
    name: 'cms_edit',
    methods: ['POST'],
  )]

  public function __invoke(
    Request $request,
    StaticContentService $static_content_service,
    #[Target(name: 'cms_sanitizer')]
    HtmlSanitizerInterface $html_sanitizer,
    SessionUserService $su,
    PageParamsService $pp
  ):Response
  {
    $command = new CmsEditCommand();
    $form = $this->createForm(CmsEditType::class, $command);
    $form->handleRequest($request);

    if (!$form->isSubmitted()
      || !$form->isValid())
    {
      throw new BadRequestHttpException('Invalid form');
    }

    $content_ary = json_decode($command->content, true);
    $all_params = json_decode($command->all_params, true);
    $route = $command->route;
    $route_enabled = $command->route_en === '1';
    $role = $command->role;
    $role_enabled = $command->role_en === '1';

    $sel_route = $route_enabled ? $route : '';
    $sel_role = $role_enabled ? $role : '';

    $count_updated = 0;

    foreach($content_ary as $block => $content)
    {
      $no_space_content = trim(preg_replace('/\s+/', '', $content));
      $set = '';

      error_log('block ' . $block . ' -- ' . $content);

      if (!isset(self::EMPTY_ARTEFACTS[$no_space_content]))
      {
        error_log('sanitize');
        $set =  $html_sanitizer->sanitize($content);
      }

      error_log('SET block ' . $block . ' -- ' . $set);

      $get = $static_content_service->get(
        role: $sel_role, 
        route: $sel_route, 
        page_id: null, 
        block: $block, 
        schema: $pp->schema_o(),
      );

      if($get !== $set)
      {
        $static_content_service->set(
          role: $sel_role, 
          route: $sel_route, 
          page_id: null,
          block: $block, 
          content: $set, 
          edit_by: $su->id() ?: null, 
          schema: $pp->schema_o(),
        );

        $count_updated++;
      }
    }

    if ($count_updated)
    {
      $this->add_flash_success(
        key: 'cms_edit_success',
        count: $count_updated,
      );      
    }
    else
    {
      $this->add_flash_warning(
        key: 'cms_edit_warning',
      );      
    }

    return $this->redirectToRoute($route, $all_params);
  }
}
