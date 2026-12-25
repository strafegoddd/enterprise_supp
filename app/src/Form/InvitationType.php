<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\InvitationData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class InvitationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Email приглашённого',
                'attr' => ['placeholder' => 'colleague@example.com'],
            ])
            ->add('validityDays', ChoiceType::class, [
                'label' => 'Срок действия',
                'choices' => [
                    '3 дня' => 3,
                    '7 дней' => 7,
                    '14 дней' => 14,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => InvitationData::class]);
    }
}
