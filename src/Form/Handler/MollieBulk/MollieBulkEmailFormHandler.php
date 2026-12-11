<?php declare(strict_types=1);

namespace App\Form\Handler\MollieBulk;

use App\Command\Mollie\MollieBulkEmailCommand;
use App\Email\MollieBulk\Copy\EmailMollieBulkCopyMessage;
use App\Email\MollieBulk\Message\EmailMollieBulkMessageMessage;
use App\Form\Type\Mollie\MollieBulkEmailType;
use App\Repository\MollieRepository;
use App\Service\FlashService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class MollieBulkEmailFormHandler extends MollieBulkBaseFormHandler
{
  public function __construct(
    FormFactoryInterface $form_factory,
    PageParamsService $pp,
    FlashService $flash_service,
    MollieRepository $mollie_repository,
    readonly private SessionUserService $su,
    readonly private MessageBusInterface $bus,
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
    return MollieBulkEmailType::class;
  }

  public function get_data():MollieBulkEmailCommand
  {
    return new MollieBulkEmailCommand;
  }

  public function get_log_comment_enabled(): bool
  {
    return false;
  }

  public function process_submit():void
  {
    $subject = $this->data->subject;
    $content = $this->data->content;
    $copy = $this->data->copy;

    $sent_ary = [];
    $not_sent_ary = [];

    foreach($this->s_payment_ary as $pid => $payment)
    {
      if (count($payment['email_addresses']))
      {
        $sent_ary[] = (int) $pid;
      }
      else
      {
        $not_sent_ary[] = (int) $pid;
      }
    }

    if ($copy)
    {
      $m_copy = new EmailMollieBulkCopyMessage(
        to_user_id: $this->su->id(),
        payment_ids_sent: $sent_ary,
        payment_ids_not_sent: $not_sent_ary,
        content: $content,
        subject: $subject,
        schema: $this->pp->schema_o(),
      );
      $this->bus->dispatch($m_copy);
    }

    if (count($sent_ary))
    {
      $m_mollie = new EmailMollieBulkMessageMessage(
        sender_id: $this->su->id(),
        payment_ids: $sent_ary,
        content: $content,
        subject: $subject,
        schema: $this->pp->schema_o(),
      );
      $this->bus->dispatch($m_mollie);

      $this->add_flash_success(
        key: 'email_sent_to',
        count: count($sent_ary),
      );

      foreach ($sent_ary as $pid)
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

    if (count($not_sent_ary))
    {
      $this->add_flash_warning(
        key: 'email_not_sent_to',
        count: count($not_sent_ary),
      );

      foreach ($not_sent_ary as $pid)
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

