<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ReviewRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A single public review written about a company.
 *
 * Validation constraints live on the entity (not on the form) so the same rules
 * apply no matter how a Review is created — web form, fixtures, or a future API.
 *
 * @author Lamos András <lamos.andras@gmail.com>
 * @copyright © 2026 Lamos András
 */
#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(name: 'idx_review_company_name', columns: ['company_name'])]
class Review
{
    /** Lower bound of the allowed rating range (inclusive). */
    public const RATING_MIN = 1;

    /** Upper bound of the allowed rating range (inclusive). */
    public const RATING_MAX = 5;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Kérjük, add meg a cég nevét.')]
    #[Assert\Length(max: 255)]
    private ?string $companyName = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Kérjük, adj értékelést.')]
    #[Assert\Range(
        min: self::RATING_MIN,
        max: self::RATING_MAX,
        notInRangeMessage: 'Az értékelés csak {{ min }} és {{ max }} közötti egész szám lehet.',
    )]
    private ?int $rating = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Kérjük, írd le a véleményed.')]
    #[Assert\Length(
        min: 3,
        max: 5000,
        minMessage: 'A vélemény legalább {{ limit }} karakter legyen.',
        maxMessage: 'A vélemény legfeljebb {{ limit }} karakter lehet.',
    )]
    private ?string $reviewText = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Kérjük, add meg az e-mail címed.')]
    #[Assert\Email(message: 'Érvénytelen e-mail formátum.')]
    #[Assert\Length(max: 255)]
    private ?string $authorEmail = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCompanyName(): ?string
    {
        return $this->companyName;
    }

    public function setCompanyName(?string $companyName): static
    {
        $this->companyName = $companyName;

        return $this;
    }

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(?int $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getReviewText(): ?string
    {
        return $this->reviewText;
    }

    public function setReviewText(?string $reviewText): static
    {
        $this->reviewText = $reviewText;

        return $this;
    }

    public function getAuthorEmail(): ?string
    {
        return $this->authorEmail;
    }

    public function setAuthorEmail(?string $authorEmail): static
    {
        $this->authorEmail = $authorEmail;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
