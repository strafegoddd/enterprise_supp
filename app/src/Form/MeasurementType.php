<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Measurement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Regex;

final class MeasurementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('numericValue', NumberType::class, [
                'label' => 'Числовое значение',
                'input' => 'string',
                'scale' => 6,
                'grouping' => false,
                'html5' => true,
                'attr' => [
                    'class' => 'form-control',
                    'step' => '0.000001',
                    'placeholder' => 'Например, 120.5',
                    'autocomplete' => 'off',
                ],
                'help' => 'Используйте точку в качестве десятичного разделителя. Допускается до 6 знаков после точки.',
                'constraints' => [
                    new NotBlank(message: 'Введите значение.'),
                    new Regex(
                        pattern: '/^-?\d{1,14}(?:\.\d{1,6})?$/',
                        message: 'Введите число с точкой и не более чем шестью знаками после неё.',
                    ),
                ],
            ])
            ->add('measuredAt', DateTimeType::class, [
                'label' => 'Дата и время измерения',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'model_timezone' => 'UTC',
                'view_timezone' => 'Asia/Vladivostok',
                'attr' => [
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotNull(message: 'Укажите дату и время измерения.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Measurement::class,
        ]);
    }
}
