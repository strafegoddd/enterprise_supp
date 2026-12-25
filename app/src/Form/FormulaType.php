<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\FormulaEditorData;
use App\Entity\AttributeDefinition;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class FormulaType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $choices = [];
        foreach ($options['attributes'] as $attribute) {
            if (!$attribute instanceof AttributeDefinition) {
                continue;
            }

            $label = $attribute->getEntityDefinition()->getName()
                . ' → ' . $attribute->getName()
                . ' (' . $attribute->getCode() . ')';

            if ($attribute->getUnit()) {
                $label .= ' · ' . $attribute->getUnit();
            }

            $choices[$label] = (string) $attribute->getId();
        }

        $builder
            ->add('name', TextType::class, [
                'label' => 'Название формулы',
                'constraints' => [new Assert\NotBlank(message: 'Введите название формулы.'), new Assert\Length(max: 150)],
                'attr' => ['placeholder' => 'Например, Количество машин в гараже'],
            ])
            ->add('expression', TextareaType::class, [
                'label' => 'Математическое выражение',
                'constraints' => [new Assert\NotBlank(message: 'Введите математическое выражение.'), new Assert\Length(max: 65535)],
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Например: capacity / car_area',
                    'spellcheck' => 'false',
                ],
            ])
            ->add('resultUnit', TextType::class, [
                'label' => 'Единица результата',
                'required' => false,
                'empty_data' => null,
                'constraints' => [new Assert\Length(max: 32)],
                'attr' => ['placeholder' => 'Например, машин'],
            ])
            ->add('attributeIds', ChoiceType::class, [
                'label' => 'Входные показатели',
                'choices' => $choices,
                'multiple' => true,
                'expanded' => true,
                'required' => true,
                'placeholder' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FormulaEditorData::class,
            'attributes' => [],
        ]);
        $resolver->setAllowedTypes('attributes', 'array');
    }
}
