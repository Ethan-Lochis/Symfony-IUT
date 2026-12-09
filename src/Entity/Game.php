<?php

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: GameRepository::class)]
#[ORM\Index(name: 'idx_game_title', columns: ['title'])]
#[ORM\Index(name: 'idx_game_released_date', columns: ['released_date'])]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre du jeu est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description du jeu est obligatoire.')]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'L\'URL de la jaquette est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'L\'URL de la jaquette ne peut pas dépasser {{ limit }} caractères.')]
    #[Assert\Url(
        protocols: ['http', 'https'],
        requireTld: true,
        message: 'L\'URL de la jaquette doit être une URL valide.',
    )]
    private ?string $coverUrl = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'La date de sortie est obligatoire.')]
    private ?\DateTimeImmutable $releasedDate = null;

    #[ORM\Column]
    private bool $isDlc = false;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'games')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?self $parentGame = null;

    /**
     * @var Collection<int, self>
     */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parentGame')]
    private Collection $games;

    /**
     * @var Collection<int, Achievement>
     */
    #[ORM\OneToMany(targetEntity: Achievement::class, mappedBy: 'game', orphanRemoval: true)]
    private Collection $achievements;

    /**
     * @var Collection<int, UserGame>
     */
    #[ORM\OneToMany(targetEntity: UserGame::class, mappedBy: 'game', cascade: ['remove'], orphanRemoval: true)]
    private Collection $userGames;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->games = new ArrayCollection();
        $this->achievements = new ArrayCollection();
        $this->userGames = new ArrayCollection();
    }

    #[Assert\Callback]
    public function validateDlcHierarchy(ExecutionContextInterface $context): void
    {
        if ($this->parentGame !== null) {
            if ($this->parentGame === $this || ($this->id !== null && $this->parentGame->getId() === $this->id)) {
                $context->buildViolation('Un jeu ne peut pas être son propre jeu de base.')
                    ->atPath('parentGame')
                    ->addViolation();
            }

            if ($this->parentGame->isDlc()) {
                $context->buildViolation('Le jeu parent ne peut pas être lui-même un DLC.')
                    ->atPath('parentGame')
                    ->addViolation();
            }

            if (!$this->isDlc) {
                $context->buildViolation('Un jeu de base ne peut pas avoir de jeu parent (cochez "Est un DLC ?").')
                    ->atPath('parentGame')
                    ->addViolation();
            }
        } elseif ($this->isDlc) {
            $context->buildViolation('Un DLC doit être associé à un jeu de base.')
                ->atPath('parentGame')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCoverUrl(): ?string
    {
        return $this->coverUrl;
    }

    public function setCoverUrl(?string $coverUrl): static
    {
        $this->coverUrl = $coverUrl;

        return $this;
    }

    public function getReleasedDate(): ?\DateTimeImmutable
    {
        return $this->releasedDate;
    }

    public function setReleasedDate(?\DateTimeImmutable $releasedDate): static
    {
        $this->releasedDate = $releasedDate;

        return $this;
    }

    public function isDlc(): bool
    {
        return $this->isDlc;
    }

    public function setIsDlc(bool $isDlc): static
    {
        $this->isDlc = $isDlc;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getParentGame(): ?self
    {
        return $this->parentGame;
    }

    public function setParentGame(?self $parentGame): static
    {
        $this->parentGame = $parentGame;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getGames(): Collection
    {
        return $this->games;
    }

    public function addGame(self $game): static
    {
        if (!$this->games->contains($game)) {
            $this->games->add($game);
            $game->setParentGame($this);
        }

        return $this;
    }

    public function removeGame(self $game): static
    {
        if ($this->games->removeElement($game)) {
            // set the owning side to null (unless already changed)
            if ($game->getParentGame() === $this) {
                $game->setParentGame(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Achievement>
     */
    public function getAchievements(): Collection
    {
        return $this->achievements;
    }

    public function addAchievement(Achievement $achievement): static
    {
        if (!$this->achievements->contains($achievement)) {
            $this->achievements->add($achievement);
            $achievement->setGame($this);
        }

        return $this;
    }

    public function removeAchievement(Achievement $achievement): static
    {
        if ($this->achievements->removeElement($achievement)) {
            // set the owning side to null (unless already changed)
            if ($achievement->getGame() === $this) {
                $achievement->setGame(null);
            }
        }
        return $this;
    }

    public function __toString(): string
    {
        return $this->title ?? 'Jeu sans titre';
    }

    /**
     * @return Collection<int, UserGame>
     */
    public function getUserGames(): Collection
    {
        return $this->userGames;
    }

    public function addUserGame(UserGame $userGame): static
    {
        if (!$this->userGames->contains($userGame)) {
            $this->userGames->add($userGame);
            $userGame->setGame($this);
        }

        return $this;
    }

    public function removeUserGame(UserGame $userGame): static
    {
        if ($this->userGames->removeElement($userGame)) {
            // set the owning side to null (unless already changed)
            if ($userGame->getGame() === $this) {
                $userGame->setGame(null);
            }
        }

        return $this;
    }
}

