<?php declare(strict_types=1);

namespace App\Command\UsersBulk;

use App\Command\CommandInterface;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\Constraints\Type;

class UsersBulkMaxLimitCommand extends UsersBulkBaseCommand implements CommandInterface
{
  #[Type(type: 'int')]
  #[PositiveOrZero()]
  public mixed $max_limit;
}
