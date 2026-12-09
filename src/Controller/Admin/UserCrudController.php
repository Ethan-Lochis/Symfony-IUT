<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class UserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Utilisateur')
            ->setEntityLabelInPlural('Utilisateurs');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            EmailField::new('email', 'Email'),
            TextField::new('username', 'Nom d\'utilisateur'),
            ChoiceField::new('roles', 'Rôles')
                ->setChoices([
                    'Utilisateur' => 'ROLE_USER',
                    'Administrateur' => 'ROLE_ADMIN',
                ])
                ->allowMultipleChoices()
                ->renderAsBadges([
                    'ROLE_USER' => 'secondary',
                    'ROLE_ADMIN' => 'danger',
                ]),
            DateTimeField::new('createdAt', 'Inscrit le')->hideOnForm(),
            DateTimeField::new('cguAgreedAt', 'CGU acceptées le')->hideOnForm()->hideOnIndex(),
            DateTimeField::new('inactivatedAt', 'Désactivé le')->hideOnIndex(),
            DateTimeField::new('deletedAt', 'Supprimé le')->hideOnIndex()->hideOnForm(),
        ];
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$entityInstance instanceof User) {
            return;
        }

        $currentUser = $this->getUser();
        if ($currentUser instanceof User && $currentUser->getId() === $entityInstance->getId()) {
            $roles = $entityInstance->getRoles();
            if (!in_array('ROLE_ADMIN', $roles, true)) {
                $roles[] = 'ROLE_ADMIN';
                $entityInstance->setRoles(array_values(array_unique($roles)));
                $this->addFlash('warning', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
            }

            if ($entityInstance->getInactivatedAt() !== null) {
                $entityInstance->setInactivatedAt(null);
                $this->addFlash('warning', 'Vous ne pouvez pas désactiver votre propre compte.');
            }
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$entityInstance instanceof User) {
            return;
        }

        $currentUser = $this->getUser();
        if ($currentUser instanceof User && $currentUser->getId() === $entityInstance->getId()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');

            return;
        }

        $entityInstance->softDelete();
        $entityManager->flush();
    }
}
