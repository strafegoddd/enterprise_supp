<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Domain;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class DomainType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Название предметной области',
                'trim' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Например, Автогонки',
                    'maxlength' => 150,
                ],
                'constraints' => [
                    new NotBlank(message: 'Введите название предметной области.'),
                    new Length(max: 150, maxMessage: 'Название не должно превышать 150 символов.'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Описание',
                'required' => false,
                'empty_data' => null,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 5,
                    'placeholder' => 'Кратко опишите предметную область',
                ],
                'constraints' => [
                    new Length(max: 5000, maxMessage: 'Описание не должно превышать 5000 символов.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Domain::class,
        ]);
    }
}
