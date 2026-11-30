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

use Doctrine\Common\Collections\Collection;
use Sylius\Component\Channel\Model\ChannelsAwareInterface;
use Sylius\Component\Resource\Model\CodeAwareInterface;
use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;
use Sylius\Component\Resource\Model\ToggleableInterface;

/**
 * A seasonal return deadline rule (#99): orders placed in [placedFrom, placedTo] in one of the
 * rule's channels get, for the rule's reasons, a return window of either a total number of days
 * since the first shipment (TYPE_DAYS) or until a fixed calendar date (TYPE_UNTIL_DATE). A rule
 * never shortens a reason's own deadline; see ADR 0017.
 */
interface SeasonalReturnDeadlineInterface extends ResourceInterface, CodeAwareInterface, ToggleableInterface, TimestampableInterface, ChannelsAwareInterface
{
    public const TYPE_DAYS = 'days';

    public const TYPE_UNTIL_DATE = 'until_date';

    public const MIN_DAYS = 1;

    public const MAX_DAYS = 365;

    public function getId(): ?int;

    public function getName(): ?string;

    public function setName(?string $name): void;

    public function getPlacedFrom(): ?\DateTimeInterface;

    public function setPlacedFrom(?\DateTimeInterface $placedFrom): void;

    public function getPlacedTo(): ?\DateTimeInterface;

    public function setPlacedTo(?\DateTimeInterface $placedTo): void;

    public function getType(): string;

    public function setType(string $type): void;

    public function getDays(): ?int;

    public function setDays(?int $days): void;

    public function getUntilDate(): ?\DateTimeInterface;

    public function setUntilDate(?\DateTimeInterface $untilDate): void;

    /**
     * @return Collection<array-key, OrderReturnReasonInterface>
     */
    public function getReasons(): Collection;

    public function hasReason(OrderReturnReasonInterface $reason): bool;

    public function addReason(OrderReturnReasonInterface $reason): void;

    public function removeReason(OrderReturnReasonInterface $reason): void;
}
