<?php declare(strict_types=1);

namespace App\Validator\User;

use App\Command\Users\UsersAddCommand;
use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use App\Service\PageParamsService;

class UniqueEmailValidator extends ConstraintValidator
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
    if (!$constraint instanceof UniqueEmail)
    {
      throw new UnexpectedTypeException(
        $constraint, UniqueEmail::class
      );
    }

    if (!$command instanceof UsersAddCommand)
    {
      throw new UnexpectedTypeException(
        $command, UsersAddCommand::class
      );
    }

    if (empty($command->email))
    {
      return;
    }

    $is_unique = $this->user_repository->is_unique_email(
      email: $command->email,
      except_id: $command->id ?? null,
      schema: $this->pp->schema_o(),
    );

    if (!$is_unique)
    {
      $this->context->buildViolation('users.email_not_unique')
        ->atPath('email')
        ->addViolation();
      return;
    }
  }
}