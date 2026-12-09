<?php

namespace App\Tests\Functional;

use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHardeningTest extends DatabaseTestCase
{
    public function testLogoutRequiresPostMethod(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('GET', '/logout');
        self::assertResponseStatusCodeSame(Response::HTTP_METHOD_NOT_ALLOWED);

        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutWithoutCsrfTokenFails(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('POST', '/logout');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        // User must still be authenticated when CSRF token is missing/invalid
        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutWithValidCsrfTokenLogsOut(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $logoutForm = $crawler->filter('form[action="/logout"]')->form();
        $this->client->submit($logoutForm);

        self::assertResponseRedirects('/');

        $this->client->request('GET', '/profile');
        self::assertResponseRedirects('/login');
    }

    public function testRegistrationWithExistingEmailDoesNotEnumerateAccount(): void
    {
        $this->createUser(email: 'existing@example.com', username: 'ExistingPlayer');

        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton("S'inscrire")->form([
            'registration_form[email]' => 'existing@example.com',
            'registration_form[username]' => 'AnotherPlayer',
            'registration_form[plainPassword][first]' => 'Str0ng!Pass#2026',
            'registration_form[plainPassword][second]' => 'Str0ng!Pass#2026',
            'registration_form[agreeTerms]' => '1',
        ]);

        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $loginCrawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Un compte existe déjà', $loginCrawler->text());
        self::assertStringContainsString('Si cette adresse email', $loginCrawler->text());

        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        self::assertCount(1, $userRepo->findBy(['email' => 'existing@example.com']));
    }

    public function testRegistrationWithExistingUsernameDoesNotEnumerateAccount(): void
    {
        $this->createUser(email: 'existing2@example.com', username: 'TakenUsername');

        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton("S'inscrire")->form([
            'registration_form[email]' => 'fresh@example.com',
            'registration_form[username]' => 'TakenUsername',
            'registration_form[plainPassword][first]' => 'Str0ng!Pass#2026',
            'registration_form[plainPassword][second]' => 'Str0ng!Pass#2026',
            'registration_form[agreeTerms]' => '1',
        ]);

        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $loginCrawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Ce nom d\'utilisateur est déjà utilisé', $loginCrawler->text());
        self::assertStringContainsString('Si cette adresse email', $loginCrawler->text());

        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        self::assertNull($userRepo->findOneBy(['email' => 'fresh@example.com']));
    }

    public function testRegistrationWithNewEmailCreatesAccountAndRedirectsToLogin(): void
    {
        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton("S'inscrire")->form([
            'registration_form[email]' => 'newplayer@example.com',
            'registration_form[username]' => 'NewPlayer',
            'registration_form[plainPassword][first]' => 'Str0ng!Pass#2026',
            'registration_form[plainPassword][second]' => 'Str0ng!Pass#2026',
            'registration_form[agreeTerms]' => '1',
        ]);

        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $loginCrawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Si cette adresse email', $loginCrawler->text());

        /** @var UserRepository $userRepo */
        $userRepo = static::getContainer()->get(UserRepository::class);
        $created = $userRepo->findOneBy(['email' => 'newplayer@example.com']);
        self::assertNotNull($created);
        self::assertSame('NewPlayer', $created->getUsername());
    }
}
