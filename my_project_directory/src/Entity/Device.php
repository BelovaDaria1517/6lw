<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeviceRepository::class)]
class Device
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'devices')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private ?string $userAgent = null;

    #[ORM\Column(length: 45)]
    private ?string $ip = null;

    #[ORM\Column(length: 255)]
    private ?string $refreshToken = null; // Хэш

    #[ORM\Column]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column]
    private ?bool $isRevoked = false;

    #[ORM\Column]
    private ?bool $isCompromised = false;

    #[ORM\Column]
    private ?\DateTimeImmutable $lastUsedAt = null;

    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }
    public function getUserAgent(): ?string { return $this->userAgent; }
    public function setUserAgent(string $userAgent): static { $this->userAgent = $userAgent; return $this; }
    public function getIp(): ?string { return $this->ip; }
    public function setIp(string $ip): static { $this->ip = $ip; return $this; }
    public function getRefreshToken(): ?string { return $this->refreshToken; }
    public function setRefreshToken(string $refreshToken): static { $this->refreshToken = $refreshToken; return $this; }
    public function getExpiresAt(): ?\DateTimeImmutable { return $this->expiresAt; }
    public function setExpiresAt(\DateTimeImmutable $expiresAt): static { $this->expiresAt = $expiresAt; return $this; }
    public function isRevoked(): ?bool { return $this->isRevoked; }
    public function setIsRevoked(bool $isRevoked): static { $this->isRevoked = $isRevoked; return $this; }
    public function isCompromised(): ?bool { return $this->isCompromised; }
    public function setIsCompromised(bool $isCompromised): static { $this->isCompromised = $isCompromised; return $this; }
    public function getLastUsedAt(): ?\DateTimeImmutable { return $this->lastUsedAt; }
    public function setLastUsedAt(\DateTimeImmutable $lastUsedAt): static { $this->lastUsedAt = $lastUsedAt; return $this; }
}