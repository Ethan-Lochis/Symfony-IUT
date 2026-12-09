<?php

namespace App\DataFixtures;

use App\Entity\GameRequest;
use App\Entity\GameRequestVote;
use App\Entity\User;
use App\Enum\GameRequestStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class GameRequestFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $now = new \DateTimeImmutable();

        $admin = $this->getReference(UserFixtures::REF_ADMIN, User::class);
        $player1 = $this->getReference(UserFixtures::REF_PLAYER_1, User::class);
        $player2 = $this->getReference(UserFixtures::REF_PLAYER_2, User::class);
        $playerEmpty = $this->getReference(UserFixtures::REF_PLAYER_EMPTY, User::class);

        $requests = [
            [
                'title' => 'Baldur\'s Gate 3',
                'description' => 'RPG tactique culte de Larian Studios avec de nombreux succès secrets et fins alternatives.',
                'externalUrl' => 'https://store.steampowered.com/app/1086940/Baldurs_Gate_3/',
                'status' => GameRequestStatus::PENDING,
                'requestedBy' => $player1,
                'createdAt' => $now->modify('-7 days'),
                'voters' => [$player1, $player2, $playerEmpty],
            ],
            [
                'title' => 'Outer Wilds',
                'description' => 'Exploration spatiale en boucle temporelle, idéal pour traquer les succès d\'exploration.',
                'externalUrl' => 'https://store.steampowered.com/app/753640/Outer_Wilds/',
                'status' => GameRequestStatus::PENDING,
                'requestedBy' => $player2,
                'createdAt' => $now->modify('-3 days'),
                'voters' => [$player2, $player1],
            ],
            [
                'title' => 'Hades II',
                'description' => 'La suite de Hades, actuellement très attendue par la communauté.',
                'externalUrl' => 'https://store.steampowered.com/app/1145350/Hades_II/',
                'status' => GameRequestStatus::APPROVED,
                'adminFeedback' => 'Jeu validé et ajouté à la file d\'importation du catalogue.',
                'requestedBy' => $player1,
                'createdAt' => $now->modify('-14 days'),
                'voters' => [$player1, $admin],
            ],
            [
                'title' => 'Jeu Doublon Test',
                'description' => 'Demande de test pour vérifier l\'affichage d\'une demande rejetée.',
                'externalUrl' => null,
                'status' => GameRequestStatus::REJECTED,
                'adminFeedback' => 'Ce jeu est déjà présent ou ne correspond pas aux critères du catalogue.',
                'requestedBy' => $player2,
                'createdAt' => $now->modify('-10 days'),
                'voters' => [],
            ],
        ];

        foreach ($requests as $data) {
            $request = (new GameRequest())
                ->setTitle($data['title'])
                ->setDescription($data['description'])
                ->setExternalUrl($data['externalUrl'])
                ->setStatus($data['status'])
                ->setRequestedBy($data['requestedBy'])
                ->setCreatedAt($data['createdAt'])
                ->setUpvotesCount(\count($data['voters']));

            if (isset($data['adminFeedback'])) {
                $request->setAdminFeedback($data['adminFeedback']);
            }

            $manager->persist($request);

            foreach ($data['voters'] as $voterIndex => $voter) {
                $vote = (new GameRequestVote())
                    ->setGameRequest($request)
                    ->setUser($voter)
                    ->setCreatedAt($data['createdAt']->modify(sprintf('+%d minutes', $voterIndex + 1)));

                $manager->persist($vote);
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
        ];
    }
}
