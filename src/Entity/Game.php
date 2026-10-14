<?php

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GameRepository::class)]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    private ?string $cover_url = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $released_date = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isDlc = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $submissionStatus = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'games')]
    private ?self $parentGame = null;

    /**
     * @var Collection<int, self>
     */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parentGame')]
    private Collection $games;

    #[ORM\ManyToOne(inversedBy: 'games')]
    private ?User $submittedBy = null;

    /**
     * @var Collection<int, Achievement>
     */
    #[ORM\OneToMany(targetEntity: Achievement::class, mappedBy: 'game', orphanRemoval: true)]
    private Collection $achievements;

    /**
     * @var Collection<int, UserGame>
     */
    #[ORM\OneToMany(targetEntity: UserGame::class, mappedBy: 'game')]
    private Collection $userGames;

    public function __construct()
    {
        $this->games = new ArrayCollection();
        $this->achievements = new ArrayCollection();
        $this->userGames = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCoverUrl(): ?string
    {
        return $this->cover_url;
    }

    public function setCoverUrl(string $cover_url): static
    {
        $this->cover_url = $cover_url;

        return $this;
    }

    public function getReleasedDate(): ?\DateTime
    {
        return $this->released_date;
    }

    public function setReleasedDate(\DateTime $released_date): static
    {
        $this->released_date = $released_date;

        return $this;
    }

    public function isDlc(): ?bool
    {
        return $this->isDlc;
    }

    public function setIsDlc(?bool $isDlc): static
    {
        $this->isDlc = $isDlc;

        return $this;
    }

    public function getSubmissionStatus(): ?string
    {
        return $this->submissionStatus;
    }

    public function setSubmissionStatus(?string $submissionStatus): static
    {
        $this->submissionStatus = $submissionStatus;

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

    public function getSubmittedBy(): ?User
    {
        return $this->submittedBy;
    }

    public function setSubmittedBy(?User $submittedBy): static
    {
        $this->submittedBy = $submittedBy;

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

