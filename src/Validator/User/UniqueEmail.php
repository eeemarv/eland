<?php declare(strict_types=1);

namespace App\Validator\User;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class UniqueEmail extends Constraint
{
  public function getTargets():string
  {
    return self::CLASS_CONSTRAINT;
  }
}