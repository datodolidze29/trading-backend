<?php

namespace App\Entity;

use App\Repository\AlertRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AlertRepository::class)]
class Alert
{
    public const COINS = ["BTC", "ETH", "SOL"]; // NEW: the coins the worker subscribes to
    public const DIRECTIONS = ["above", "below"];

    public static function validate(string $coin, mixed $price, string $direction): ?string
    {
        if (!in_array(strtoupper($coin), self::COINS, true)) {
            return "Coin must be one of: " . implode(", ", self::COINS);
        }
        if (!is_numeric($price) || $price <= 0) {
            return "Price must be a positive number";
        }
        if (!in_array(strtolower($direction), self::DIRECTIONS, true)) {
            return "Direction must be 'above' or 'below'";
        }
        return null;
    }

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10)]
    private ?string $coin = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 8)]
    private ?string $price = null;

    #[ORM\Column(length: 5)]
    private ?string $direction = null;

    #[ORM\Column]
    private ?bool $triggered = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCoin(): ?string
    {
        return $this->coin;
    }

    public function setCoin(string $coin): static
    {
        $this->coin = $coin;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getDirection(): ?string
    {
        return $this->direction;
    }

    public function setDirection(string $direction): static
    {
        $this->direction = $direction;

        return $this;
    }

    public function isTriggered(): ?bool
    {
        return $this->triggered;
    }

    public function setTriggered(bool $triggered): static
    {
        $this->triggered = $triggered;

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
}
