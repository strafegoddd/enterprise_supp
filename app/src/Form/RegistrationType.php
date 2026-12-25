<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\RegistrationData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, [
                'label' => 'Имя и фамилия',
                'constraints' => [new NotBlank(), new Length(max: 150)],
                'attr' => ['class' => 'form-control', 'autocomplete' => 'name'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Электронная почта',
                'constraints' => [new NotBlank(), new Email(), new Length(max: 180)],
                'attr' => ['class' => 'form-control', 'autocomplete' => 'email'],
            ])
            ->add('organizationName', TextType::class, [
                'label' => 'Название организации',
                'constraints' => [new NotBlank(), new Length(max: 150)],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => true,
                'invalid_message' => 'Пароли не совпадают.',
                'first_options' => [
                    'label' => 'Пароль',
                    'attr' => ['class' => 'form-control', 'autocomplete' => 'new-password'],
                ],
                'second_options' => [
                    'label' => 'Повторите пароль',
                    'attr' => ['class' => 'form-control', 'autocomplete' => 'new-password'],
                ],
                'constraints' => [new NotBlank(), new Length(min: 8, max: 4096)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RegistrationData::class,
            'csrf_protection' => true,
        ]);
    }
}
