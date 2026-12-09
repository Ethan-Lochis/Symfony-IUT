<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Service\UserAccountService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserAccountService $userAccountService,
        UserRepository $userRepository,
        #[Autowire(service: 'limiter.registration')]
        RateLimiterFactoryInterface $registrationLimiter,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $limiter = $registrationLimiter->create($request->getClientIp() ?? 'anonymous');
            if (!$limiter->consume(1)->isAccepted()) {
                $this->addFlash('danger', 'Trop de tentatives d\'inscription. Veuillez réessayer plus tard.');

                return $this->render('registration/register.html.twig', [
                    'registrationForm' => $form,
                ], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $emailExists = $userRepository->findOneBy(['email' => $user->getEmail()]) !== null;
            $usernameExists = $userRepository->findOneBy(['username' => $user->getUsername()]) !== null;

            if (!$emailExists && !$usernameExists) {
                /** @var string $plainPassword */
                $plainPassword = $form->get('plainPassword')->getData();
                try {
                    $userAccountService->register($user, $plainPassword);
                } catch (UniqueConstraintViolationException) {
                    // Concurrent registration with same email/username: fail silently to avoid enumeration and 500 errors.
                }
            }

            $this->addFlash(
                'success',
                'Si cette adresse email n\'est pas déjà associée à un compte, votre inscription a bien été enregistrée. Vous pouvez maintenant vous connecter.'
            );

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
