<?php declare(strict_types=1);

namespace App\Form\Type\Users;

use App\Command\Users\UsersNameCommand;
use App\Form\Type\Field\UniqueCheckType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UsersNameType extends AbstractType
{
  public function buildForm(
    FormBuilderInterface $builder,
    array $options,
  ):void
  {
    $builder->add('name', UniqueCheckType::class, [
      'route' => 'unique_check_usernames',
      'ignore_value'  => $options['ignore_name'],
    ]);

    $builder->add('submit', SubmitType::class);
  }

  public function configureOptions(OptionsResolver $resolver):void
  {
    $resolver->setDefault('data_class', UsersNameCommand::class);
    $resolver->setDefault('ignore_name', null);
    $resolver->setAllowedTypes('ignore_name', ['null', 'string']);
  }
}