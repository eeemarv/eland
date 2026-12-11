<?php declare(strict_types=1);

namespace App\Command\UsersBulk;

use App\Command\CommandInterface;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Type;

class UsersBulkAccountLeavingCommand extends UsersBulkBaseCommand implements CommandInterface 
{
  #[NotNull()]
  #[Type(type: 'bool')]
  public mixed $is_leaving;

  #[NotNull()]
  #[Type(type: 'bool')]
  public mixed $send_email;

  #[NotNull()]
  #[Type(type: 'bool')]
  public mixed $send_email_cc;
}
