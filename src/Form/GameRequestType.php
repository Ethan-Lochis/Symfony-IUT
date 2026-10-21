<?php

namespace App\Form;

use App\Entity\GameRequest;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Url;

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
                'constraints' => [
                    new NotBlank(
                        message: 'Veuillez renseigner le titre du jeu.'
                    ),
                    new Length(
                        min: 2,
                        max: 255,
                        minMessage: 'Le titre doit contenir au moins {{ limit }} caractères.',
                        maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.'
                    ),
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
                'constraints' => [
                    new Length(
                        max: 2000,
                        maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères.'
                    ),
                ],
            ])
            ->add('externalUrl', UrlType::class, [
                'label' => 'Lien de référence (Steam, IGDB, site officiel - Optionnel)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'https://store.steampowered.com/app/...',
                    'class' => 'form-control-custom',
                ],
                'constraints' => [
                    new Length(
                        max: 255,
                        maxMessage: 'Le lien ne peut pas dépasser {{ limit }} caractères.'
                    ),
                    new Url(
                        message: 'Veuillez saisir une URL valide (commençant par http:// ou https://).'
                    ),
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
