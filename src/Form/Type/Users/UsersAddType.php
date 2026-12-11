<?php declare(strict_types=1);

namespace App\Form\Type\Users;

use App\Command\Users\UsersAddCommand;
use App\Form\Type\Field\UniqueCheckEmailType;
use App\Form\Type\Field\UniqueCheckType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UsersAddType extends AbstractType
{
  public function buildForm(
    FormBuilderInterface $builder,
    array $options,
  ):void
  {
    $builder->add('name', UniqueCheckType::class, [
      'route' => 'unique_check_usernames',
    ]);

    $builder->add('email', UniqueCheckEmailType::class, [
      'route' => 'unique_check_emails',
    ]);

    $builder->add('submit', SubmitType::class);
  }

  public function configureOptions(OptionsResolver $resolver):void
  {
    $resolver->setDefault('data_class', UsersAddCommand::class);
  }
}