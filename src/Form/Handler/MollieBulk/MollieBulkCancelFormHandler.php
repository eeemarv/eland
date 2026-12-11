<?php declare(strict_types=1);

namespace App\Form\Handler\MollieBulk;

use App\Command\Mollie\MollieBulkCancelCommand;
use App\Form\Type\Mollie\MollieBulkCancelType;
use App\Repository\MollieRepository;
use App\Service\FlashService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use App\Service\UserCacheService;
use Symfony\Component\Form\FormFactoryInterface;

class MollieBulkCancelFormHandler extends MollieBulkBaseFormHandler
{
  public function __construct(
    FormFactoryInterface $form_factory,
    PageParamsService $pp,
    FlashService $flash_service,
    MollieRepository $mollie_repository,
    readonly private SessionUserService $su,
    readonly private UserCacheService $user_cache_service,
  )
  {
    parent::__construct(
      form_factory: $form_factory,
      pp: $pp,
      flash_service: $flash_service,
      mollie_repository: $mollie_repository,     
    );
  }

  public function get_form_type():string
  {
    return MollieBulkCancelType::class;
  }

  public function get_data():MollieBulkCancelCommand
  {
    return new MollieBulkCancelCommand();
  }

  public function get_log_comment_enabled(): bool
  {
    return false;
  }

  public function process_submit():void
  {
    $change_ary = [];
    $no_change_ary = [];

    foreach($this->s_payment_ary as $pid => $payment)
    {
      if ($payment['is_canceled'] || $payment['is_paid'])
      {
        $no_change_ary[] = (int) $pid;
      }
      else
      {
        $change_ary[] = (int) $pid;
      }
    }

    if (count($change_ary))
    {
      $this->mollie_repository->cancel_payments(
        payment_ids: $change_ary,
        canceled_by: $this->su->id(),
        schema: $this->pp->schema_o(),
      );

      foreach ($change_ary as $pid)
      {
        $this->user_cache_service->clear(
          id: $this->s_payment_ary[$pid]['user_id'],
          schema: $this->pp->schema(),
        );
      }

      $this->add_flash_success(
        key: 'mollie_bulk_cancel_success',
        count: count($change_ary),
      );

      foreach ($change_ary as $pid)
      {
        $payment = $this->s_payment_ary[$pid];
        $info = strtr($payment['amount'], '.', ',') . ' EUR, ';
        $info .= $payment['description'];
        $this->add_flash_success(
          user: $payment['user'],
          user_info: $info,
        );
      }
    }

    if (count($no_change_ary))
    {
      $this->add_flash_warning(
        key: 'mollie_bulk_cancel_warning',
        count: count($no_change_ary),
      );

      foreach ($no_change_ary as $pid)
      {
        $payment = $this->s_payment_ary[$pid];
        $info = strtr($payment['amount'], '.', ',') . ' EUR, ';
        $info .= $payment['description'];
        $this->add_flash_warning(
          user: $payment['user'],
          user_info: $info,
        );
      }
    }
  }
}
