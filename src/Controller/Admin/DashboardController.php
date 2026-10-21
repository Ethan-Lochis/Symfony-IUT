<?php

namespace App\Controller\Admin;
use App\Controller\Admin\AchievementCrudController;
use App\Controller\Admin\GameCrudController;
use App\Controller\Admin\GameRequestCrudController;
use App\Controller\Admin\UserCrudController;
use App\Repository\GameRequestRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly ?GameRequestRepository $gameRequestRepository = null
    ) {
    }

    public function index(): Response
    {
        // Redirige automatique depuis /admin
        $adminUrlGenerator = $this->container->get(AdminUrlGenerator::class);
        return $this->redirect($adminUrlGenerator->setController(GameCrudController::class)->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Compltd Admin');
    }

    public function configureMenuItems(): iterable
    {
        // yield MenuItem::linkToDashboard('Accueil', 'fa fa-home');
        yield MenuItem::linkTo(GameCrudController::class, 'Jeux', 'fas fa-gamepad');
        yield MenuItem::linkTo(AchievementCrudController::class, 'Succès', 'fas fa-trophy');
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fas fa-users');

        $pendingCount = $this->gameRequestRepository ? $this->gameRequestRepository->countPendingTotal() : 0;
        $requestItem = MenuItem::linkTo(GameRequestCrudController::class, 'Demandes de jeux', 'fas fa-lightbulb');
        if ($pendingCount > 0) {
            $requestItem->setBadge((string) $pendingCount, 'warning');
        }
        yield $requestItem;
    }
}
