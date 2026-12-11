<?php declare(strict_types=1);

namespace App\Form\Handler\UsersBulk;

use App\Form\Handler\BaseBulkFormHandler;
use App\Repository\UserRepository;
use App\Service\FlashService;
use App\Service\PageParamsService;
use Symfony\Component\Form\FormFactoryInterface;

abstract class UsersBulkBaseFormHandler extends BaseBulkFormHandler
{
  /** data of selected users */
  protected array $s_user_ary = [];

  public function __construct(
    FormFactoryInterface $form_factory,
    PageParamsService $pp,
    FlashService $flash_service,
    protected readonly UserRepository $user_repository,    
  )
  {
    parent::__construct(
      form_factory: $form_factory,
      pp: $pp,
      flash_service: $flash_service,
    );
  }

  public function process_data():void
  {
    parent::process_data();

    $this->s_user_ary = $this->user_repository->get_selected(
      user_ids: $this->selected_ids,
      schema: $this->pp->schema_o(),
    );
  }
}