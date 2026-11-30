<?php

/*
 * This file is part of package:
 * Sylius RMA Plugin
 *
 * @copyright MADCODERS Team (www.madcoders.co)
 * @licence For the full copyright and license information, please view the LICENSE
 *
 * Architects of this package:
 * @author Leonid Moshko <l.moshko@madcoders.pl>
 * @author Piotr Lewandowski <p.lewandowski@madcoders.pl>
 */

declare(strict_types=1);

namespace Madcoders\SyliusRmaPlugin\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Resource\Model\TimestampableTrait;
use Sylius\Component\Resource\Model\ToggleableTrait;

class SeasonalReturnDeadline implements SeasonalReturnDeadlineInterface
{
    use TimestampableTrait;
    use ToggleableTrait;

    /** @var int|null */
    private $id;

    private ?string $code = null;

    private ?string $name = null;

    private ?\DateTimeInterface $placedFrom = null;

    private ?\DateTimeInterface $placedTo = null;

    private string $type = self::TYPE_DAYS;

    private ?int $days = null;

    private ?\DateTimeInterface $untilDate = null;

    /** @var Collection<array-key, ChannelInterface> */
    private Collection $channels;

    /** @var Collection<array-key, OrderReturnReasonInterface> */
    private Collection $reasons;

    public function __construct()
    {
        $this->channels = new ArrayCollection();
        $this->reasons = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): void
    {
        $this->code = $code;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getPlacedFrom(): ?\DateTimeInterface
    {
        return $this->placedFrom;
    }

    public function setPlacedFrom(?\DateTimeInterface $placedFrom): void
    {
        $this->placedFrom = $placedFrom;
    }

    public function getPlacedTo(): ?\DateTimeInterface
    {
        return $this->placedTo;
    }

    public function setPlacedTo(?\DateTimeInterface $placedTo): void
    {
        $this->placedTo = $placedTo;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getDays(): ?int
    {
        return $this->days;
    }

    public function setDays(?int $days): void
    {
        $this->days = $days;
    }

    public function getUntilDate(): ?\DateTimeInterface
    {
        return $this->untilDate;
    }

    public function setUntilDate(?\DateTimeInterface $untilDate): void
    {
        $this->untilDate = $untilDate;
    }

    public function getChannels(): Collection
    {
        return $this->channels;
    }

    public function hasChannel(ChannelInterface $channel): bool
    {
        return $this->channels->contains($channel);
    }

    public function addChannel(ChannelInterface $channel): void
    {
        if (!$this->hasChannel($channel)) {
            $this->channels->add($channel);
        }
    }

    public function removeChannel(ChannelInterface $channel): void
    {
        $this->channels->removeElement($channel);
    }

    public function getReasons(): Collection
    {
        return $this->reasons;
    }

    public function hasReason(OrderReturnReasonInterface $reason): bool
    {
        return $this->reasons->contains($reason);
    }

    public function addReason(OrderReturnReasonInterface $reason): void
    {
        if (!$this->hasReason($reason)) {
            $this->reasons->add($reason);
        }
    }

    public function removeReason(OrderReturnReasonInterface $reason): void
    {
        $this->reasons->removeElement($reason);
    }
}
