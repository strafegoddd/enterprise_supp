<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\EntityDefinition;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class EntityDefinitionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Название сущности',
                'trim' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Например, Учитель',
                    'maxlength' => 150,
                ],
                'constraints' => [
                    new NotBlank(message: 'Введите название сущности.'),
                    new Length(max: 150, maxMessage: 'Название не должно превышать 150 символов.'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Описание',
                'required' => false,
                'empty_data' => null,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => 'Опишите, какие объекты представляет эта сущность.',
                ],
                'constraints' => [
                    new Length(max: 5000, maxMessage: 'Описание не должно превышать 5000 символов.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EntityDefinition::class,
        ]);
    }
}
