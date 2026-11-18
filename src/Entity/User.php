<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cette adresse email.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Veuillez saisir une adresse email.')]
    #[Assert\Email(message: 'Veuillez saisir une adresse email valide.')]
    #[Assert\Length(max: 180, maxMessage: 'L\'adresse email ne peut pas dépasser {{ limit }} caractères.')]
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
    #[Assert\NotBlank(message: 'Veuillez saisir un nom d\'utilisateur.')]
    #[Assert\Length(
        min: 3,
        max: 50,
        minMessage: 'Le pseudo doit comporter au moins {{ limit }} caractères.',
        maxMessage: 'Le pseudo ne peut pas dépasser {{ limit }} caractères.',
    )]
    private ?string $username = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $cguAgreedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $inactivatedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    /**
     * @var Collection<int, UserAchievement>
     */
    #[ORM\OneToMany(targetEntity: UserAchievement::class, mappedBy: 'user', cascade: ['remove'], orphanRemoval: true)]
    private Collection $userAchievements;

    /**
     * @var Collection<int, UserGame>
     */
    #[ORM\OneToMany(targetEntity: UserGame::class, mappedBy: 'user', cascade: ['remove'], orphanRemoval: true)]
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

    public function setEmail(?string $email): static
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

    public function setUsername(?string $username): static
    {
        $this->username = $username;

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

    public function getCguAgreedAt(): ?\DateTimeImmutable
    {
        return $this->cguAgreedAt;
    }

    public function setCguAgreedAt(\DateTimeImmutable $cguAgreedAt): static
    {
        $this->cguAgreedAt = $cguAgreedAt;

        return $this;
    }

    public function getInactivatedAt(): ?\DateTimeImmutable
    {
        return $this->inactivatedAt;
    }

    public function setInactivatedAt(?\DateTimeImmutable $inactivatedAt): static
    {
        $this->inactivatedAt = $inactivatedAt;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }

    /**
     * Soft-deletes the user and anonymizes their email so the original address can be re-registered.
     */
    public function softDelete(?\DateTimeImmutable $deletedAt = null): static
    {
        $this->deletedAt = $deletedAt ?? new \DateTimeImmutable();

        if ($this->email !== null && !str_ends_with($this->email, '@deleted.local')) {
            $this->email = sprintf(
                'deleted_%s_%s@deleted.local',
                $this->id !== null ? (string) $this->id : 'new',
                bin2hex(random_bytes(8))
            );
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

