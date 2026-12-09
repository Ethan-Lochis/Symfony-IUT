<?php

namespace App\Controller\Admin;

use App\Entity\Game;
use App\Repository\GameRequestRepository;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Game>
 */
#[IsGranted('ROLE_ADMIN')]
class GameCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly GameRequestRepository $gameRequestRepository,
        private readonly RequestStack $requestStack,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Game::class;
    }

    public function createEntity(string $entityFqcn): Game
    {
        $game = new Game();
        $gameRequestId = $this->requestStack->getCurrentRequest()?->query->getInt('gameRequestId');

        if ($gameRequestId) {
            $gameRequest = $this->gameRequestRepository->find($gameRequestId);
            if ($gameRequest !== null) {
                $game->setTitle($gameRequest->getTitle());
                $game->setDescription($gameRequest->getDescription());
            }
        }

        return $game;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('title', 'Titre'),
            TextareaField::new('description', 'Description'),
            TextField::new('coverUrl', 'URL Jaquette'),
            DateField::new('releasedDate', 'Date de sortie'),
            BooleanField::new('isDlc', 'Est un DLC ?'),
            AssociationField::new('parentGame', 'Jeu de base (si DLC)'),
            DateTimeField::new('createdAt', 'Créé le')->hideOnForm(),
        ];
    }
}
