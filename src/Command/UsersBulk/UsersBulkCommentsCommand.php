<?php declare(strict_types=1);

namespace App\Command\UsersBulk;

use App\Command\CommandInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Type;

class UsersBulkCommentsCommand extends UsersBulkBaseCommand implements CommandInterface
{
  #[Type(type: 'string')]
  #[Length(max: 100)]
  public mixed $comments;
}
