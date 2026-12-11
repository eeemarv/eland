<?php declare(strict_types=1);

namespace App\Controller\Categories;

use App\Command\Categories\CategoriesNameCommand;
use App\Controller\BaseController;
use App\Form\Type\Categories\CategoriesNameType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\CategoryRepository;
use App\Routing\AccessLevel;
use App\Routing\MessagesSubModule;
use App\Routing\SchemaRoute;
use App\Service\PageParamsService;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class CategoriesEditController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::Admin,
    module: MessagesSubModule::Categories,
    parent: 'categories',
    path: '/categories/{id}/edit',
    name: 'categories_edit',
    methods: ['GET', 'POST'],
  )]

  public function __invoke(
    Request $request,
    int $id,
    CategoryRepository $category_repository,
    PageParamsService $pp,
  ):Response
  {

    $category = $category_repository->get(
      id: $id,
      schema: $pp->schema_o(),
    );

    if ($category === false)
    {
      throw $this->createNotFoundException(
        'Category ' . $id . ' not found.'
      );
    }

    $command = new CategoriesNameCommand();
    $command->id = $id;
    $command->name = $category['name'];
    $org_command = clone $command;

    $form = $this->createForm(CategoriesNameType::class, $command);
    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid())
    {
      $name= $command->name;

      if ($org_command == $command)
      {
        $this->add_flash_warning(
          key: 'categories_edit_warning',
          name: $name,
        );
      }
      else
      {
        $category_repository->update_name(
          id: $id,
          name: $name,
          schema: $pp->schema_o(),
        );

        $this->add_flash_success(
          key: 'categories_edit_success',
          old_value: $org_command->name,
          new_value: $name,
        );
      }

      return $this->redirectToRoute(
        route: 'categories', 
        parameters: $pp->ary(),
      );
    }

    return $this->render('categories/categories_edit.html.twig', [
      'form'      => $form->createView(),
      'category'  => $category,
    ]);
  }
}
