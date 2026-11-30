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

namespace Madcoders\SyliusRmaPlugin\Services\GracePeriod;

use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonGracePeriodInterface;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;

/**
 * One reason as shown in the admin order grace period panel.
 */
final readonly class GracePeriodOverviewRow
{
    public function __construct(
        public OrderReturnReasonInterface $reason,
        public int $baseDays,
        public ?OrderReturnReasonGracePeriodInterface $gracePeriod,
        public ?\DateTimeImmutable $lastReturnDay,
        // false for a reason that is disabled or has no deadline: listed only so its existing
        // grace period can be revoked, never offered for a new grant (#92)
        public bool $grantable = true,
        /** The seasonal rule (#99) that sets the last return day, when it beats the base deadline. */
        public ?SeasonalReturnDeadlineInterface $seasonalRule = null,
    ) {
    }

    public function getExtraDays(): ?int
    {
        return $this->gracePeriod?->getExtraDays();
    }
}
