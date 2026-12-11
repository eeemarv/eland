<?php declare(strict_types=1);

namespace App\Command\UsersBulk;

use App\Command\CommandInterface;
use App\Validator\Access\Access;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Sequentially;

class UsersBulkFullNameAccessCommand extends UsersBulkBaseCommand implements CommandInterface
{
  #[Sequentially(constraints: [
    new NotNull(),
    new Access(),
  ])]
  public mixed $access;
}
