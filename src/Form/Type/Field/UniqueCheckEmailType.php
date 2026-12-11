<?php declare(strict_types=1);

namespace App\Form\Type\Field;

use Symfony\Component\Form\Extension\Core\Type\EmailType;

class UniqueCheckEmailType extends UniqueCheckType
{
  public function getParent():string
  {
    return EmailType::class;
  }
}
