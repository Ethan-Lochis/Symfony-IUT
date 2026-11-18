<?php

namespace App\Twig;

use App\Form\GameRequestActionType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Twig\Attribute\AsTwigFunction;

final class AdminActionFormExtension
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
    ) {
    }

    #[AsTwigFunction('game_request_action_form')]
    public function createGameRequestActionForm(string $actionUrl): FormView
    {
        return $this->formFactory->create(GameRequestActionType::class, null, [
            'action' => $actionUrl,
            'method' => 'POST',
        ])->createView();
    }
}
