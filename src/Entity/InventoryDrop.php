<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class InventoryDrop
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'drops')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выбери игрока, которому выдаёшь лут.')]
    private ?Player $player = null;

    /** @var Collection<int, Item> */
    #[ORM\ManyToMany(targetEntity: Item::class)]
    #[Assert\Count(min: 1, minMessage: 'Нужно выбрать хотя бы один предмет для выдачи в инвентарь.')]
    private Collection $items;

    #[ORM\Column]
    private DateTimeImmutable $receivedAt;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->receivedAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPlayer(): ?Player
    {
        return $this->player;
    }

    public function setPlayer(?Player $player): self
    {
        $this->player = $player;
        return $this;
    }

    /** @return Collection<int, Item> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(Item $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
        }
        return $this;
    }

    public function getReceivedAt(): DateTimeImmutable
    {
        return $this->receivedAt;
    }
}
