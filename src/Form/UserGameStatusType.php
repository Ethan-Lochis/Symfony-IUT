<?php

namespace App\Form;

use App\Entity\UserGame;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserGameStatusType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'label' => false,
                'choices' => [
                    'À faire (Backlog)' => UserGame::STATUS_BACKLOG,
                    'En cours' => UserGame::STATUS_IN_PROGRESS,
                    'Terminé' => UserGame::STATUS_COMPLETED,
                    'Abandonné' => UserGame::STATUS_ABANDONED,
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserGame::class,
        ]);
    }
}
