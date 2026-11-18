<?php

namespace App\Entity;

use App\Enum\GameRequestStatus;
use App\Repository\GameRequestRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: GameRequestRepository::class)]
#[ORM\HasLifecycleCallbacks]
class GameRequest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Veuillez renseigner le titre du jeu.')]
    #[Assert\Length(
        min: 2,
        max: 255,
        minMessage: 'Le titre doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.',
    )]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(
        max: 2000,
        maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères.',
    )]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(
        max: 255,
        maxMessage: 'Le lien ne peut pas dépasser {{ limit }} caractères.',
    )]
    #[Assert\Url(message: 'Veuillez saisir une URL valide (commençant par http:// ou https://).')]
    private ?string $externalUrl = null;

    #[ORM\Column(length: 50, enumType: GameRequestStatus::class)]
    private GameRequestStatus $status = GameRequestStatus::PENDING;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $adminFeedback = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $upvotesCount = 0;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'gameRequests')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $requestedBy = null;

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'upvotedGameRequests')]
    #[ORM\JoinTable(name: 'game_request_votes')]
    private Collection $upvoters;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->status = GameRequestStatus::PENDING;
        $this->upvotesCount = 0;
        $this->upvoters = new ArrayCollection();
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

    public function getExternalUrl(): ?string
    {
        return $this->externalUrl;
    }

    public function setExternalUrl(?string $externalUrl): static
    {
        $this->externalUrl = $externalUrl;

        return $this;
    }

    public function getStatus(): GameRequestStatus
    {
        return $this->status;
    }

    public function setStatus(GameRequestStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getAdminFeedback(): ?string
    {
        return $this->adminFeedback;
    }

    public function setAdminFeedback(?string $adminFeedback): static
    {
        $this->adminFeedback = $adminFeedback;

        return $this;
    }

    public function getUpvotesCount(): int
    {
        return $this->upvotesCount;
    }

    public function setUpvotesCount(int $upvotesCount): static
    {
        $this->upvotesCount = $upvotesCount;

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getRequestedBy(): ?User
    {
        return $this->requestedBy;
    }

    public function setRequestedBy(?User $requestedBy): static
    {
        $this->requestedBy = $requestedBy;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getUpvoters(): Collection
    {
        return $this->upvoters;
    }

    public function addUpvoter(User $upvoter): static
    {
        if (!$this->upvoters->contains($upvoter)) {
            $this->upvoters->add($upvoter);
            $this->upvotesCount = $this->upvoters->count();
        }

        return $this;
    }

    public function removeUpvoter(User $upvoter): static
    {
        if ($this->upvoters->removeElement($upvoter)) {
            $this->upvotesCount = $this->upvoters->count();
        }

        return $this;
    }

    public function isUpvotedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->upvoters->contains($user);
    }
}

