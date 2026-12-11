<?php declare(strict_types=1);

namespace App\Command\UsersBulk;

use App\Command\CommandInterface;
use Symfony\Component\Validator\Constraints\NegativeOrZero;
use Symfony\Component\Validator\Constraints\Type;

class UsersBulkMinLimitCommand extends UsersBulkBaseCommand implements CommandInterface
{
  #[Type(type: 'int')]
  #[NegativeOrZero()]
  public mixed $min_limit;
}
