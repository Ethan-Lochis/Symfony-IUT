<?php

namespace App\Controller\Admin;

use App\Entity\GameRequest;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class GameRequestCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return GameRequest::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Demande de jeu')
            ->setEntityLabelInPlural('Demandes de jeux')
            ->setDefaultSort(['upvotesCount' => 'DESC', 'createdAt' => 'DESC'])
            ->setPaginatorPageSize(20);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('status')->setChoices([
                'En attente' => GameRequest::STATUS_PENDING,
                'Validée' => GameRequest::STATUS_APPROVED,
                'Rejetée' => GameRequest::STATUS_REJECTED,
            ]))
            ->add(EntityFilter::new('requestedBy', 'Utilisateur'))
            ->add(DateTimeFilter::new('createdAt', 'Date de soumission'));
    }

    public function configureActions(Actions $actions): Actions
    {
        $approve = Action::new('approve', 'Valider', 'fa fa-check')
            ->linkToCrudAction('approveRequest')
            ->addCssClass('text-success')
            ->displayIf(static function (GameRequest $request) {
                return $request->getStatus() !== GameRequest::STATUS_APPROVED;
            });

        $reject = Action::new('reject', 'Rejeter', 'fa fa-times')
            ->linkToCrudAction('rejectRequest')
            ->addCssClass('text-danger')
            ->displayIf(static function (GameRequest $request) {
                return $request->getStatus() !== GameRequest::STATUS_REJECTED;
            });

        return $actions
            ->add(Crud::PAGE_INDEX, $approve)
            ->add(Crud::PAGE_INDEX, $reject)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_EDIT, Action::INDEX);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('title', 'Titre du jeu'),
            AssociationField::new('requestedBy', 'Demandé par')->hideOnForm(),
            IntegerField::new('upvotesCount', 'Votes')
                ->setTextAlign('center')
                ->hideOnForm(),
            ChoiceField::new('status', 'Statut')
                ->setChoices([
                    'En attente' => GameRequest::STATUS_PENDING,
                    'Validée' => GameRequest::STATUS_APPROVED,
                    'Rejetée' => GameRequest::STATUS_REJECTED,
                ])
                ->renderAsBadges([
                    GameRequest::STATUS_PENDING => 'warning',
                    GameRequest::STATUS_APPROVED => 'success',
                    GameRequest::STATUS_REJECTED => 'danger',
                ]),
            UrlField::new('externalUrl', 'Lien externe')->hideOnIndex(),
            TextareaField::new('description', 'Description du demandeur')->hideOnIndex(),
            TextareaField::new('adminFeedback', 'Commentaire / Motif Admin'),
            DateTimeField::new('createdAt', 'Soumis le')->hideOnForm(),
            DateTimeField::new('updatedAt', 'Modifié le')->hideOnForm()->hideOnIndex(),
        ];
    }

    #[AdminRoute]
    public function approveRequest(
        AdminContext $context,
        EntityManagerInterface $em,
        AdminUrlGenerator $adminUrlGenerator
    ): Response {
        /** @var GameRequest $gameRequest */
        $gameRequest = $context->getEntity()->getInstance();
        $gameRequest->setStatus(GameRequest::STATUS_APPROVED);
        $em->flush();

        $this->addFlash('success', sprintf('La demande "%s" a été validée avec succès !', $gameRequest->getTitle()));

        $url = $adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl();

        return $this->redirect($url);
    }

    #[AdminRoute]
    public function rejectRequest(
        AdminContext $context,
        EntityManagerInterface $em,
        AdminUrlGenerator $adminUrlGenerator
    ): Response {
        /** @var GameRequest $gameRequest */
        $gameRequest = $context->getEntity()->getInstance();
        $gameRequest->setStatus(GameRequest::STATUS_REJECTED);
        $em->flush();

        $this->addFlash('warning', sprintf('La demande "%s" a été rejetée.', $gameRequest->getTitle()));

        $url = $adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl();

        return $this->redirect($url);
    }
}
