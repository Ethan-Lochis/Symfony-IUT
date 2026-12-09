<?php

namespace App\Controller\Admin;

use App\Entity\GameRequest;
use App\Enum\GameRequestStatus;
use App\Service\GameRequestService;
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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<GameRequest>
 */
#[IsGranted('ROLE_ADMIN')]
class GameRequestCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly GameRequestService $gameRequestService,
    ) {
    }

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
            ->setPaginatorPageSize(20)
            ->showEntityActionsInlined();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('status')->setChoices([
                'En attente' => GameRequestStatus::PENDING->value,
                'Validée' => GameRequestStatus::APPROVED->value,
                'Rejetée' => GameRequestStatus::REJECTED->value,
            ]))
            ->add(EntityFilter::new('requestedBy', 'Utilisateur'))
            ->add(DateTimeFilter::new('createdAt', 'Date de soumission'));
    }

    public function configureActions(Actions $actions): Actions
    {
        $approve = Action::new('approve', 'Valider', 'fa fa-check')
            ->linkToCrudAction('approveRequest')
            ->setTemplatePath('admin/game_request/_action_form.html.twig')
            ->addCssClass('text-success')
            ->displayIf(static function (GameRequest $request) {
                return $request->getStatus() !== GameRequestStatus::APPROVED;
            });

        $reject = Action::new('reject', 'Rejeter', 'fa fa-times')
            ->linkToCrudAction('rejectRequest')
            ->setTemplatePath('admin/game_request/_action_form.html.twig')
            ->addCssClass('text-danger')
            ->displayIf(static function (GameRequest $request) {
                return $request->getStatus() !== GameRequestStatus::REJECTED;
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
                    'En attente' => GameRequestStatus::PENDING,
                    'Validée' => GameRequestStatus::APPROVED,
                    'Rejetée' => GameRequestStatus::REJECTED,
                ])
                ->renderAsBadges([
                    GameRequestStatus::PENDING->value => 'warning',
                    GameRequestStatus::APPROVED->value => 'success',
                    GameRequestStatus::REJECTED->value => 'danger',
                ]),
            UrlField::new('externalUrl', 'Lien externe')->hideOnIndex(),
            TextareaField::new('description', 'Description du demandeur')->hideOnIndex(),
            TextareaField::new('adminFeedback', 'Commentaire / Motif Admin'),
            DateTimeField::new('createdAt', 'Soumis le')->hideOnForm(),
            DateTimeField::new('updatedAt', 'Modifié le')->hideOnForm()->hideOnIndex(),
        ];
    }

    /**
     * @param AdminContext<GameRequest> $context
     */
    #[AdminRoute(options: ['methods' => ['POST']])]
    public function approveRequest(
        AdminContext $context,
        Request $request,
        AdminUrlGenerator $adminUrlGenerator
    ): Response {
        /** @var GameRequest $gameRequest */
        $gameRequest = $context->getEntity()->getInstance();

        if (!$this->isCsrfTokenValid('game_request_action_' . $gameRequest->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton CSRF invalide).');

            return $this->redirect($adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::INDEX)
                ->generateUrl());
        }

        $this->addFlash('info', sprintf('Complétez et enregistrez le jeu pour valider la demande "%s".', $gameRequest->getTitle()));

        return $this->redirect($adminUrlGenerator
            ->setController(GameCrudController::class)
            ->setAction(Action::NEW)
            ->unset('entityId')
            ->set('gameRequestId', $gameRequest->getId())
            ->generateUrl());
    }

    /**
     * @param AdminContext<GameRequest> $context
     */
    #[AdminRoute(options: ['methods' => ['POST']])]
    public function rejectRequest(
        AdminContext $context,
        Request $request,
        AdminUrlGenerator $adminUrlGenerator
    ): Response {
        $this->validateAndTransition(
            $context,
            $request,
            GameRequestStatus::REJECTED,
            'warning',
            'La demande "%s" a été rejetée.'
        );

        return $this->redirect($adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }

    /**
     * @param AdminContext<GameRequest> $context
     */
    private function validateAndTransition(
        AdminContext $context,
        Request $request,
        GameRequestStatus $targetStatus,
        string $flashType,
        string $flashMessageFormat
    ): ?GameRequest {
        /** @var GameRequest $gameRequest */
        $gameRequest = $context->getEntity()->getInstance();

        if (!$this->isCsrfTokenValid('game_request_action_' . $gameRequest->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action non autorisée (jeton CSRF invalide).');

            return null;
        }

        $this->gameRequestService->transitionStatus($gameRequest, $targetStatus);
        $this->addFlash($flashType, sprintf($flashMessageFormat, $gameRequest->getTitle()));

        return $gameRequest;
    }
}
