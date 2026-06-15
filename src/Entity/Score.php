<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Repository\ScoreRepository;
use App\State\ScoreProcessor;
use App\Validator\ValidHoleNumber;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ScoreRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: "is_granted('ROLE_USER')", processor: ScoreProcessor::class),
        new Delete(security: "is_granted('ROLE_USER')"),
    ],
    normalizationContext: ['groups' => ['score:read']],
    denormalizationContext: ['groups' => ['score:write']],
)]
#[ApiFilter(SearchFilter::class, properties: ['user' => 'exact', 'holeNumber' => 'exact'])]
#[ApiFilter(OrderFilter::class, properties: ['completedAt'], arguments: ['orderParameterName' => 'order'])]
class Score
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['score:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['score:read'])]
    private ?User $user = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive]
    #[Groups(['score:read', 'score:write'])]
    private ?int $strokes = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Range(min: 1, max: 18)]
    #[ValidHoleNumber]
    #[Groups(['score:read', 'score:write'])]
    private ?int $holeNumber = null;

    #[ORM\Column]
    #[Groups(['score:read'])]
    private ?\DateTimeImmutable $completedAt = null;

    public function __construct()
    {
        $this->completedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getStrokes(): ?int
    {
        return $this->strokes;
    }

    public function setStrokes(int $strokes): static
    {
        $this->strokes = $strokes;

        return $this;
    }

    public function getHoleNumber(): ?int
    {
        return $this->holeNumber;
    }

    public function setHoleNumber(int $holeNumber): static
    {
        $this->holeNumber = $holeNumber;

        return $this;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }
}
