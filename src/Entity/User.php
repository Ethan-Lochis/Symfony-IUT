<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255)]
    private ?string $username = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $cgu_agreed_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $inactivated_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deleted_at = null;

    /**
     * @var Collection<int, Game>
     */
    #[ORM\OneToMany(targetEntity: Game::class, mappedBy: 'submittedBy')]
    private Collection $games;

    /**
     * @var Collection<int, UserAchievement>
     */
    #[ORM\OneToMany(targetEntity: UserAchievement::class, mappedBy: 'user')]
    private Collection $userAchievements;

    /**
     * @var Collection<int, UserGame>
     */
    #[ORM\OneToMany(targetEntity: UserGame::class, mappedBy: 'user')]
    private Collection $userGames;

    /**
     * @var Collection<int, GameRequest>
     */
    #[ORM\OneToMany(targetEntity: GameRequest::class, mappedBy: 'requestedBy', cascade: ['remove'], orphanRemoval: true)]
    private Collection $gameRequests;

    /**
     * @var Collection<int, GameRequest>
     */
    #[ORM\ManyToMany(targetEntity: GameRequest::class, mappedBy: 'upvoters')]
    private Collection $upvotedGameRequests;

    public function __construct()
    {
        $this->games = new ArrayCollection();
        $this->userAchievements = new ArrayCollection();
        $this->userGames = new ArrayCollection();
        $this->gameRequests = new ArrayCollection();
        $this->upvotedGameRequests = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getCguAgreedAt(): ?\DateTimeImmutable
    {
        return $this->cgu_agreed_at;
    }

    public function setCguAgreedAt(\DateTimeImmutable $cgu_agreed_at): static
    {
        $this->cgu_agreed_at = $cgu_agreed_at;

        return $this;
    }

    public function getInactivatedAt(): ?\DateTimeImmutable
    {
        return $this->inactivated_at;
    }

    public function setInactivatedAt(?\DateTimeImmutable $inactivated_at): static
    {
        $this->inactivated_at = $inactivated_at;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deleted_at;
    }

    public function setDeletedAt(?\DateTimeImmutable $deleted_at): static
    {
        $this->deleted_at = $deleted_at;

        return $this;
    }

    /**
     * @return Collection<int, Game>
     */
    public function getGames(): Collection
    {
        return $this->games;
    }

    public function addGame(Game $game): static
    {
        if (!$this->games->contains($game)) {
            $this->games->add($game);
            $game->setSubmittedBy($this);
        }

        return $this;
    }

    public function removeGame(Game $game): static
    {
        if ($this->games->removeElement($game)) {
            // set the owning side to null (unless already changed)
            if ($game->getSubmittedBy() === $this) {
                $game->setSubmittedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, UserAchievement>
     */
    public function getUserAchievements(): Collection
    {
        return $this->userAchievements;
    }

    public function addUserAchievement(UserAchievement $userAchievement): static
    {
        if (!$this->userAchievements->contains($userAchievement)) {
            $this->userAchievements->add($userAchievement);
            $userAchievement->setUser($this);
        }

        return $this;
    }

    public function removeUserAchievement(UserAchievement $userAchievement): static
    {
        if ($this->userAchievements->removeElement($userAchievement)) {
            // set the owning side to null (unless already changed)
            if ($userAchievement->getUser() === $this) {
                $userAchievement->setUser(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->username ?? $this->email ?? 'Utilisateur';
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
            $userGame->setUser($this);
        }

        return $this;
    }

    public function removeUserGame(UserGame $userGame): static
    {
        if ($this->userGames->removeElement($userGame)) {
            // set the owning side to null (unless already changed)
            if ($userGame->getUser() === $this) {
                $userGame->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, GameRequest>
     */
    public function getGameRequests(): Collection
    {
        return $this->gameRequests;
    }

    public function addGameRequest(GameRequest $gameRequest): static
    {
        if (!$this->gameRequests->contains($gameRequest)) {
            $this->gameRequests->add($gameRequest);
            $gameRequest->setRequestedBy($this);
        }

        return $this;
    }

    public function removeGameRequest(GameRequest $gameRequest): static
    {
        if ($this->gameRequests->removeElement($gameRequest)) {
            // set the owning side to null (unless already changed)
            if ($gameRequest->getRequestedBy() === $this) {
                $gameRequest->setRequestedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, GameRequest>
     */
    public function getUpvotedGameRequests(): Collection
    {
        return $this->upvotedGameRequests;
    }

    public function addUpvotedGameRequest(GameRequest $gameRequest): static
    {
        if (!$this->upvotedGameRequests->contains($gameRequest)) {
            $this->upvotedGameRequests->add($gameRequest);
            $gameRequest->addUpvoter($this);
        }

        return $this;
    }

    public function removeUpvotedGameRequest(GameRequest $gameRequest): static
    {
        if ($this->upvotedGameRequests->removeElement($gameRequest)) {
            $gameRequest->removeUpvoter($this);
        }

        return $this;
    }
}

