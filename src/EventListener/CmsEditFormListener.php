<?php declare(strict_types=1);

namespace App\EventListener;

use App\Command\Cms\CmsEditCommand;
use App\Form\Type\Cms\CmsEditType;
use App\Service\PageParamsService;
use App\Service\SessionUserService;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Form\FormFactoryInterface;
use Twig\Environment;

#[AsEventListener(event: KernelEvents::CONTROLLER)]
class CmsEditFormListener
{
  public function __construct(
    private readonly Environment $twig,
    private readonly FormFactoryInterface $form_factory,
    private readonly PageParamsService $pp,
    private readonly SessionUserService $su,
  )
  {
  }

  public function __invoke(
    ControllerEvent $event,
  ):void
  {
    $request = $event->getRequest();

    if (!$request->isMethod('GET'))
    {
      return;
    }

    if ($request->isXmlHttpRequest())
    {
      return;
    }

    if (!$request->attributes->has('schema'))
    {
      return;
    }

    if (!$this->pp->schema())
    {
      return;
    }

    if (!$this->su->is_system_self())
    {
      return;
    }

    if (!$this->pp->edit_en())
    {
      return;
    }

    if (!($this->su->is_admin()))
    {
      return;
    }

    $route = $request->attributes->get('_route');
    $command = new CmsEditCommand();
    $command->route = $route;

    $cms_edit_form = $this->form_factory->create(CmsEditType::class, $command);

    $this->twig->addGlobal('cms_edit_form', $cms_edit_form->createView());
  }
}
