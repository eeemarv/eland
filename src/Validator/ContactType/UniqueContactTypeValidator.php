<?php declare(strict_types=1);

namespace App\Validator\ContactType;

use App\Command\ContactTypes\ContactTypesCommand;
use App\Repository\ContactRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use App\Service\PageParamsService;

class UniqueContactTypeValidator extends ConstraintValidator
{
  public function __construct(
    private readonly ContactRepository $contact_repository,
    private readonly PageParamsService $pp
  )
  {
  }

  public function validate(
    mixed $command,
    Constraint $constraint,
  ):void
  {
    if (!$constraint instanceof UniqueContactType)
    {
      throw new UnexpectedTypeException($constraint, UniqueContactType::class);
    }

    if (!$command instanceof ContactTypesCommand)
    {
      throw new UnexpectedTypeException($command, ContactTypesCommand::class);
    }

    $id = $command->id;
    $l_abbrev = strtolower($command->abbrev);
    $l_name = strtolower($command->name);

    $contact_types = $this->contact_repository->get_all_contact_types(
      schema: $this->pp->schema_o(),
    );

    foreach ($contact_types as $row)
    {
      $c_abbrev = strtolower(trim($row['abbrev']));
      $c_name = strtolower(trim($row['name']));

      if ($c_abbrev === $l_abbrev
        && (!isset($id) || $id !== $row['id']))
      {
        $this->context->buildViolation('contact_types.not_unique')
          ->atPath('abbrev')
          ->addViolation();
      }

      if ($c_name === $l_name
        && (!isset($id) || $id !== $row['id']))
      {
        $this->context->buildViolation('contact_types.not_unique')
          ->atPath('name')
          ->addViolation();
      }
    }
  }
}