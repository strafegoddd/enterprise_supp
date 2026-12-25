<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\AttributeDefinition;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

final class AttributeDefinitionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Название показателя',
                'trim' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Например, Возраст',
                    'maxlength' => 150,
                ],
                'constraints' => [
                    new NotBlank(message: 'Введите название показателя.'),
                    new Length(max: 150, maxMessage: 'Название не должно превышать 150 символов.'),
                ],
            ])
            ->add('code', TextType::class, [
                'label' => 'Системный код',
                'trim' => true,
                'help' => 'Используется при создании формул. Только латинские буквы, цифры и подчёркивание; первый символ — буква.',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Например, age',
                    'maxlength' => 64,
                    'autocomplete' => 'off',
                    'autocapitalize' => 'off',
                    'spellcheck' => 'false',
                ],
                'constraints' => [
                    new NotBlank(message: 'Введите системный код.'),
                    new Length(max: 64, maxMessage: 'Код не должен превышать 64 символа.'),
                    new Regex(
                        pattern: '/^[a-z][a-z0-9_]*$/',
                        message: 'Код должен начинаться с латинской буквы и содержать только a-z, 0-9 и _.',
                    ),
                ],
            ])
            ->add('unit', TextType::class, [
                'label' => 'Единица измерения',
                'required' => false,
                'empty_data' => null,
                'trim' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Например, лет, км/ч, руб.',
                    'maxlength' => 32,
                ],
                'constraints' => [
                    new Length(max: 32, maxMessage: 'Единица измерения не должна превышать 32 символа.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AttributeDefinition::class,
        ]);
    }
}
