<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\EntityInstance;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class EntityInstanceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Название объекта',
                'trim' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Например, Ferrari F1',
                    'maxlength' => 150,
                ],
                'constraints' => [
                    new NotBlank(message: 'Введите название объекта.'),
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
                    'placeholder' => 'Дополнительная информация об объекте',
                ],
                'constraints' => [
                    new Length(max: 65535, maxMessage: 'Описание слишком длинное.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EntityInstance::class,
        ]);
    }
}
