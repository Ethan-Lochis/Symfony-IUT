<?php

namespace App\Tests\Functional\Admin;

use App\Entity\User;
use App\Tests\Functional\DatabaseTestCase;
use Symfony\Component\HttpFoundation\Response;

final class UserCrudControllerTest extends DatabaseTestCase
{
    public function testNonAdminCannotAccessAdminUsers(): void
    {
        $user = $this->createUser('player@example.com', 'player');
        $this->client->loginUser($user);

        $this->client->request('GET', '/admin/user');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testAdminCannotRemoveOwnAdminRole(): void
    {
        $admin = $this->createUser('admin@example.com', 'AdminUser', ['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/admin/user/' . $admin->getId() . '/edit');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="User"]')->form([
            'User[roles]' => ['ROLE_USER'],
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects();
        $this->em->clear();
        $reloaded = $this->em->find(User::class, $admin->getId());
        self::assertNotNull($reloaded);
        self::assertContains('ROLE_ADMIN', $reloaded->getRoles());
    }

    public function testSoftDeleteAnonymizesEmailAndUsername(): void
    {
        $user = $this->createUser('victim@example.com', 'VictimUser');
        $user->softDelete();
        $this->em->flush();

        self::assertNotNull($user->getDeletedAt());
        self::assertStringEndsWith('@deleted.local', (string) $user->getEmail());
        self::assertStringStartsWith('deleted_', (string) $user->getUsername());
    }
}
