<?php declare(strict_types=1);

namespace App\Controller\SupportForm;

use App\Command\SupportForm\SupportFormCommand;
use App\Controller\BaseController;
use App\Email\SupportForm\Admin\EmailSupportFormAdminMessage;
use App\Email\SupportForm\Copy\EmailSupportFormCopyMessage;
use App\Form\Type\SupportForm\SupportFormType;
use App\Routing\AccessLevel;
use App\Routing\AppModule;
use App\Routing\SchemaRoute;
use App\Service\ConfigService;
use App\Service\MailAddrSystemService;
use App\Service\MailAddrUserService;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsController]
class SupportFormController extends BaseController
{
  #[SchemaRoute(
    access_level: AccessLevel::User,
    module: AppModule::SupportForm,
    parent: 'home',
    path: '/support',
    name: 'support_form',
    methods: ['GET', 'POST'],
    priority: 20,
  )]

  public function __invoke(
    Request $request,
    ConfigService $config_service,
    MailAddrUserService $mail_addr_user_service,
    MessageBusInterface $bus,
    PageParamsService $pp,
    SessionUserService $su,
    MailAddrSystemService $mail_addr_system_service
  ):Response
  {
    $is_master = $su->is_master();
    $mail_enabled = $config_service->get_bool(
      config_id: 'mail.enabled',
      schema: $pp->schema_o(),
    );
    $support_addr = $mail_addr_system_service->get_support($pp->schema());
    $form_disabled = !$mail_enabled || count($support_addr) < 1 || $is_master;

    $user_email_ary = $is_master ? [] : $mail_addr_user_service->get_active($su->id(), $pp->schema());
    $can_reply = count($user_email_ary) > 0;

    $command = new SupportFormCommand();
    $command->cc = true;

    $form_options = [
      'validation_groups'     => ['send'],
      'disabled'  => $form_disabled,
    ];

    $form = $this->createForm(
      type: SupportFormType::class,
      data: $command,
      options: $form_options,
    );

    $form->handleRequest($request);

    if ($form->isSubmitted()
      && $form->isValid()
      && !$form_disabled)
    {
      if ($command->cc && $can_reply)
      {
        $m_copy = new EmailSupportFormCopyMessage(
          user_id: $su->id(),
          message: $command->message,
          schema: $pp->schema_o(),
        );
        $bus->dispatch($m_copy);
      }

      $m_support = new EmailSupportFormAdminMessage(
        message: $command->message,
        user_id: $su->id(),
        schema: $pp->schema_o(),
      );
      $bus->dispatch($m_support);

      $this->addFlash('content', 'sent');

      return $this->redirectToRoute(
        route: 'support_form_sent', 
        parameters: $pp->ary(),
      );
    }

    if ($is_master)
    {
      $this->add_flash_warning(
        key: 'email_not_for_master',
      );
    }
    else
    {
      if (!$can_reply)
      {
        $this->add_flash_warning(
          key: 'email_missing_for_your_account',
        );
      }
    }

    if (!$mail_enabled)
    {
      $this->add_flash_warning(
        key: 'email_disabled',
      );
    }
    else if (count($support_addr) < 1)
    {
      $this->add_flash_warning(
        key: 'email_no_support_config',
      );
    }

    return $this->render('support_form/support_form.html.twig', [
      'form'      => $form->createView(),
      'can_reply' => $can_reply,
    ]);
  }
}
