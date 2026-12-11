<?php declare(strict_types=1);

namespace App\Form\Handler\MollieBulk;

use App\Form\Handler\BaseBulkFormHandler;
use App\Repository\MollieRepository;
use App\Repository\UserRepository;
use App\Service\FlashService;
use App\Service\PageParamsService;
use Symfony\Component\Form\FormFactoryInterface;

abstract class MollieBulkBaseFormHandler extends BaseBulkFormHandler
{
  /** data of selected payments */
  protected array $s_payment_ary = [];

  public function __construct(
    FormFactoryInterface $form_factory,
    PageParamsService $pp,
    FlashService $flash_service,
    protected readonly MollieRepository $mollie_repository,  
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

    $this->s_payment_ary = $this->mollie_repository->get_selected(
      payment_ids: $this->selected_ids,
      schema: $this->pp->schema_o(),
    );
  }
}