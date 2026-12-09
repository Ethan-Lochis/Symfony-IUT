<?php

namespace App\Tests\Functional;

use App\Entity\GameRequest;
use App\Entity\User;

final class GameRequestControllerTest extends DatabaseTestCase
{
    public function testIndexRendersSuccessfully(): void
    {
        $user = $this->createUser();
        $this->createGameRequest($user, 'Hades II');

        $this->client->request('GET', '/game-requests');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Hades II');
    }

    public function testSubmitCreatesRequestAndEnforcesQuota(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        // Submit 1st request via form
        $crawler = $this->client->request('GET', '/game-requests');
        $form = $crawler->filter('form[action="/game-requests"]')->form([
            'game_request[title]' => 'Celeste 2',
            'game_request[description]' => 'Great platformer.',
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects('/game-requests');

        $created = $this->em->getRepository(GameRequest::class)->findOneBy(['title' => 'Celeste 2']);
        self::assertNotNull($created);
        self::assertSame(1, $created->getUpvotesCount());

        // Add 2 more pending requests so quota (3) is reached
        $user = $this->em->find(User::class, $user->getId());
        self::assertNotNull($user);
        $this->createGameRequest($user, 'Request 2');
        $this->createGameRequest($user, 'Request 3');

        // Grab a fresh CSRF token from form (even if modal button is hidden, extract from a new session or use token)
        $tokenField = $form->get('game_request[_token]');
        self::assertInstanceOf(\Symfony\Component\DomCrawler\Field\FormField::class, $tokenField);
        $csrfToken = $tokenField->getValue();

        $this->client->request('POST', '/game-requests', [
            'game_request' => [
                'title' => 'Request 4 Over Quota',
                'description' => 'Should be rejected.',
                '_token' => $csrfToken,
            ],
        ]);
        self::assertResponseRedirects('/game-requests');
        $followCrawler = $this->client->followRedirect();
        self::assertStringContainsString('Vous avez atteint la limite de 3 demandes en cours.', $followCrawler->text());
        self::assertNull($this->em->getRepository(GameRequest::class)->findOneBy(['title' => 'Request 4 Over Quota']));
    }

    public function testVoteHtmlAndAjax(): void
    {
        $author = $this->createUser('author@example.com', 'author');
        $voter = $this->createUser('voter@example.com', 'voter');
        $gr = $this->createGameRequest($author, 'Silksong');

        $this->client->loginUser($voter);
        $crawler = $this->client->request('GET', '/game-requests');
        $token = (string) $crawler->filter('form[action="/game-requests/' . $gr->getId() . '/vote"] input[name="_token"]')->attr('value');

        // AJAX invalid CSRF -> 403
        $this->client->xmlHttpRequest('POST', '/game-requests/' . $gr->getId() . '/vote', ['_token' => 'bad']);
        self::assertResponseStatusCodeSame(403);

        // AJAX valid vote -> add upvote (count = 2)
        $this->client->xmlHttpRequest('POST', '/game-requests/' . $gr->getId() . '/vote', ['_token' => $token]);
        self::assertResponseIsSuccessful();
        /** @var array{success: bool, isUpvoted: bool, upvotesCount: int} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($data['success']);
        self::assertTrue($data['isUpvoted']);
        self::assertSame(2, $data['upvotesCount']);

        // HTML valid vote -> remove upvote (count = 1)
        $this->client->request('POST', '/game-requests/' . $gr->getId() . '/vote', ['_token' => $token]);
        self::assertResponseRedirects('/game-requests');

        $this->em->clear();
        $reloaded = $this->em->getRepository(GameRequest::class)->find($gr->getId());
        self::assertNotNull($reloaded);
        self::assertSame(1, $reloaded->getUpvotesCount());
    }

    public function testDeleteByOwnerAndDeniedForNonOwner(): void
    {
        $owner = $this->createUser('owner@example.com', 'owner');
        $other = $this->createUser('other@example.com', 'other');
        $gr = $this->createGameRequest($owner, 'To Delete');
        $grId = $gr->getId();

        // Non-owner cannot delete even with a valid CSRF token -> 403
        $this->client->loginUser($other);
        $this->client->request('GET', '/game-requests');
        $request = $this->client->getRequest();
        $container = $this->client->getContainer();
        /** @var \Symfony\Component\HttpFoundation\RequestStack $requestStack */
        $requestStack = $container->get('request_stack');
        $requestStack->push($request);
        /** @var \Symfony\Component\Security\Csrf\CsrfTokenManagerInterface $csrfManager */
        $csrfManager = $container->get('security.csrf.token_manager');
        $otherToken = $csrfManager->getToken('delete_request_' . $grId)->getValue();
        $request->getSession()->save();

        $this->client->request('POST', '/game-requests/' . $grId . '/delete', ['_token' => $otherToken]);
        self::assertResponseStatusCodeSame(403);

        // Owner can delete with valid CSRF
        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/game-requests');
        $token = (string) $crawler->filter('form[action="/game-requests/' . $grId . '/delete"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/game-requests/' . $grId . '/delete', ['_token' => $token]);
        self::assertResponseRedirects('/game-requests');

        $this->em->clear();
        self::assertNull($this->em->getRepository(GameRequest::class)->find($grId));
    }
}
