<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Security\UserChecker;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class AccountStatusSubscriber
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 0)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return;
        }

        if ($user->getDeletedAt() !== null) {
            $this->security->logout(validateCsrfToken: false);
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_home')));

            return;
        }

        if ($user->getInactivatedAt() !== null) {
            $this->security->logout(validateCsrfToken: false);

            $request = $event->getRequest();
            if ($request->hasSession()) {
                $session = $request->getSession();
                if ($session instanceof FlashBagAwareSessionInterface) {
                    $session->getFlashBag()->add('danger', UserChecker::INACTIVATED_MESSAGE);
                }
            }

            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
        }
    }
}
