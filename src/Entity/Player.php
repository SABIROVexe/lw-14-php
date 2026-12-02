<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Player
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Укажи ник игрока — это обязательное поле.')]
    private string $nickname = '';

    #[ORM\Column]
    #[Assert\GreaterThanOrEqual(value: 1, message: 'Уровень игрока должен быть 1 или больше.')]
    private int $level = 1;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    /** @var Collection<int, InventoryDrop> */
    #[ORM\OneToMany(targetEntity: InventoryDrop::class, mappedBy: 'player', orphanRemoval: true)]
    private Collection $drops;

    public function __construct()
    {
        $this->drops = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNickname(): string
    {
        return $this->nickname;
    }

    public function setNickname(string $nickname): self
    {
        $this->nickname = $nickname;
        return $this;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function setLevel(int $level): self
    {
        $this->level = $level;
        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): self
    {
        $this->photo = $photo;
        return $this;
    }

    /** @return Collection<int, InventoryDrop> */
    public function getDrops(): Collection
    {
        return $this->drops;
    }
}
