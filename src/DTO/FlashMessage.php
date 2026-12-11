<?php declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Translation\TranslatableMessage;

class FlashMessage
{
  public function __construct(
    public readonly TranslatableMessage $message,
    public readonly bool $is_raw = false,
  )
  {
  }
}