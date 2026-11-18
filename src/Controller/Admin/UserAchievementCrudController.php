<?php

namespace App\Controller\Admin;

use App\Entity\UserAchievement;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

class UserAchievementCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return UserAchievement::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Succès utilisateur')
            ->setEntityLabelInPlural('Succès utilisateurs');
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            AssociationField::new('user', 'Utilisateur')
                ->setRequired(true),
            AssociationField::new('achievement', 'Succès')
                ->setRequired(true)
                ->setFormTypeOption('choice_label', 'title')
                ->formatValue(static fn ($value, UserAchievement $entity) => $entity->getAchievement()?->getTitle()),
            DateTimeField::new('unlockedAt', 'Débloqué le'),
        ];
    }
}
