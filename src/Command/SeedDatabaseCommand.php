<?php

namespace App\Command;

use App\Entity\Achievement;
use App\Entity\Game;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-data',
    description: 'Peuple la base de données avec des jeux et des succès',
)]
class SeedDatabaseCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Insertion des jeux et succès');

        $userRepository = $this->entityManager->getRepository(User::class);
        $adminUser = $userRepository->findOneBy([]) ?? null;

        $gameRepository = $this->entityManager->getRepository(Game::class);
        $achievementRepository = $this->entityManager->getRepository(Achievement::class);

        $catalog = [
            [
                'title' => 'Hollow Knight',
                'description' => "Forge ton propre chemin dans Hallownest ! Une aventure d'action épique à travers un vaste royaume en ruine peuplé d'insectes et de héros.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/367520/header.jpg',
                'released_date' => new \DateTime('2017-02-24'),
                'is_dlc' => false,
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Cœur du Vide',
                        'description' => 'Découvrir le passé d\'Hallownest et unifier le Vide.',
                        'icon_url' => 'https://community.cloudflare.steamstatic.com/economy/image/U8721Rm9bV54qM7LHRIDXTfY5YT795KqUCj804T45ZxQhfqHW5663zs8W57-WBX518W4m-qWvgZ63tTU37W7hW366U8Wb-pQ8e9_16-86v_vVw/128fx128f',
                        'is_secret' => true,
                    ],
                    [
                        'title' => 'Pur Achèvement',
                        'description' => 'Atteindre un taux d\'achèvement du jeu de 112 % et terminer le jeu.',
                        'icon_url' => 'https://community.cloudflare.steamstatic.com/economy/image/U8721Rm9bV54qM7LHRIDXTfY5YT795KqUCj804T45ZxQhfqHW5663zs8W57-WBX518W4m-qWvgZ63tTU37W7hW366U8Wb-pQ8e9_16-86v_vVw/128fx128f',
                        'is_secret' => true,
                    ],
                ],
            ],
            [
                'title' => 'The Witcher 3: Wild Hunt',
                'description' => "Dans un monde fantastique déchiré par la guerre, incarnez Geralt de Riv, un chasseur de monstres légendaire à la recherche de l'enfant de la prophétie.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/292030/header.jpg',
                'released_date' => new \DateTime('2015-05-18'),
                'is_dlc' => false,
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Lilas et groseilles à maquereau',
                        'description' => 'Trouver Yennefer de Vengerberg.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/292030/8e235071dfa298ff2a5f57fc9a1db6da3fce2ca6.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Ami dans le besoin',
                        'description' => 'Trouver et libérer Jaskier.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/292030/b02bc923d6a894fc54848972e39ea5fcdd5615d1.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Quelque chose de plus',
                        'description' => 'Trouver Ciri.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/292030/e4277b0bb99a531f8ae6b13b4ea47413a2ee87bf.jpg',
                        'is_secret' => true,
                    ],
                    [
                        'title' => 'Collectionneur de cartes',
                        'description' => 'Acquérir toutes les cartes de gwynt disponibles dans le jeu de base.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/292030/644fb9a5a7df49e7fa6992d4766f658da750fe86.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Tueur de monstres',
                        'description' => 'Terminer tous les contrats de sorceleur.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/292030/ef6ca952329ea15ea237a671239c05e1975e1140.jpg',
                        'is_secret' => false,
                    ],
                ],
            ],
            [
                'title' => 'Elden Ring',
                'description' => "Levez-vous, Sans-éclat, et puisse la grâce guider vos pas. Brandissez la puissance du Cercle d'Elden et devenez Seigneur de l'Entre-terre.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/1245620/header.jpg',
                'released_date' => new \DateTime('2022-02-25'),
                'is_dlc' => false,
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Margit le Déchu',
                        'description' => 'Vaincre Margit le Déchu.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1245620/a9b83b8a1c97eb6e21074716757b420f18aa0ae7.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Porteur de fragment Godrick',
                        'description' => 'Vaincre le porteur de fragment Godrick le Greffé.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1245620/27230198ca10bcde6179ceb649d1bbda2006371c.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Porteuse de fragment Malenia',
                        'description' => 'Vaincre la porteuse de fragment Malenia, Épée de Miquella.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1245620/977d33d9c7553ad8d1ca039b4b9b478631b65fa3.jpg',
                        'is_secret' => true,
                    ],
                    [
                        'title' => 'Seigneur d\'Elden',
                        'description' => 'Atteindre la fin « Seigneur d\'Elden ».',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1245620/5d4217343e06cfb0b673feff9b9776f827df8e68.jpg',
                        'is_secret' => true,
                    ],
                    [
                        'title' => 'Bastion de la Table ronde',
                        'description' => 'Arriver au Bastion de la Table ronde.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1245620/1908d0df3f05b45c26aa8a8e1df11a43a85b6782.jpg',
                        'is_secret' => false,
                    ],
                ],
            ],
            [
                'title' => 'Celeste',
                'description' => "Aidez Madeline à survivre à ses démons intérieurs lors de son voyage au sommet du mont Celeste dans ce jeu de plates-formes ultra-exigeant façonné à la main.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/504230/header.jpg',
                'released_date' => new \DateTime('2018-01-25'),
                'is_dlc' => false,
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Cité abandonnée',
                        'description' => 'Terminer le Chapitre 1.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/504230/8fbffec9547b744a4fc92ca25da7ebf845014ec2.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Vieux site',
                        'description' => 'Terminer le Chapitre 2.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/504230/cf2fef1e5da2d398d89a2ea952862e3d3dd20c43.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => '1-Up!',
                        'description' => 'Obtenir un 1-Up avec 6 fraises en un seul combo.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/504230/3ec84a3780a42ea9f5e1f0e470b1cb35508a85f9.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Merci d\'avoir joué',
                        'description' => 'Atteindre le sommet du mont Celeste.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/504230/3f3cbaf8b509ef48efc1e13e2f94c7b209e59d9f.jpg',
                        'is_secret' => true,
                    ],
                ],
            ],
            [
                'title' => 'Cyberpunk 2077',
                'description' => "Cyberpunk 2077 est un RPG d'action-aventure en monde ouvert se déroulant dans la mégapole Night City, obsédée par le pouvoir, la séduction et les modifications corporelles.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/1091500/header.jpg',
                'released_date' => new \DateTime('2020-12-10'),
                'is_dlc' => false,
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Le Fou',
                        'description' => 'Devenir un mercenaire de Night City.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1091500/e9cbe878b2014b2d978a3c86127163cb146db7e6.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Les Amoureux',
                        'description' => 'Voler le Relic au Konpeki Plaza.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1091500/d550e58fa268846c4f794b150c2668b816047754.jpg',
                        'is_secret' => true,
                    ],
                    [
                        'title' => 'À couper le souffle',
                        'description' => 'Récupérer tous les objets ayant appartenu à Johnny Silverhand.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1091500/d299446f6d0f1961453bfbc0eec73274730ee0ff.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Le Monde',
                        'description' => 'Terminer la quête principale de l\'histoire.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1091500/12f277a9be3b7b3728aa0e716ee8ef3077e69f8c.jpg',
                        'is_secret' => true,
                    ],
                ],
            ],
            [
                'title' => 'Hades',
                'description' => "Défiez le dieu des morts dans ce rogue-like d'action nerveux tout en vous frayant un chemin hors des Enfers du monde souterrain grec.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/1145360/header.jpg',
                'released_date' => new \DateTime('2020-09-17'),
                'is_dlc' => false,
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Nul ne s\'échappe ?',
                        'description' => 'S\'échapper des Enfers pour la première fois.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1145360/7611a51187d96bbd96a79857d4722513f5fb479b.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Condition invisible',
                        'description' => 'Compléter une tentative d\'évasion avec le Pacte du Châtiment.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1145360/81577c227e7f6e30b15b3a32f6b866aaae99fc02.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Vers les Enfers et au-delà',
                        'description' => 'Compléter l\'épilogue de l\'histoire principale.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1145360/e2ba26ecf1f237ef188ff6e01a88b8398b11c62f.jpg',
                        'is_secret' => true,
                    ],
                ],
            ],
            [
                'title' => 'Portal 2',
                'description' => "Résolvez des énigmes basées sur la physique spatiale à l'aide du générateur de portails dans les laboratoires abandonnés d'Aperture Science.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/620/header.jpg',
                'released_date' => new \DateTime('2011-04-19'),
                'is_dlc' => false,
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Réveil en fanfare',
                        'description' => 'Survivre au test manuel de réveil.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/620/95015da909e7c10b777d130a133f92df27f8d689.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Sauvetage impossible',
                        'description' => 'Enfreindre les règles du complexe.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/620/6cbf10dcae0f2bbd37aa71c26f6345ec47fcebfa.jpg',
                        'is_secret' => true,
                    ],
                    [
                        'title' => 'Lunatique',
                        'description' => 'C\'est arrivé : placer un portail sur la surface de la Lune.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/620/0f81d1134e7f830616147d3aa93cb0c19ec80c5d.jpg',
                        'is_secret' => true,
                    ],
                ],
            ],
            [
                'title' => 'Cyberpunk 2077: Phantom Liberty',
                'description' => "Phantom Liberty est une extension d'aventure et d'espionnage pour Cyberpunk 2077. Lorsque la navette de la présidente des Nouveaux États-Unis s'écrase dans le dangereux district de Dogtown, plongez au cœur d'un réseau d'espionnage et de trahisons politiques.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/2138330/header.jpg',
                'released_date' => new \DateTime('2023-09-26'),
                'is_dlc' => true,
                'parent_title' => 'Cyberpunk 2077',
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Tous les hommes de la présidente',
                        'description' => 'Sauver la présidente Rosalind Myers.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1091500/28f6e1e871786ba1fec3b5a1b3bebf17b8be7d5a.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Le roi d\'épée',
                        'description' => 'Ramener Songbird au bercail ou exfiltrer Solomon Reed.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1091500/170b0402e60cefa67db970220c99f018d4072f5d.jpg',
                        'is_secret' => true,
                    ],
                    [
                        'title' => 'Sale besogne',
                        'description' => 'Terminer tous les contrats de Dogtown.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/1091500/da134816198f2b7fef4ee2fc9e3c9ca33246ebc6.jpg',
                        'is_secret' => false,
                    ],
                ],
            ],
            [
                'title' => 'The Witcher 3: Blood and Wine',
                'description' => "Bienvenue à Toussaint, une contrée ensoleillée épargnée par la guerre où le vin coule à flots, mais où sévit une bête sanguinaire qui terrorise le duché.",
                'cover_url' => 'https://shared.cloudflare.steamstatic.com/store_item_assets/steam/apps/378648/header.jpg',
                'released_date' => new \DateTime('2016-05-31'),
                'is_dlc' => true,
                'parent_title' => 'The Witcher 3: Wild Hunt',
                'submission_status' => 'approved',
                'achievements' => [
                    [
                        'title' => 'Un sorceleur dans le sud',
                        'description' => 'Se rendre dans le duché de Toussaint.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/292030/50cf2c12a7fa5db772a818c39b360eb5ea05ad3b.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'La vigne et le vin',
                        'description' => 'Aider à réconcilier les domaines viticoles rivaux.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/292030/2d0831ceb83fa610c1f5a5ae5e0192eaae247eb9.jpg',
                        'is_secret' => false,
                    ],
                    [
                        'title' => 'Chevalier servant',
                        'description' => 'Remporter une victoire sans faute au tournoi des chevaliers.',
                        'icon_url' => 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/292030/6900a6e300d8cb7e4beaf4a87ad1e531f90ce605.jpg',
                        'is_secret' => true,
                    ],
                ],
            ],
        ];

        $gamesAdded = 0;
        $achievementsAdded = 0;

        foreach ($catalog as $item) {
            $game = $gameRepository->findOneBy(['title' => $item['title']]);

            if (!$game) {
                $game = new Game();
                $game->setTitle($item['title']);
                $game->setDescription($item['description']);
                $game->setCoverUrl($item['cover_url']);
                $game->setReleasedDate($item['released_date']);
                $game->setIsDlc($item['is_dlc']);
                $game->setSubmissionStatus($item['submission_status']);
                $game->setCreatedAt(new \DateTimeImmutable());
                if ($adminUser) {
                    $game->setSubmittedBy($adminUser);
                }

                if (!empty($item['parent_title'])) {
                    $parentGame = $gameRepository->findOneBy(['title' => $item['parent_title']]);
                    if ($parentGame) {
                        $game->setParentGame($parentGame);
                    }
                }

                $this->entityManager->persist($game);
                $gamesAdded++;
                $io->text(sprintf('Jeu créé : <info>%s</info> (DLC: %s)', $game->getTitle(), $game->isDlc() ? 'Oui' : 'Non'));
            } else {
                if (!empty($item['parent_title']) && !$game->getParentGame()) {
                    $parentGame = $gameRepository->findOneBy(['title' => $item['parent_title']]);
                    if ($parentGame) {
                        $game->setParentGame($parentGame);
                        $this->entityManager->persist($game);
                    }
                }
                $io->text(sprintf('Jeu déjà existant : <comment>%s</comment>', $game->getTitle()));
            }

            foreach ($item['achievements'] as $achData) {
                $existingAchievement = $achievementRepository->findOneBy([
                    'game' => $game,
                    'title' => $achData['title'],
                ]);

                if (!$existingAchievement) {
                    $achievement = new Achievement();
                    $achievement->setTitle($achData['title']);
                    $achievement->setDescription($achData['description']);
                    $achievement->setIconUrl($achData['icon_url']);
                    $achievement->setIsSecret($achData['is_secret']);
                    $achievement->setCreatedAt(new \DateTimeImmutable());
                    $achievement->setGame($game);

                    $this->entityManager->persist($achievement);
                    $achievementsAdded++;
                    $io->text(sprintf('  -> Succès ajouté : <info>%s</info>', $achievement->getTitle()));
                }
            }
        }

        $this->entityManager->flush();

        $io->success(sprintf('%d nouveaux jeux et %d nouveaux succès ajoutés en base de données avec succès !', $gamesAdded, $achievementsAdded));

        return Command::SUCCESS;
    }
}
