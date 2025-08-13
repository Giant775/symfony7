<?php

namespace App\Entity;

use App\Repository\LocationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LocationRepository::class)]
#[ORM\Table(name: 'locations', options: ['auto_increment' => 200])]
class Location
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $category = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $website = null;

    // Doctrine recommends string properties for DECIMAL
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 8, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 8, nullable: true)]
    private ?string $longitude = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $address1 = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $address2 = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true)]
    private ?string $county = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true)]
    private ?string $state = null;

    #[ORM\Column(name: 'zip_code', type: Types::INTEGER, nullable: true)]
    private ?int $zipCode = null;

    #[ORM\Column(name: 'social_link', type: Types::TEXT, nullable: true)]
    private ?string $socialLink = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private \DateTimeImmutable $createdAt;

    // Using explicit MySQL column definition to mirror your SQL
    #[ORM\Column(
        name: 'updated_at',
        type: Types::DATETIME_MUTABLE,
        columnDefinition: 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    )]
    private \DateTime $updatedAt;

    public function __construct()
    {
        // Initialize to "now" to complement DB defaults
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTime();
    }

    // Getters / Setters

    public function getId(): ?int { return $this->id; }

    public function getLocation(): ?string { return $this->location; }
    public function setLocation(?string $location): self { $this->location = $location; return $this; }

    public function getCategory(): ?string { return $this->category; }
    public function setCategory(?string $category): self { $this->category = $category; return $this; }

    public function getName(): ?string { return $this->name; }
    public function setName(?string $name): self { $this->name = $name; return $this; }

    public function getWebsite(): ?string { return $this->website; }
    public function setWebsite(?string $website): self { $this->website = $website; return $this; }

    public function getLatitude(): ?string { return $this->latitude; }
    public function setLatitude(?string $latitude): self { $this->latitude = $latitude; return $this; }

    public function getLongitude(): ?string { return $this->longitude; }
    public function setLongitude(?string $longitude): self { $this->longitude = $longitude; return $this; }

    public function getAddress1(): ?string { return $this->address1; }
    public function setAddress1(?string $address1): self { $this->address1 = $address1; return $this; }

    public function getAddress2(): ?string { return $this->address2; }
    public function setAddress2(?string $address2): self { $this->address2 = $address2; return $this; }

    public function getCounty(): ?string { return $this->county; }
    public function setCounty(?string $county): self { $this->county = $county; return $this; }

    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $city): self { $this->city = $city; return $this; }

    public function getState(): ?string { return $this->state; }
    public function setState(?string $state): self { $this->state = $state; return $this; }

    public function getZipCode(): ?int { return $this->zipCode; }
    public function setZipCode(?int $zipCode): self { $this->zipCode = $zipCode; return $this; }

    public function getSocialLink(): ?string { return $this->socialLink; }
    public function setSocialLink(?string $socialLink): self { $this->socialLink = $socialLink; return $this; }

    public function getComment(): ?string { return $this->comment; }
    public function setComment(?string $comment): self { $this->comment = $comment; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTime { return $this->updatedAt; }
    public function setUpdatedAt(\DateTime $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }
}
