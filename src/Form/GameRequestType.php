<?php

namespace App\Form;

use App\Entity\GameRequest;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GameRequestType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre du jeu',
                'attr' => [
                    'placeholder' => 'ex: Hollow Knight: Silksong, Elden Ring...',
                    'class' => 'form-control-custom',
                    'autocomplete' => 'off',
                    'maxlength' => 255,
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Pourquoi ce jeu ? (Optionnel)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Expliquez brièvement pourquoi vous souhaitez voir ce jeu sur la plateforme, sa plateforme de sortie, etc.',
                    'rows' => 4,
                    'class' => 'form-control-custom',
                ],
            ])
            ->add('externalUrl', UrlType::class, [
                'label' => 'Lien de référence (Steam, IGDB, site officiel - Optionnel)',
                'required' => false,
                'default_protocol' => 'https',
                'attr' => [
                    'placeholder' => 'https://store.steampowered.com/app/...',
                    'class' => 'form-control-custom',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GameRequest::class,
        ]);
    }
}
