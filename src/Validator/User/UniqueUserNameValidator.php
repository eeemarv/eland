<?php declare(strict_types=1);

namespace App\Validator\User;

use App\Command\Users\UsersAddCommand;
use App\Command\Users\UsersNameCommand;
use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use App\Service\PageParamsService;

class UniqueUserNameValidator extends ConstraintValidator
{
  public function __construct(
    private readonly UserRepository $user_repository,
    private readonly PageParamsService $pp,
  )
  {
  }

  public function validate(
    mixed $command,
    Constraint $constraint,
  ):void
  {
    if (!$constraint instanceof UniqueUserName)
    {
      throw new UnexpectedTypeException(
        $constraint, UniqueUserName::class
      );
    }

    if (!($command instanceof UsersNameCommand
      || $command instanceof UsersAddCommand
    ))
    {
      throw new UnexpectedTypeException(
        $command, 
        UsersNameCommand::class . ' or ' . UsersAddCommand::class
      );
    }

    if (empty($command->name))
    {
      return;
    }

    $is_unique = $this->user_repository->is_unique_name(
      name: $command->name,
      except_id: $command->id ?? null,
      schema: $this->pp->schema_o(),
    );

    if (!$is_unique)
    {
      $this->context->buildViolation('users.name_not_unique')
        ->atPath('name')
        ->addViolation();
      return;
    }
  }
}