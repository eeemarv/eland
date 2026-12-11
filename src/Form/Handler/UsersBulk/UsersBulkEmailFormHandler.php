<?php declare(strict_types=1);

namespace App\Form\Handler\UsersBulk;

use App\Command\UsersBulk\UsersBulkEmailCommand;
use App\Email\UserBulk\Copy\EmailUserBulkCopyMessage;
use App\Email\UserBulk\Message\EmailUserBulkMessageMessage;
use App\Form\Type\UsersBulk\UsersBulkEmailType;
use App\Repository\UserRepository;
use App\Service\FlashService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class UsersBulkEmailFormHandler extends UsersBulkBaseFormHandler
{
  public function __construct(
    FormFactoryInterface $form_factory,
    PageParamsService $pp,
    FlashService $flash_service,
    UserRepository $user_repository,  
    private readonly SessionUserService $su,
    private readonly MessageBusInterface $bus,
  )
  {
    parent::__construct(
      form_factory: $form_factory,
      pp: $pp,
      flash_service: $flash_service,
      user_repository: $user_repository,      
    );
  }

  public function get_form_type():string
  {
    return UsersBulkEmailType::class;
  }

  public function get_data():UsersBulkEmailCommand
  {
    return new UsersBulkEmailCommand();
  }

  public function get_log_comment_enabled(): bool
  {
    return false;
  }

  public function process_submit():void
  {
    $copy = $this->data->copy;
    $subject = $this->data->subject;
    $content = $this->data->content;
    $sent_ary = [];
    $not_sent_ary = [];

    foreach($this->s_user_ary as $uid => $user)
    {
      if (count($user['email_addresses']))
      {
        $sent_ary[] = (int) $uid;
      }
      else
      {
        $not_sent_ary[] = (int) $uid;
      }
    }

    if (count($sent_ary))
    {
      $m_message = new EmailUserBulkMessageMessage(
        sender_id: $this->su->id(),
        user_ids: $sent_ary,
        content: $content,
        subject: $subject,
        schema: $this->pp->schema_o(),
      );
      $this->bus->dispatch($m_message);

      if ($copy)
      {
        $m_copy = new EmailUserBulkCopyMessage(
          sender_id: $this->su->id(),
          user_ids_sent: $sent_ary,
          user_ids_not_sent: $not_sent_ary,
          content: $content,
          subject: $subject,
          schema: $this->pp->schema_o(),
        );
        $this->bus->dispatch($m_copy);
      }

      $this->add_flash_success(
        key: 'email_sent_to',
        params: [
          'count' => count($sent_ary),
        ],
      );

      foreach ($sent_ary as $uid)
      {
        $this->add_flash_success(
          user: $this->s_user_ary[$uid],
        );
      }
    }

    if (count($not_sent_ary))
    {
      $this->add_flash_warning(
        key: 'email_not_sent_to',
        params: [
          'count' => count($not_sent_ary),
        ],
      );

      foreach ($not_sent_ary as $uid)
      {
        $this->add_flash_warning(
          user: $this->s_user_ary[$uid],
        );
      }
    }
  }
}

